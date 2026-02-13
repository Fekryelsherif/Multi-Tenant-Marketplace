<?php

namespace App\Services;

use App\Repositories\Contracts\CustomerDashboardRepositoryInterface;

class CustomerDashboardService
{
    protected CustomerDashboardRepositoryInterface $repo;

    public function __construct(CustomerDashboardRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function getDashboardData(int $customerId): array
    {
        return [
            'cards' => [
                'total_orders' => $this->repo->countOrders($customerId),
                'completed_orders' => $this->repo->countCompletedOrders($customerId),
                'pending_orders' => $this->repo->countPendingOrders($customerId),
                'refund_requests' => $this->repo->countRefundRequests($customerId),
                'total_money_spent' => $this->repo->totalMoneySpent($customerId),
                'support_tickets' => $this->repo->countSupportTickets($customerId),
            ],
            'tables' => [
                'recent_orders' => $this->repo->recentOrders($customerId),
                'refund_requests' => $this->repo->refundRequests($customerId),
            ]
        ];
    }
}
