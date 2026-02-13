<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Customer\CustomerDashboardController;
use App\Http\Controllers\Api\Customer\OrderController;
use App\Http\Controllers\Api\Customer\OrderMarkAsPaidController;
use App\Http\Controllers\Api\Customer\OrderOfflinePaymentController;
use App\Http\Controllers\Api\Customer\OrderPaymentIntentPayController;
use App\Http\Controllers\Api\Customer\OrderWebhookController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentHistoryController;
use App\Http\Controllers\Api\ServiceProvider\ProviderDashboardController;
use App\Http\Controllers\Api\SuperAdmin\AdminDashboardController;
use App\Http\Controllers\Api\SuperAdmin\AuditLogController;
use App\Http\Controllers\Api\SuperAdmin\MarkAsPaidController;
use App\Http\Controllers\Api\SuperAdmin\SubscriptionPlanController;
use App\Http\Controllers\Api\SuperAdmin\SuperAdminTenantController;
use App\Http\Controllers\Api\SuperAdmin\SuperAdminUserController;
use App\Http\Controllers\Api\SupportController;
use App\Http\Controllers\Api\Tenant\CategoryController;
use App\Http\Controllers\Api\Tenant\CommissionRateController;
use App\Http\Controllers\Api\Tenant\CouponController;
use App\Http\Controllers\Api\Tenant\OfflinePaymentController;
use App\Http\Controllers\Api\Tenant\PaymentIntentPay;
use App\Http\Controllers\Api\Tenant\PaymentIntentPayController;
use App\Http\Controllers\Api\Tenant\ServiceController;
use App\Http\Controllers\Api\Tenant\TenantAdminDashboardController;
use App\Http\Controllers\Api\Tenant\TenantAdminRegistrationController;
use App\Http\Controllers\Api\Tenant\TenantRegistrationController;
use App\Http\Controllers\Api\Tenant\VatController;
use App\Http\Controllers\Api\Tenant\WebhookController;
use App\Http\Controllers\Api\UserProfileController;
use App\Http\Controllers\Api\WalletController;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Termwind\Components\Ol;












/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/


    Route::post('auth/register/customer', [AuthController::class, 'registerCustomer']);
    Route::post('auth/register/provider', [AuthController::class, 'registerProvider']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);

    Route::get('auth/reset-password/verify', [AuthController::class, 'verifyResetToken']);
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');



    Route::middleware('auth:sanctum')->group(function(){
        Route::post('admin-users', [AdminUserController::class, 'store']);
        Route::get('admin-users', [AdminUserController::class, 'index']);
        Route::get('admin-users/providers', [AdminUserController::class, 'providers']);
        Route::get('admin-users/customers', [AdminUserController::class, 'customers']);
        Route::get('admin-users/{user}',[AdminUserController::class, 'show']);
        Route::put('admin-users/{user}', [AdminUserController::class, 'update']);
        Route::delete('admin-users/{user}',[AdminUserController::class, 'destroy']);

    });

// Route::middleware(['tenant'])->group(function () {
//     Route::post('tenant-users', [AdminUserController::class, 'store']);
//     Route::get('tenant-users', [AdminUserController::class, 'index']);
//     Route::get('tenant-users/providers', [AdminUserController::class, 'providers']);
//     Route::get('tenant-users/customers', [AdminUserController::class, 'customers']);
//     Route::get('tenant-users/{id}',[AdminUserController::class, 'show']);
//     Route::put('tenant-users/{id}', [AdminUserController::class, 'update']);
//     Route::delete('tenant-users/{id}',[AdminUserController::class, 'destroy']);

// });

Route::prefix('admin')->middleware('auth:sanctum')->group(function(){
    Route::post('tenant-admins', [SuperAdminUserController::class, 'store']);
    Route::get('tenant-admins', [SuperAdminUserController::class, 'index']);
    Route::get('tenant-admins/{user}',[SuperAdminUserController::class, 'show']);
    Route::put('tenant-admins/{user}', [SuperAdminUserController::class, 'update']);
    Route::delete('tenant-admins/{user}',[SuperAdminUserController::class, 'destroy']);
    Route::get('/tenant-admin/exists', [SuperAdminUserController::class, 'existsTenantAdmin']);
});



Route::middleware('auth:sanctum')->group(function(){
    Route::post('categories', [CategoryController::class, 'store']);
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{category}',[CategoryController::class, 'show']);
    Route::put('categories/{category}', [CategoryController::class, 'update']);
    Route::delete('categories/{category}',[CategoryController::class, 'destroy']);
});

Route::middleware('auth:sanctum')->group(function(){
   Route::post('services', [ServiceController::class, 'store']);
    Route::get('services', [ServiceController::class, 'index']);
    Route::get('services/{service}',[ServiceController::class, 'show']);
    Route::put('services/{service}', [ServiceController::class, 'update']);
    Route::delete('services/{service}',[ServiceController::class, 'destroy']);
});

   Route::prefix('coupons')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [CouponController::class, 'index']);
    Route::post('/', [CouponController::class, 'store']);
    Route::get('/{id}', [CouponController::class, 'show']);
    Route::put('/{coupon}', [CouponController::class, 'update']);
    Route::delete('/{coupon}', [CouponController::class, 'destroy']);
    Route::get('/{id}/usage', [CouponController::class, 'usage']);
});


    Route::prefix('subscription-plans')->middleware(['auth:sanctum'])->group(function () {
        Route::get('/', [SubscriptionPlanController::class, 'index']);
        Route::post('/', [SubscriptionPlanController::class, 'store']);
        Route::get('/{subscriptionPlan}', [SubscriptionPlanController::class, 'show']);
        Route::put('/{subscriptionPlan}', [SubscriptionPlanController::class, 'update']);
        Route::delete('/{subscriptionPlan}', [SubscriptionPlanController::class, 'destroy']);
    });



    Route::prefix('commission-rates')->middleware(['auth:sanctum'])->group(function () {
        Route::get('/', [CommissionRateController::class, 'index']);
        Route::post('/', [CommissionRateController::class, 'store']);
        Route::get('/{commissionRate}', [CommissionRateController::class, 'show']);
        Route::put('/{commissionRate}', [CommissionRateController::class, 'update']);
        Route::delete('/{commissionRate}', [CommissionRateController::class, 'destroy']);
    });


     Route::prefix('vats')->middleware(['auth:sanctum'])->group(function () {
        Route::get('/', [VatController::class, 'index']);
        Route::post('/', [VatController::class, 'store']);
        Route::get('/{vat}', [VatController::class, 'show']);
        Route::put('/{vat}', [VatController::class, 'update']);
        Route::delete('/{vat}', [VatController::class, 'destroy']);
    });

    Route::post('/tenants/register', [TenantRegistrationController::class, 'register']);
    Route::post('/tenants/register-admin', [TenantAdminRegistrationController::class, 'register']);

    Route::prefix('tenants')->middleware('auth:sanctum')->group(function () {
        Route::post('{subscription}/renew', [TenantRegistrationController::class, 'renew']);
        Route::post('{subscription}/cancel', [TenantRegistrationController::class, 'cancel']);
    });

    Route::prefix('admin')->middleware(['auth:sanctum'])->group(function () {
    Route::get('tenant-subscriptions', [SuperAdminTenantController::class, 'index']);
    Route::get('tenant-subscriptions/{subscription}', [SuperAdminTenantController::class, 'show']);
    Route::patch('tenant-subscriptions/{subscription}/status', [SuperAdminTenantController::class, 'updateStatus']);
    Route::patch('tenant-subscriptions/{subscription}/payment-status', [SuperAdminTenantController::class, 'updatePaymentStatus']);
    Route::delete('tenant-subscriptions/{subscription}', [SuperAdminTenantController::class, 'destroy']);
});




    Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
        Route::get('offline-payments', [MarkAsPaidController::class,'index']);
        Route::post('offline-payments/{id}/mark-paid', [MarkAsPaidController::class,'markPaid']);
});

    Route::post('/tenants/offline-request', [OfflinePaymentController::class, 'requestOffline'])->middleware('auth:sanctum');

    Route::prefix('payments')->middleware('auth:sanctum')->group(function () {

        Route::post('createPaymentIntent', [PaymentIntentPayController::class,'createPaymentIntent']);
        Route::post('verifyPayment', [PaymentIntentPayController::class,'verifyPayment']);
        Route::post('confirmPayment', [PaymentIntentPayController::class, 'confirmPayment']);

    });

    Route::prefix('tenant')->middleware('auth:sanctum')->group(function () {
        Route::get('subscriptions/reminders', [TenantRegistrationController::class, 'getReminders']);
        Route::get('subscriptions/expired', [TenantRegistrationController::class, 'getExpired']);
});


Route::prefix('tenant')->middleware('auth:sanctum')->group(function () {
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::put('orders/{order}', [OrderController::class, 'update']);
    Route::delete('orders/{order}', [OrderController::class, 'destroy']);
    Route::get('my-orders', [OrderController::class, 'myOrders']);


    Route::post('orders/{order}/request-refund', [OrderController::class,'requestRefund']);
    Route::post('orders/{order}/approve-refund', [OrderController::class,'approveRefund']);
});
Route::prefix('payments')->middleware('auth:sanctum')->group(function () {

    Route::post('orders/payment-intent/create', [OrderPaymentIntentPayController::class, 'createPaymentIntent']);
    Route::post('orders/payment-intent/confirm', [OrderPaymentIntentPayController::class, 'confirmPayment']);
    Route::get('tenant/payment-history', [PaymentHistoryController::class, 'index']);
    Route::get('payment-methods', [PaymentHistoryController::class, 'methods']);


  //  Route::post('orders/payment-intent/verify', [OrderPaymentIntentPayController::class, 'verifyPayment']);
});

    Route::post('offline-payments/orders', [OrderOfflinePaymentController::class, 'requestOffline'])->middleware('auth:sanctum');

Route::prefix('tenant-admin')->middleware('auth:sanctum')->group(function () {

    Route::get('offline-payments/orders', [OrderMarkAsPaidController::class,'index']);
    Route::post('offline-payments/{id}/mark-paid', [OrderMarkAsPaidController::class,'markPaid']);
});

    Route::post('webhook/orders/stripe', [OrderWebhookController::class, 'handleStripe']);

    Route::post('manual-payment-complete/{paymentIntentId}', [OrderWebhookController::class, 'manualCompletePayment'])
    ->middleware('auth:sanctum'); 


Route::prefix('tenant')->middleware('auth:sanctum')->group(function () {
    Route::get('invoices', [InvoiceController::class, 'index']);
    Route::get('invoices/{id}', [InvoiceController::class, 'show']);
});

Route::prefix('transactions')->middleware('auth:sanctum')->group(function() {
    Route::get('/wallet', [WalletController::class, 'myWallet']);
    Route::get('wallet/tenant', [WalletController::class, 'tenant']);
    Route::get('wallet/provider', [WalletController::class, 'provider']);

});

Route::prefix('support')->middleware('auth:sanctum')->group(function () {
    Route::post('/', [SupportController::class, 'create']);
    Route::post('/tenant-admin', [SupportController::class, 'tenantAdminCreate']);
    Route::get('/tenant', [SupportController::class, 'indexForTenant']);
    Route::get('/my', [SupportController::class, 'myTickets']);
    Route::get('/admin/list-tickets', [SupportController::class, 'listAllTickets']);
    Route::get('/{id}', [SupportController::class, 'show']);
});



Route::get('admin/dashboard', [AdminDashboardController::class, 'index'])->middleware('auth:sanctum');

Route::get('tenant-admin/dashboard', [TenantAdminDashboardController::class, 'index'])->middleware('auth:sanctum');

Route::get('service-provider/dashboard', [ProviderDashboardController::class, 'index'])->middleware('auth:sanctum');

Route::get('customer/dashboard', [CustomerDashboardController::class, 'index'])->middleware('auth:sanctum');


Route::middleware('auth:sanctum')->group(function(){
    Route::get('profile', [UserProfileController::class,'show']);
    Route::put('profile', [UserProfileController::class,'update']);
    Route::delete('profile', [UserProfileController::class,'delete']);
});

Route::middleware('auth:sanctum')->group(function(){
    Route::get('notifications', [NotificationController::class,'index']);
    Route::get('notifications/unread', [NotificationController::class,'unread']);
    Route::get('notifications/unread-count', [NotificationController::class,'unreadCount']);
    Route::post('notifications/{id}/read', [NotificationController::class,'markAsRead']);
    Route::post('notifications/read-all', [NotificationController::class,'markAllAsRead']);
});

Route::get('super-admin/audit-logs', [AuditLogController::class, 'index'])->middleware('auth:sanctum');



//  "payment_intent_id": "pi_3SbzxcCMlhwNxJVx1kWvyNhq",
//  "client_secret": "pi_3SbzxcCMlhwNxJVx1kWvyNhq_secret_4KJ41QiP1hMtBqGc7OCg4nrrQ",
