<?php

namespace App\Repositories\Contracts;


interface SuperAdminDashboardRepositoryInterface
{
    public function countTenants(): int;
    public function countProviders(): int;
    public function countCustomers(): int;
    public function countOrders(): int;
    public function countCategories(): int;
    public function countServices(): int;
    public function sumRevenue(): float;
    public function countRefundedOrders(): int;
    public function countCoupons(): int;
    public function countInvoices(): int;
    public function wallet(): float;
}
