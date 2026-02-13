<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderPaid;
use App\Events\PaymentCompleted;
use App\Events\SubscriptionUpdated;
use App\Http\Controllers\Controller;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\TenantSubscriptionRepositoryInterface;
use App\Services\WalletService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Webhook;

class OrderWebhookController extends Controller
{
    protected OrderRepositoryInterface $orderRepo;
    protected WalletService $walletService;
    protected TenantSubscriptionRepositoryInterface $subscriptionRepo;

    public function __construct(
        OrderRepositoryInterface $orderRepo,
        TenantSubscriptionRepositoryInterface $subscriptionRepo,
        WalletService $walletService
    ) {
        $this->orderRepo = $orderRepo;
        $this->subscriptionRepo = $subscriptionRepo;
        $this->walletService = $walletService;
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    public function handleStripe(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $header = $request->header('Stripe-Signature');
        $secret = env('STRIPE_WEBHOOK_SECRET');

        try {
            $event = $secret
                ? Webhook::constructEvent($payload, $header, $secret)
                : json_decode($payload);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $type = $event->type ?? null;

        if ($type === 'payment_intent.succeeded') {
            $pi = $event->data->object;
            $this->processPayment($pi);
        }



        return response()->json(['received' => true]);
    }

    protected function processPayment($paymentIntent)
    {
        $metadata = (array) ($paymentIntent->metadata ?? []);
        $refType = $metadata['type'] ?? null;
        $refId = $metadata['reference_id'] ?? null;
        $tenantId = $metadata['tenant_id'] ?? null;

        if (!$refType || !$refId) return;


        if ($refType === 'order') {
            $order = $this->orderRepo->find($refId);
            if (!$order) return;

            $this->orderRepo->update($order, [
                'status' => 'paid',
                'payment_status' => 'paid',
                'paid_at' => now(),
                'payment_data' => array_merge($order->payment_data ?? [], [
                    'payment_intent_id' => $paymentIntent->id,
                ]),
            ]);
           $order->refresh();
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

        if ($refType === 'subscription') {

            $subscription = $this->subscriptionRepo->find($refId);
            if (!$subscription) return;

            $start = now();
            $end = $start->copy()->addDays($subscription->plan->duration_in_days);

            $this->subscriptionRepo->update($subscription, [
                'status' => 'active',
                'payment_status' => 'paid',
                'start_date' => $start,
                'end_date' => $end,
                'payment_data' => [
                    'payment_intent_id' => $paymentIntent->id,
                    'paid_at' => now()
                ]
            ]);

            event(new SubscriptionUpdated($subscription, 'paid'));

            /**  Event: PaymentCompleted */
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
    }
}