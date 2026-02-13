<?php

namespace App\Http\Controllers\Api\Customer;

use App\Events\OrderPaid;
use App\Events\PaymentCompleted;
use App\Events\SubscriptionUpdated;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\TenantSubscriptionRepositoryInterface;
use App\Services\CouponUsageService;
use App\Services\WalletService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Stripe\Webhook;

class OrderWebhookController extends Controller
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepo,
        protected TenantSubscriptionRepositoryInterface $subscriptionRepo,
        protected WalletService $walletService,
        protected CouponUsageService $couponUsageService,
    ) {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Handle Stripe webhook events
     */
    public function handleStripe(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.secret');

        try {
            $event = $webhookSecret
                ? Webhook::constructEvent($payload, $sigHeader, $webhookSecret)
                : json_decode($payload, false);
        } catch (Exception $e) {
            Log::warning('Stripe webhook signature verification failed', [
                'error' => $e->getMessage()
            ]);

            return response()->json(['message' => 'Invalid signature'], 400);
        }

        if ($event->type === 'payment_intent.succeeded') {
            $this->processPayment($event->data->object);
        }


        return response()->json(['received' => true]);
    }

    /**
     * Manually complete a payment (for testing purposes only)
     */
    public function manualCompletePayment(int $paymentId): JsonResponse
    {
        $payment = Payment::find($paymentId);

        if (!$payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        try {
            $paymentIntent = PaymentIntent::retrieve($payment->payment_intent_id);
        } catch (Exception $e) {
            Log::error('Failed to retrieve PaymentIntent from Stripe', [
                'payment_id' => $payment->id,
                'intent_id' => $payment->payment_intent_id,
                'error' => $e->getMessage()
            ]);

            return response()->json(['message' => 'Unable to retrieve PaymentIntent from Stripe'], 500);
        }

        if ($paymentIntent->status !== 'succeeded') {
            return response()->json([
                'message' => 'PaymentIntent is not in succeeded status',
                'current_status' => $paymentIntent->status
            ], 400);
        }

        $this->processPayment($paymentIntent);

        return response()->json([
            'message' => 'Payment processed and completed successfully',
            'payment_intent_id' => $paymentIntent->id
        ]);
    }

    // في Controller أو Command
public function pollPendingPayments()
{
    $pendingPayments = Payment::where('status', 'pending')
        ->whereNotNull('payment_intent_id')
       // ->where('created_at', '<', now()->subMinutes(10))
        ->get();

    foreach ($pendingPayments as $payment) {
        try {
            $intent = PaymentIntent::retrieve($payment->payment_intent_id);

            if ($intent->status === 'succeeded') {
                $this->processPayment($intent);
                Log::info('Polled and processed payment via fallback', ['intent' => $intent->id]);
            }
        } catch (\Exception $e) {
            Log::error('Polling failed for payment', ['error' => $e->getMessage()]);
        }
    }
}

    /**
     * Process a succeeded PaymentIntent (shared between webhook and manual)
     */
    protected function processPayment(PaymentIntent $paymentIntent): void
    {
        if ($paymentIntent->status !== 'succeeded') {
            Log::error('Attempted to process non-succeeded PaymentIntent', [
                'intent_id' => $paymentIntent->id,
                'status' => $paymentIntent->status
            ]);
            return;
        }

        $metadata = $paymentIntent->metadata->toArray();
        $refType = $metadata['type'] ?? null;
        $refId = $metadata['reference_id'] ?? null;

        if (!$refType || !$refId) {
            Log::warning('PaymentIntent missing required metadata', [
                'intent_id' => $paymentIntent->id,
                'metadata' => $metadata
            ]);
            return;
        }

        // تحديث record الـ Payment المحلي
        $payment = Payment::where('payment_intent_id', $paymentIntent->id)->first();

        if ($payment && $payment->status !== 'succeeded') {
            $payment->update([
                'status' => 'succeeded',
                'paid_at' => now(),
                'payment_data' => array_merge(
                    $payment->payment_data ?? [],
                    ['last_webhook_data' => $paymentIntent->toArray()]
                ),
            ]);
        }

        if ($refType === 'order') {
            $order = $this->orderRepo->find($refId);

            if (!$order) {
                Log::error('Order not found for paid PaymentIntent', [
                    'order_id' => $refId,
                    'intent_id' => $paymentIntent->id
                ]);
                return;
            }

            $this->orderRepo->update($order, [
                'status' => 'paid',
                'payment_status' => 'paid',
                'paid_at' => now(),
                'payment_data' => array_merge($order->payment_data ?? [], [
                    'payment_intent_id' => $paymentIntent->id,
                    'paid_at' => now()->toDateTimeString(),
                ]),
            ]);

            $this->couponUsageService->consumeCouponForOrder($order);

            event(new OrderPaid($order));
            event(new PaymentCompleted(
                referenceId: $order->id,
                referenceType: 'order',
                amount: $order->total_amount,
                tenantId: $order->tenant_id,
                initiatorId: $order->customer_id,
                initiatorType: 'customer',
                metadata: ['payment_intent_id' => $paymentIntent->id]
            ));

            $this->walletService->recordOrderPayment($order);
        }

        elseif ($refType === 'subscription') {
            $subscription = $this->subscriptionRepo->find($refId);

            if (!$subscription) {
                Log::error('Subscription not found for paid PaymentIntent', [
                    'subscription_id' => $refId,
                    'intent_id' => $paymentIntent->id
                ]);
                return;
            }

            $startDate = now();
            $endDate = $startDate->copy()->addDays($subscription->plan->duration_in_days);

            $this->subscriptionRepo->update($subscription, [
                'status' => 'active',
                'payment_status' => 'paid',
                'start_date' => $startDate,
                'end_date' => $endDate,
                'payment_data' => [
                    'payment_intent_id' => $paymentIntent->id,
                    'paid_at' => now(),
                ],
            ]);

            event(new SubscriptionUpdated($subscription, 'paid'));
            event(new PaymentCompleted(
                referenceId: $subscription->id,
                referenceType: 'subscription',
                amount: $subscription->plan->price ?? 0.0,
                tenantId: $subscription->tenant_id,
                initiatorId: $subscription->created_by,
                initiatorType: 'tenant_admin',
                metadata: ['payment_intent_id' => $paymentIntent->id]
            ));
        }

        else {
            Log::warning('Unknown reference type in PaymentIntent metadata', [
                'type' => $refType,
                'intent_id' => $paymentIntent->id
            ]);
        }
    }
}
