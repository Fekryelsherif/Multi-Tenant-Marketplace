<?php

namespace App\Services;

use App\Events\OrderRefundProcessed;
use App\Events\OrderRefundRequested;
use App\Models\Order;
use App\Repositories\Contracts\InvoiceRepositoryInterface;
use App\Repositories\Contracts\OrderItemRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use App\Services\CouponUsageService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RefundService
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepo,
        protected OrderItemRepositoryInterface $itemRepo,
        protected InvoiceRepositoryInterface $invoiceRepo,
        protected WalletTransactionRepositoryInterface $walletRepo,
        protected CouponUsageService $couponUsageService ,
    ) {}

    public function requestRefund(Order $order, int $requesterId, array $payload = []): Order
    {
        $paidAt = $order->paid_at;
        if (!$paidAt) {
            throw new \RuntimeException("Order not paid");
        }
        $refundableUntil = Carbon::parse($paidAt)->addDays(15);
        if (Carbon::now()->greaterThan($refundableUntil)) {
            throw new \RuntimeException("Refund window expired");
        }
        $order = $this->orderRepo->update($order, [
            'status' => 'refunded',
            'refund_requested_at' => now(),
            'refund_request_data' => json_encode($payload),
        ]);
        event(new OrderRefundRequested($order));
        return $order;
    }

    public function processRefund(Order $order, int $actorId): Order
    {
        $paidAt = $order->paid_at;
        if (!$paidAt) {
            throw new \RuntimeException("Order not paid");
        }
        $refundableUntil = Carbon::parse($paidAt)->addDays(15);
        if (Carbon::now()->greaterThan($refundableUntil)) {
            throw new \RuntimeException("Refund window expired");
        }

        DB::transaction(function() use ($order, $actorId) {

            $this->itemRepo->updateMany(
                $this->itemRepo->getByOrderId($order->id)
                    ->mapWithKeys(fn($it)=>[$it->id=>['price'=>0,'total'=>0]])
                    ->toArray()
            );

            $invoice = $this->invoiceRepo->findByOrder($order->id);
            if ($invoice) {
                $this->invoiceRepo->update($invoice, ['status'=>'inactive']);
            }

            $this->walletRepo->create([
                'order_id' => $order->id,
                'provider_id' => $order->provider_id,
                'tenant_id' => $order->tenant_id,
                'amount' => -1 * ($order->base_price - ($order->discount ?? 0)),
                'type' => 'provider',
                'status' => 'completed',
                'released_at' => now(),
            ]);

            $tenantShare = $order->total_amount - ($order->base_price - ($order->discount ?? 0));
            $this->walletRepo->create([
                'order_id' => $order->id,
                'tenant_id' => $order->tenant_id,
                'amount' => -1 * $tenantShare,
                'type' => 'tenant',
                'status' => 'completed',
                'released_at' => now(),
            ]);

            $this->walletRepo->create([
                'order_id' => $order->id,
                'tenant_id' => $order->tenant_id,
                'amount' => -1 * $order->total_amount,
                'type' => 'super_admin',
                'status' => 'completed',
                'released_at' => now(),
            ]);

            $this->orderRepo->update($order, [
                'status' => 'refunded',
                'total_amount' => 0,
                'base_price' => 0,
                'payment_status' => 'refunded',
                'refunded_at' => now(),
            ]);

            $this->couponUsageService->rollbackCouponForOrder($order);

            event(new OrderRefundProcessed($order, $actorId));
        });

        return $order->refresh();
    }
}