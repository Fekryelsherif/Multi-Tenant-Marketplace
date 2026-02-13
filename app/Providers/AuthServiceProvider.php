<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use App\Enum\UserRole;
use App\Models\Category;
use App\Models\CommissionRate;
use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Models\Vat;
use App\Models\WalletTransaction;
use App\Policies\CategoryPolicy;
use App\Policies\CommissionRatePolicy;
use App\Policies\CouponPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\ManagementTenantSubscriptionPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ServicePolicy;
use App\Policies\SubscriptionPlanPolicy;
use App\Policies\SupportTicketPolicy;
use App\Policies\TenantRegister;
use App\Policies\TenantSubscriptionPolicy;
use App\Policies\UserPolicy;
use App\Policies\VatPolicy;
use App\Policies\WalletPolicy;
use Illuminate\Console\View\Components\Warn;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Service::class => ServicePolicy::class,
        Order::class => OrderPolicy::class,
        Coupon::class => CouponPolicy::class,
        Category::class => CategoryPolicy::class,
        User::class => UserPolicy::class,
        SubscriptionPlan::class => SubscriptionPlanPolicy::class,
        CommissionRate::class => CommissionRatePolicy::class,
        Vat::class => VatPolicy::class,
        TenantSubscription::class => TenantSubscriptionPolicy::class,
       // TenantSubscription::class => ManagementTenantSubscriptionPolicy::class,
        Invoice::class => InvoicePolicy::class,
        WalletTransaction::class => WalletPolicy::class,
        Payment::class => PaymentPolicy::class,
        SupportTicket::class => SupportTicketPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::define('isSuperAdmin', function (User $user) {
        return $user->type === UserRole::SUPER_ADMIN;
    });

    Gate::define('manageTenant', function (User $user) {
        return in_array($user->type, [
            UserRole::SUPER_ADMIN,
            UserRole::TENANT_ADMIN
        ]);
   });

     $this->registerPolicies();

//    if (!Gate::allows('manageTenant')) {
//     return response()->json(['message' => 'Access denied'], 403);
// }


    }
}
