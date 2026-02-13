<?php

namespace App\Repositories\Eloquent;

use App\Models\Invoice;
use App\Models\WalletTransaction;
use App\Repositories\Contracts\SuperAdminDashboardRepositoryInterface;
use App\Models\Coupon;
use App\Models\Category;
use App\Models\Service;
use App\Models\Order;
use App\Models\User;
use App\Models\Tenant;


class SuperAdminDashboardRepository implements SuperAdminDashboardRepositoryInterface
{
    public function countTenants(): int
    {
      return Tenant::count();
    }


    public function countProviders(): int
    {
      return User::where('type', 'service_provider')->count();
    }


    public function countCustomers(): int
    {
      return User::where('type', 'customer')->count();
    }


    public function countOrders(): int
    {
      return Order::count();
    }


    public function countCategories(): int
    {
      return Category::count();
    }


    public function countServices(): int
    {
      return Service::count();
    }


    public function sumRevenue(): float
    {
       return (float) Order::where('status', 'paid')->sum('total_amount');
    }


    public function countRefundedOrders(): int
    {
       return Order::where('status', 'refunded')->count();
    }


    public function countCoupons(): int
    {
    return Coupon::count();
    }


    public function countInvoices(): int
    {
       return Invoice::count();
    }


    public function wallet(): float
    {
       return (float) WalletTransaction::where('type', 'super_admin')->sum('amount');
    }
}
