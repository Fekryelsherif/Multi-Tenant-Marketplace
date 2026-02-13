<?php

namespace App\Repositories\Contracts;

interface CustomerDashboardRepositoryInterface
{
    public function countOrders(int $customerId): int;
    public function countCompletedOrders(int $customerId): int;
    public function countPendingOrders(int $customerId): int;
    public function countRefundRequests(int $customerId): int;
    public function totalMoneySpent(int $customerId): float;
    public function recentOrders(int $customerId);
    public function refundRequests(int $customerId);
    public function countSupportTickets(int $tenantId);
}
