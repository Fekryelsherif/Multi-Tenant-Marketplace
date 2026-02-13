<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;

use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class OrderPaymentIntentPayController extends Controller
{
    public function createPaymentIntent(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer|exists:orders,id'
        ]);

        $order = Order::findOrFail($request->order_id);

        $paymentService = app(PaymentService::class);

        $payment = $paymentService->createPaymentIntent('stripe', [
            'tenant_id'     => $order->tenant_id,
            'customer_id'   => $order->customer_id,
            'reference_id'  => $order->id,
            'type'          => 'order',
            'amount'        => $order->total_amount,
            'currency'      => 'usd',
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

        $paymentService = app(PaymentService::class);

        $verify = $paymentService->verify('stripe', $request->payment_intent_id);

        return response()->json($verify);
    }
}
