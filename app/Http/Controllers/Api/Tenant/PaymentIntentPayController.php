<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\TenantSubscription;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class PaymentIntentPayController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function createPaymentIntent(Request $request)
    {
        $subscriptionId = $request->input('subscription_id');
        $subscription = TenantSubscription::findOrFail($subscriptionId);
        $tenant = $subscription->tenant;
        $plan = $subscription->plan;

        $payment = $this->paymentService->createPaymentIntent('stripe', [
            'amount' => $plan->price,
            'currency' => 'usd',
            'type' => 'subscription',
            'reference_id' => $subscription->id,
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'product_name' => "Subscription Plan: {$plan->name}",
        ]);

        return response()->json([
            'message' => 'Payment intent created successfully',
            'payment' => $payment
        ]);
    }

   public function confirmPayment(Request $request)
{
    $request->validate([
        'payment_id' => 'required|exists:payments,id',
        'payment_method' => 'required|string|in:card,apple_pay,mada,cash_on_delivery',
        'notes' => 'nullable|string',
    ]);

    $payment = Payment::findOrFail($request->payment_id);

    return response()->json([
        'client_secret' => $payment->payment_data['client_secret'],
        'amount' => $payment->amount,
        'currency' => 'usd'
    ]);
}

    public function verifyPayment(Request $request)
    {
        $request->validate([
            'payment_intent_id' => 'required|string',
        ]);

        $verify = $this->paymentService->verify(
            'stripe',
            $request->payment_intent_id
        );

        return response()->json($verify);
    }

    
}


