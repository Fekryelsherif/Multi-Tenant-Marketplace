<?php

namespace App\Services;

use App\Events\OrderCreated;
use App\Events\OrderRefundProcessed;
use App\Events\OrderRefundRequested;
use App\Models\CommissionRate;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Service;
use App\Models\Vat;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Services\Payments\PaymentService;
use App\Traits\CalculatesPrice;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class OrderService
{
    use CalculatesPrice;
    public function __construct(
        protected OrderRepositoryInterface $orderRepo,
        protected PaymentService $paymentService
    ) {}

    public function getAll(array $filters = [])
    {
        return $this->orderRepo->paginate($filters);
    }

    public function myOrders(int $customerId, array $filters = [])
    {
        return $this->orderRepo->paginateForCustomer($customerId, $filters);
    }

    public function getById(int $id): Order
    {
        $order = $this->orderRepo->find($id);

        if (! $order) {
            throw new ModelNotFoundException("Order not found");
        }

        return $order;
    }


  public function createOrder(array $payload): Order
{
    $service = Service::findOrFail($payload['service_id']);

    $providerId = $payload['provider_id'] ?? $this->getDefaultProviderForService(
        $payload['tenant_id'],
        $service->id
    );

    $quantity = $payload['quantity'] ?? 1;

    $basePrice = $service->base_price;

    $commissionRate = CommissionRate::where('tenant_id', $service->tenant_id)->value('rate')?? 0;

    $vatRate = Vat::where('tenant_id', $service->tenant_id)->value('rate');

    $coupon = Coupon::where('service_id', $service->id)->first();

    $calculated = $this->computePrice(
        basePrice: $service->base_price,
        commissionRate: $commissionRate,
        vatRate: $vatRate,
        coupon: $coupon ?? null
    );

    $total_amount = $calculated['total'] * $quantity;

    $order = $this->orderRepo->create([
        'tenant_id'         => $payload['tenant_id'],
        'customer_id'       => $payload['customer_id'],
        'service_id'        => $service->id,
        'provider_id'       => $providerId,
        'base_price'        => $calculated['base_price'] * $quantity,
        'commission'        => $calculated['commission_amount'] * $quantity,
        'vat'               => $calculated['vat_amount'] * $quantity,
        'discount'          => $calculated['discount_amount'] * $quantity,
        'total_amount'      => $total_amount,
        'payment_method'    => $payload['payment_method'] ?? 'stripe',
        'payment_status'    => 'unpaid',
        'notes'             => $payload['notes'] ?? null,
        'status'            => 'pending',
    ]);


    $order->items()->create([
        'service_id' => $service->id,
        'quantity'   => $quantity,
        'price'      => $service->base_price,
        'total'      => $service->base_price * $quantity,
    ]);

    event(new OrderCreated($order));

    return $order;
}


    private function getDefaultProviderForService(int $tenantId, int $serviceId): int
{
    return Service::where('tenant_id', $tenantId)
        ->where('id', $serviceId)
        ->value('provider_id')
        ?? throw new \Exception("No provider available for this service");
}




    public function updateOrder(int $id, array $payload): Order
{
    $order = $this->getById($id);

    if (in_array($order->status, ['paid','completed','refunded'])) {
        unset($payload['quantity'], $payload['payment_method']);
        return $this->orderRepo->update($order, $payload);
    }

    $quantity = $payload['quantity'] ?? ($order->items->first()->quantity ?? 1);

    $service = Service::findOrFail($order->service_id);

    $basePrice = $service->base_price;

    $commissionRate = CommissionRate::where('tenant_id', $order->tenant_id)->value('rate') ?? 0;
    $vatRate        = Vat::where('tenant_id', $order->tenant_id)->value('rate') ?? 0;

    $coupon = Coupon::where('service_id', $service->id)->first();

    $price = $this->computePrice(
        basePrice: $basePrice * $quantity,
        commissionRate: $commissionRate,
        vatRate: $vatRate,
        coupon: $coupon
    );

    $updatedOrder = $this->orderRepo->update($order, [
        'base_price'     => $basePrice,
        'commission'     => $price['commission_amount'],
        'vat'            => $price['vat_amount'],
        'discount'       => $price['discount_amount'],
        'total_amount'   => $price['total'],
        'payment_method' => $payload['payment_method'] ?? $order->payment_method,
        'payment_status' => $order->payment_status,
        'notes'          => $payload['notes'] ?? $order->notes,
        'status'         => $payload['status'] ?? $order->status,
    ]);

    $order->items()->updateOrCreate(
        ['service_id' => $service->id],
        [
            'quantity' => $quantity,
            'price'    => $basePrice,
            'total'    => $basePrice * $quantity
        ]
    );

    return $updatedOrder;
}


    public function deleteOrder(int $id): void
    {
        $order = $this->getById($id);

        if (in_array($order->status, ['paid','completed','refunded'])) {
            throw new \RuntimeException("Cannot delete an order that is already paid/completed/refunded");
        }

        $this->orderRepo->delete($order);
    }



    public function initiatePayment(Order $order, ?string $method = null, array $extra = []): array
    {
        $method = $method ?? $order->payment_method ?? 'stripe';

        $payload = array_merge([
            'amount'       => (float) $order->final_total,
            'currency'     => $extra['currency'] ?? 'EGP',
            'reference_id' => $order->id,
            'type'         => 'order',
            'tenant_id'    => $order->tenant_id,
            'customer_id'  => $order->customer_id,
        ], $extra);

        $payment = $this->paymentService->createPaymentIntent($method, $payload);

        return $payment->payment_data ?? [];
    }


    public function confirmPayment(Order $order, string $method, array $payload)
    {
        $payment = $this->paymentService->confirm(
            $method,
            $payload['payment_intent_id']
        );

        $this->orderRepo->update($order, [
            'status'         => 'paid',
            'payment_status' => 'paid',
            'payment_data'   => $payment,
            'paid_at'        => now(),
        ]);

        return $payment;
    }


    public function requestRefund(Order $order, array $payload): Order
    {
        $order = $this->orderRepo->requestRefund($order, $payload);
        event(new OrderRefundRequested($order));
        return $order;
    }


    public function processRefund(Order $order): Order
    {
        $order = $this->orderRepo->processRefund($order);
        event(new OrderRefundProcessed($order, auth()->id()));
        return $order;
    }
}