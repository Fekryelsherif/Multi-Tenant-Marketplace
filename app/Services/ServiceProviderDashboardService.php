<?php

namespace App\Services;

use App\Repositories\Contracts\ServiceProviderDashboardRepositoryInterface;

class ServiceProviderDashboardService
{
    protected ServiceProviderDashboardRepositoryInterface $repo;

    public function __construct(ServiceProviderDashboardRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function getDashboardData(int $providerId): array
    {
        return [
            'cards' => [
                'total_orders'     => $this->repo->countTotalOrders($providerId),
                'wallet'           => $this->repo->wallet($providerId),
                'pending_orders'   => $this->repo->countPendingOrders($providerId),
                'paid_orders'      => $this->repo->countPaidOrders($providerId),
                'refund_requests'  => $this->repo->countRefundRequests($providerId),
            ],
            'tables' => [
                'latest_orders'    => $this->repo->latestOrders($providerId),
                'refund_requests'  => $this->repo->refundRequests($providerId),
            ],
        ];
    }
}
