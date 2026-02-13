<?php

namespace App\Repositories\Eloquent;

use App\Models\Order;
use App\Models\Service;
use App\Models\SupportTicket;
use App\Repositories\Contracts\CustomerDashboardRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CustomerDashboardRepository implements CustomerDashboardRepositoryInterface
{
    public function countOrders(int $customerId): int
    {
        return Order::where('customer_id', $customerId)->count();
    }

    public function countCompletedOrders(int $customerId): int
    {
        return Order::where('customer_id', $customerId)
            ->where('status', 'completed')
            ->count();
    }

    public function countPendingOrders(int $customerId): int
    {
        return Order::where('customer_id', $customerId)
            ->where('status', 'pending')
            ->count();
    }

    public function countRefundRequests(int $customerId): int
    {
        return Order::where('customer_id', $customerId)
            ->where('status', 'refunded')
            ->count();
    }

    public function totalMoneySpent(int $customerId): float
    {
        return Order::where('customer_id', $customerId)
            ->whereIn('status', ['paid', 'completed'])
            ->sum('total_amount');
    }

    public function recentOrders(int $customerId)
    {
        return Order::with(['service:id,name', 'provider:id,fname,lname'])
            ->where('customer_id', $customerId)
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'service_name' => $order->service->name ?? null,
                    'provider_name' => trim(($order->provider->fname ?? '') . ' ' . ($order->provider->lname ?? '')),
                    'status' => $order->status,
                    'total_amount' => $order->total_amount,
                    'created_at' => $order->created_at
                ];
            });
    }

    public function refundRequests(int $customerId)
    {
        return Order::with('service:id,name')
            ->where('customer_id', $customerId)
            ->where('status', 'refunded')
            ->latest()
            ->get()
            ->map(function ($order) {
                return [
                    'order_id' => $order->id,
                    'service_name' => $order->service->name ?? null,
                    'total_amount' => $order->total_amount,
                    'refunded_at' => $order->updated_at
                ];
            });
    }


    public function countSupportTickets(int $tenantId): int
{
    return SupportTicket::query()
        ->where('tenant_id', $tenantId)
        ->where('user_role', 'customer')
        ->count();
}


}
