<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class OrderPaymentIntentPayController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
    ) {
    }

    public function createPaymentIntent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
        ]);

        $order = Order::withoutGlobalScopes()->findOrFail($validated['order_id']);

        if (! PaymentService::userCanAccessOrder($request->user(), $order)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        try {
            $payment = $this->paymentService->createPaymentIntent('stripe', [
                'tenant_id' => $order->tenant_id,
                'customer_id' => $order->customer_id,
                'requested_by' => $request->user()->id,
                'reference_id' => $order->id,
                'type' => 'order',
                'amount' => $order->total_amount,
                'currency' => 'egp',
                'idempotency_key' => $request->header('Idempotency-Key'),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], $this->runtimeStatus($e));
        }

        return response()->json([
            'message' => 'Payment intent created successfully',
            'payment' => PaymentService::presentPayment($payment),
            'client_secret' => PaymentService::presentPayment($payment)['client_secret'],
            'currency' => 'EGP',
        ]);
    }

    /**
     * Returns the client_secret for the payer to confirm with Stripe.js.
     * The secret is only returned to the order owner / tenant admin /
     * super admin, never to whoever guesses a payment id.
     */
    public function confirmPayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_id' => 'required|integer|exists:payments,id',
            'payment_method' => 'required|string|in:card,apple_pay,mada,cash_on_delivery',
            'notes' => 'nullable|string',
        ]);

        $payment = Payment::withoutGlobalScopes()->findOrFail($validated['payment_id']);

        if (! $payment->order_id || ! PaymentService::userCanAccessPayment($request->user(), $payment)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $presented = PaymentService::presentPayment($payment);

        if (! $presented['client_secret']) {
            return response()->json(['message' => 'Payment has no client secret'], 422);
        }

        return response()->json([
            'client_secret' => $presented['client_secret'],
            'amount' => $presented['amount'],
            'currency' => 'EGP',
            'status' => $payment->status,
        ]);
    }

    public function verifyPayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_intent_id' => 'required|string',
        ]);

        $payment = Payment::withoutGlobalScopes()
            ->where('payment_intent_id', $validated['payment_intent_id'])
            ->first();

        if (! $payment || ! $payment->order_id) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        if (! PaymentService::userCanAccessPayment($request->user(), $payment)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        try {
            $verify = $this->paymentService->verify('stripe', $payment->payment_intent_id);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], $this->runtimeStatus($e));
        } catch (Throwable) {
            return response()->json(['message' => 'Unable to verify payment with Stripe'], 502);
        }

        // Sanitized status only: never echo the raw Stripe object
        // (it contains the client_secret).
        return response()->json([
            'payment_intent_id' => $payment->payment_intent_id,
            'status' => $verify['status'] ?? $payment->status,
            'amount' => (float) $payment->amount,
            'currency' => 'EGP',
        ]);
    }

    private function runtimeStatus(RuntimeException $e): int
    {
        return str_contains($e->getMessage(), 'not configured') ? 503 : 409;
    }
}
