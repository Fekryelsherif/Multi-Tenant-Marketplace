<?php

namespace App\Repositories\Eloquent;
use App\Models\Order;
use App\Models\Service;
use App\Models\SupportTicket;
use App\Models\WalletTransaction;
use App\Repositories\Contracts\TenantAdminDashboardRepositoryInterface;
use Illuminate\Support\Facades\DB;

class TenantAdminDashboardRepository implements TenantAdminDashboardRepositoryInterface
{
    public function countProviders(int $tenantId): int
    {
        return DB::table('users')
            ->where('tenant_id', $tenantId)
            ->where('type', 'service_provider')
            ->count();
    }

    public function countCustomers(int $tenantId): int
    {
        return DB::table('users')
            ->where('tenant_id', $tenantId)
            ->where('type', 'customer')
            ->count();
    }

    public function countOrders(int $tenantId): int
    {
        return Order::where('tenant_id', $tenantId)->count();
    }

    public function wallet(int $tenantId)
    {
        return WalletTransaction::where('type','tenant')->where('tenant_id', $tenantId)->sum('amount');
    }

    public function countRefundRequests(int $tenantId): int
    {
        return Order::where('tenant_id', $tenantId)
            ->where('status', 'refunded')
            ->count();
    }

    public function countActiveServices(int $tenantId): int
    {
        return Service::where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->count();
    }

    public function countSupportTickets(int $tenantId): int
    {
        return SupportTicket::where('tenant_id', $tenantId)->count();
    }

    public function ordersPerProvider(int $tenantId)
    {
        return Order::select('provider_id', DB::raw('COUNT(*) as total'))
            ->with('provider:id,fname,lname')
            ->where('tenant_id', $tenantId)
            ->groupBy('provider_id')
            ->get()
            ->map(function ($row) {
                return [
                    'provider_name' => trim(($row->provider->fname ?? '') . ' ' . ($row->provider->lname ?? '')),
                    'total' => $row->total
                ];
            });
    }

    public function topServices(int $tenantId)
    {
        return DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('services', 'order_items.service_id', '=', 'services.id')
            ->where('orders.tenant_id', $tenantId)
            ->select(
                'services.name',
                DB::raw('SUM(order_items.quantity) as total_quantity')
            )
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();
    }

    public function recentOrders(int $tenantId)
    {
        return Order::with(['customer:id,fname,lname', 'provider:id,fname,lname', 'service:id,name'])
            ->where('tenant_id', $tenantId)
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($row) {
                return [
                    'id' => $row->id,
                    'customer_name' => trim(($row->customer->fname ?? '') . ' ' . ($row->customer->lname ?? '')),
                    'provider_name' => trim(($row->provider->fname ?? '') . ' ' . ($row->provider->lname ?? '')),
                    'service_name' => $row->service->name ?? null,
                    'status' => $row->status,
                    'total_amount' => $row->total_amount
                ];
            });
    }

    public function topProviders(int $tenantId)
    {
        return Order::with('provider:id,fname,lname')
            ->select(
                'provider_id',
                DB::raw('SUM(total_amount) as total')
            )
            ->where('tenant_id', $tenantId)
            ->groupBy('provider_id')
            ->orderByDesc('total')
            ->take(10)
            ->get()
            ->map(function ($row) {
                return [
                    'provider_name' => trim(($row->provider->fname ?? '') . ' ' . ($row->provider->lname ?? '')),
                    'total' => $row->total
                ];
            });
    }

    public function topServicesTable(int $tenantId)
    {
        return $this->topServices($tenantId);
    }

    public function topCustomers(int $tenantId)
    {
        return Order::with('customer:id,fname,lname')
            ->select(
                'customer_id',
                DB::raw('SUM(total_amount) as total_spent')
            )
            ->where('tenant_id', $tenantId)
            ->groupBy('customer_id')
            ->orderByDesc('total_spent')
            ->take(10)
            ->get()
            ->map(function ($row) {
                return [
                    'customer_name' => trim(($row->customer->fname ?? '') . ' ' . ($row->customer->lname ?? '')),
                    'total_spent' => $row->total_spent
                ];
            });
    }
}
