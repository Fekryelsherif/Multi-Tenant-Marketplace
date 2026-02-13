<?php

namespace App\Services;

use App\Repositories\Contracts\SuperAdminDashboardRepositoryInterface;

class SuperAdminDashboardService
{
    protected SuperAdminDashboardRepositoryInterface $repo;


    public function __construct(SuperAdminDashboardRepositoryInterface $repo)
    {
    $this->repo = $repo;
    }


    public function getDashboardData(): array
    {
        return [
            'cards' => [
                'total_tenants' => $this->repo->countTenants(),
                'total_providers' => $this->repo->countProviders(),
                'total_customers' => $this->repo->countCustomers(),
                'total_orders' => $this->repo->countOrders(),
                'total_categories' => $this->repo->countCategories(),
                'total_services' => $this->repo->countServices(),
                'total_revenue' => $this->repo->sumRevenue(),
                'refunded_orders' => $this->repo->countRefundedOrders(),
                'total_coupons' => $this->repo->countCoupons(),
                'total_invoices' => $this->repo->countInvoices(),
                'wallet' => $this->repo->wallet()
            ]
        ];
    }
}
