<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\CommissionTransactionRepositoryInterface;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function __construct(
        protected WalletTransactionRepositoryInterface $walletRepo,
        protected CommissionTransactionRepositoryInterface $commissionRepo
    ) {}

    public function recordOrderPayment(Order $order)
    {
        if ($order->status !== 'paid') {
            return;
        }

        DB::transaction(function() use ($order) {

            $commission = $this->commissionRepo->getByOrder($order->id);
            $commissionAmount = $commission->commission ?? 0;
            $vatAmount = $commission->vat ?? 0;

            $this->walletRepo->create([
                'order_id' => $order->id,
                'tenant_id' => $order->tenant_id,
                'type' => 'super_admin',
                'amount' => $order->total_amount,
                'status' => 'pending',
                'released_at' => now()->addMinutes(1),
            ]);

            $this->walletRepo->create([
                'order_id' => $order->id,
                'provider_id' => $order->provider_id,
               // 'tenant_id' => $order->tenant_id,
                'type' => 'provider',
                'amount' => $order->base_price - ($order->discount ?? 0),
                'status' => 'pending',
                'released_at' => now()->addMinute(1),
            ]);

            $this->walletRepo->create([
                'order_id' => $order->id,
                'tenant_id' => $order->tenant_id,
                'type' => 'tenant',
                'amount' => $order->total_amount - ($order->base_price - ($order->discount ?? 0)),
                'status' => 'pending',
                'released_at' => now()->addMinute(1),
            ]);
        });
    }

    public function releasePendingTransactions()
    {
        $pending = $this->walletRepo->getPendingReleases();
        $settledOrders = new Collection();

        foreach($pending as $transaction) {
            $this->walletRepo->update($transaction, [
                'status' => 'completed'
            ]);

            if ($transaction->type !== 'super_admin') {
                $this->walletRepo->create([
                    'order_id' => $transaction->order_id,
                    'tenant_id' => $transaction->tenant_id,
                    'type' => 'super_admin',
                    'amount' => - $transaction->amount,
                    'status' => 'completed',
                    'released_at' => null,
                ]);

                $settledOrders->push($transaction->order_id);
            }
        }

        $uniqueOrders = $settledOrders->unique();

        foreach ($uniqueOrders as $orderId) {
            $order = Order::find($orderId);
            if ($order && $order->settlement_status === 'pending') {
                $order->update([
                    'settlement_status' => 'settled',
                    'settled_at' => now(),
                ]);
            }
        }
    }

   public function getUserWallet(User $user)
{
    return $this->walletRepo->getUserWallet($user);
}


    public function tenantHistory(int $tenantId)
    {
        return $this->walletRepo->getTenantWallet($tenantId);
    }

   public function providerHistory(User $user)
{
    return $this->walletRepo->getProviderWallet($user);
}

}
