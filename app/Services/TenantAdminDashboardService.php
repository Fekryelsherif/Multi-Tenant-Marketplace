<?php

namespace App\Services;
use App\Repositories\Eloquent\TenantAdminDashboardRepository;

class TenantAdminDashboardService
{
    protected TenantAdminDashboardRepository $repo;


    public function __construct(TenantAdminDashboardRepository $repo)
    {
       $this->repo = $repo;
    }


    public function getDashboardData(int $tenantId): array
    {
        return [
            'cards' => [
                'total_providers' => $this->repo->countProviders($tenantId),
                'total_customers' => $this->repo->countCustomers($tenantId),
                'total_orders' => $this->repo->countOrders($tenantId),
                'total_revenue' => $this->repo->wallet($tenantId),
                'refund_requests' => $this->repo->countRefundRequests($tenantId),
                'active_services' => $this->repo->countActiveServices($tenantId),
                'support_tickets' => $this->repo->countSupportTickets($tenantId)
                ],
                'charts' => [
                'orders_per_provider' => $this->repo->ordersPerProvider($tenantId),
                'top_services' => $this->repo->topServices($tenantId)
                ],
                'tables' => [
                'recent_orders' => $this->repo->recentOrders($tenantId),
                'top_providers' => $this->repo->topProviders($tenantId),
                'top_services' => $this->repo->topServicesTable($tenantId),
                'top_customers' => $this->repo->topCustomers($tenantId)
            ]
        ];
    }
}
