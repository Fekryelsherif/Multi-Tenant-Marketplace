<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Payment;
use App\Payments\OfflineAdapter;
use App\Payments\StripeAdapter;
use App\Payments\StripeAdapterMock;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\CommissionRateRepositoryInterface;
use App\Repositories\Contracts\CommissionTransactionRepositoryInterface;
use App\Repositories\Contracts\CouponRepositoryInterface;
use App\Repositories\Contracts\CustomerDashboardRepositoryInterface;
use App\Repositories\Contracts\InvoiceRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\OfflinePaymentRepositoryInterface;
use App\Repositories\Contracts\OrderItemRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\ServiceProviderDashboardRepositoryInterface;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use App\Repositories\Contracts\SuperAdminDashboardRepositoryInterface;
use App\Repositories\Contracts\SuperAdminTenantRepositoryInterface;
use App\Repositories\Contracts\SuperAdminUserRepositoryInterface;
use App\Repositories\Contracts\SupportTicketRepositoryInterface;
use App\Repositories\Contracts\TenantAdminRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantSubscriptionRepositoryInterface;
use App\Repositories\Contracts\UserProfileRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\VatRepositoryInterface;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use App\Repositories\Eloquent\AuditLogRepository;
use App\Repositories\Eloquent\CategoryRepository;
use App\Repositories\Eloquent\CommissionRateRepository;
use App\Repositories\Eloquent\CommissionTransactionRepository;
use App\Repositories\Eloquent\CouponRepository;
use App\Repositories\Eloquent\CustomerDashboardRepository;
use App\Repositories\Eloquent\InvoiceRepository;
use App\Repositories\Eloquent\NotificationRepository;
use App\Repositories\Eloquent\OfflinePaymentRepository;
use App\Repositories\Eloquent\OrderItemRepository;
use App\Repositories\Eloquent\OrderRepository;
use App\Repositories\Eloquent\PaymentRepository;

use App\Repositories\Eloquent\ServiceProviderDashboardRepository;
use App\Repositories\Eloquent\ServiceRepository;
use App\Repositories\Eloquent\SubscriptionPlanRepository;
use App\Repositories\Eloquent\SuperAdminDashboardRepository;
use App\Repositories\Eloquent\SuperAdminTenantRepository;
use App\Repositories\Eloquent\SuperAdminUserRepository;
use App\Repositories\Eloquent\SupportTicketRepository;
use App\Repositories\Eloquent\TenantAdminRepository;
use App\Repositories\Eloquent\TenantRepository;
use App\Repositories\Eloquent\TenantSubscriptionRepository;
use App\Repositories\Eloquent\UserProfileRepository;
use App\Repositories\Eloquent\UserRepository;
use App\Repositories\Eloquent\VatRepository;
use App\Repositories\Eloquent\WalletTransactionRepository;
use App\Services\PaymentService;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\In;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, function () {
            return new TenantContext();
        });

      $this->app->bind('tenant', function () {
        return TenantContext::get();
     });


        $this->app->bind(ServiceRepositoryInterface::class, ServiceRepository::class);
        $this->app->bind(CouponRepositoryInterface::class, CouponRepository::class);
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, CategoryRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(SuperAdminUserRepositoryInterface::class,SuperAdminUserRepository::class);
        $this->app->bind(SuperAdminTenantRepositoryInterface::class,SuperAdminTenantRepository::class);
        $this->app->bind(SubscriptionPlanRepositoryInterface::class,SubscriptionPlanRepository::class);
        $this->app->bind(CommissionRateRepositoryInterface::class,CommissionRateRepository::class);
        $this->app->bind(VatRepositoryInterface::class,VatRepository::class);
        $this->app->bind(TenantRepositoryInterface::class, TenantRepository::class);
        $this->app->bind(TenantSubscriptionRepositoryInterface::class, TenantSubscriptionRepository::class);
        $this->app->bind(TenantAdminRepositoryInterface::class, TenantAdminRepository::class);
        $this->app->bind(OfflinePaymentRepositoryInterface::class, OfflinePaymentRepository::class);
        $this->app->bind(InvoiceRepositoryInterface::class,InvoiceRepository::class);
        $this->app->bind(WalletTransactionRepositoryInterface::class, WalletTransactionRepository::class);
        $this->app->bind(CommissionTransactionRepositoryInterface::class, CommissionTransactionRepository::class);
        $this->app->bind(PaymentRepositoryInterface::class, PaymentRepository::class);
        $this->app->bind(OrderItemRepositoryInterface::class, OrderItemRepository::class);
        $this->app->bind(SupportTicketRepositoryInterface::class, SupportTicketRepository::class);
        $this->app->bind(TenantAdminRepositoryInterface::class, TenantAdminRepository::class);
        $this->app->bind(ServiceProviderDashboardRepositoryInterface::class,ServiceProviderDashboardRepository::class);
        $this->app->bind(CustomerDashboardRepositoryInterface::class,CustomerDashboardRepository::class);
        $this->app->bind(SuperAdminDashboardRepositoryInterface::class,SuperAdminDashboardRepository::class);
        $this->app->bind(UserProfileRepositoryInterface::class, UserProfileRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);
        $this->app->bind(AuditLogRepositoryInterface::class, AuditLogRepository::class);







// $this->app->singleton(\App\Services\PaymentService::class, function ($app) {
        //     $manager = new \App\Services\PaymentService();
        //     // register adapters via container so dependencies are injected
        //     $manager->initiate('stripe', $app->make(\App\Payments\StripeAdapter::class));
        //     $manager->initiate('offline', $app->make(\App\Payments\OfflineAdapter::class));
        //     return $manager;
        // });



    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (!app()->runningInConsole() || in_array('l5-swagger:generate', $_SERVER['argv'] ?? [], true)) { config(['l5-swagger.defaults.scanOptions.analyser' => new \OpenApi\Analysers\ReflectionAnalyser([new \OpenApi\Analysers\AttributeAnnotationFactory(), new \OpenApi\Analysers\DocBlockAnnotationFactory()])]); }

    }
}
