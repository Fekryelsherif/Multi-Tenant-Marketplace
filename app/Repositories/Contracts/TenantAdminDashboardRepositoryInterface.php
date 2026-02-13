<?php

namespace App\Repositories\Contracts;
interface TenantAdminDashboardRepositoryInterface
{
    public function ordersPerProvider(int $tenantId);

    public function countActiveServices(int $tenantId);

    public function countRefundRequests(int $tenantId);

    public function countSupportTickets(int $tenantId);

    public function topServices(int $tenantId);

    public function recentOrders(int $tenantId);

    public function topProviders(int $tenantId);

    public function topCustomers(int $tenantId);

    public function topServicesTable(int $tenantId);

    public function countProviders(int $tenantId): int;
    public function countCustomers(int $tenantId): int;
    public function countOrders(int $tenantId): int;
    public function wallet(int $tenantId);

}
