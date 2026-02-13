<?php

namespace App\Repositories\Eloquent;

use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\WalletTransaction;
use App\Repositories\Contracts\ServiceProviderDashboardRepositoryInterface;

class ServiceProviderDashboardRepository implements ServiceProviderDashboardRepositoryInterface
{
    public function countTotalOrders(int $providerId): int
    {
        return Order::where('provider_id', $providerId)->count();
    }

    public function wallet(int $providerId)
    {
        return WalletTransaction::where('type', 'provider')
            ->where('provider_id', $providerId)
            ->sum('amount');
    }

    public function countPendingOrders(int $providerId): int
    {
        return Order::where('provider_id', $providerId)->where('status', 'pending')->count();
    }

    public function countPaidOrders(int $providerId): int
    {
        return Order::where('provider_id', $providerId)->where('status', 'paid')->count();
    }

    public function countRefundRequests(int $providerId): int
    {
        return Order::where('provider_id', $providerId)->where('status', 'refunded')->count();
    }

    public function latestOrders(int $providerId)
    {
        return Order::with(['customer:id,fname,lname', 'service:id,name'])
            ->where('provider_id', $providerId)
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($row) => [
                'id' => $row->id,
                'customer_name' => trim(($row->customer->fname ?? '') . ' ' . ($row->customer->lname ?? '')),
                'service_name' => $row->service->name ?? null,
                'status' => $row->status,
                'total_amount' => $row->total_amount
            ]);
    }

    public function refundRequests(int $providerId)
    {
        return Order::with(['customer:id,fname,lname', 'service:id,name'])
            ->where('provider_id', $providerId)
            ->where('status', 'refunded')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($row) => [
                'id' => $row->id,
                'customer_name' => trim(($row->customer->fname ?? '') . ' ' . ($row->customer->lname ?? '')),
                'service_name' => $row->service->name ?? null,
                'total_amount' => $row->total_amount,
                'refund_requested_at' => $row->refund_requested_at
            ]);
    }

}