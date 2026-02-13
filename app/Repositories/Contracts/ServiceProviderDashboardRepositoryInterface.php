<?php

namespace App\Repositories\Contracts;
interface ServiceProviderDashboardRepositoryInterface
{
    public function countTotalOrders(int $providerId): int;
    public function wallet(int $providerId);
    public function countPendingOrders(int $providerId): int;
    public function countPaidOrders(int $providerId): int;
    public function countRefundRequests(int $providerId): int;
    public function latestOrders(int $providerId);
    public function refundRequests(int $providerId);
}