<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use App\Services\Payments\StripeAdapter;
use App\Services\Payments\StripeWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Unified Stripe webhook endpoint: handles order AND subscription
 * PaymentIntents through StripeWebhookService. The route stays
 * POST /api/webhook/orders/stripe; no separate subscription webhook
 * route is needed.
 */
class OrderWebhookController extends Controller
{
    public function __construct(
        protected StripeWebhookService $webhookService,
        protected StripeAdapter $stripe,
    ) {
    }

    public function handleStripe(Request $request): JsonResponse
    {
        $result = $this->webhookService->handleWebhook(
            $request->getContent(),
            $request->header('Stripe-Signature')
        );

        return response()->json($result['body'], $result['status']);
    }

    /**
     * Authenticated fallback when a webhook was missed. Accepts either the
     * local payment id or the Stripe payment_intent_id (pi_...) as the route
     * parameter. Ownership is enforced and processing is idempotent: a
     * second call after success returns duplicate=true with no side effects.
     * The intent is always re-retrieved from Stripe; the caller cannot mark
     * anything paid by assertion.
     */
    public function manualCompletePayment(Request $request, string $paymentIntentId): JsonResponse
    {
        $payment = ctype_digit($paymentIntentId)
            ? Payment::withoutGlobalScopes()->find((int) $paymentIntentId)
            : Payment::withoutGlobalScopes()->where('payment_intent_id', $paymentIntentId)->first();

        if (! $payment || $payment->payment_method !== 'stripe') {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        if (! PaymentService::userCanAccessPayment($request->user(), $payment)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (! StripeAdapter::isConfigured()) {
            return response()->json(['message' => 'Stripe is not configured'], 503);
        }

        try {
            $intent = $this->stripe->retrievePaymentIntent($payment->payment_intent_id);
        } catch (Throwable $e) {
            Log::error('Manual complete: failed to retrieve PaymentIntent', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Unable to retrieve PaymentIntent from Stripe'], 502);
        }

        if (($intent['status'] ?? null) !== 'succeeded') {
            return response()->json([
                'message' => 'PaymentIntent is not in succeeded status',
                'current_status' => $intent['status'] ?? null,
            ], 422);
        }

        try {
            $result = $this->webhookService->processSucceededPaymentIntent($intent, null, 'manual');
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(array_merge([
            'message' => $result['duplicate']
                ? 'Payment was already processed'
                : 'Payment processed and completed successfully',
            'payment_intent_id' => $payment->payment_intent_id,
        ], $result));
    }

    /**
     * Poller fallback for pending payments (kept for the console kernel).
     * Uses the same idempotent processor as the webhook.
     */
    public function pollPendingPayments(): void
    {
        if (! StripeAdapter::isConfigured()) {
            Log::warning('pollPendingPayments skipped: Stripe is not configured.');

            return;
        }

        $pendingPayments = Payment::withoutGlobalScopes()
            ->where('status', 'pending')
            ->where('payment_method', 'stripe')
            ->whereNotNull('payment_intent_id')
            ->get();

        foreach ($pendingPayments as $payment) {
            try {
                $intent = $this->stripe->retrievePaymentIntent($payment->payment_intent_id);

                if (($intent['status'] ?? null) === 'succeeded') {
                    $this->webhookService->processSucceededPaymentIntent($intent, null, 'poll');
                }
            } catch (Throwable $e) {
                Log::error('Polling failed for payment', [
                    'payment_id' => $payment->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
