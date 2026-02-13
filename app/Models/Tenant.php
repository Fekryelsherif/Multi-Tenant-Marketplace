<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Tenant extends Model
{
    use  AuditLogTrait , Notifiable;
    protected $fillable = [
        'name',
        'domain',
        'commission_rate',
        'settings',
        'is_active',
        'slug',

    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean'
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function coupons()
    {
        return $this->hasMany(Coupon::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function commissionTransactions()
    {
        return $this->hasMany(CommissionTransaction::class);
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function commissionRates()
    {
        return $this->hasMany(CommissionRate::class);
    }


    public function vats(){
        return $this->hasMany(Vat::class);
    }

     public function subscriptions()
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function activeSubscription()
    {
        return $this->hasOne(TenantSubscription::class)
                    ->where('status', 'active');
    }

    public function subscriptionPlans()
    {
        return $this->hasMany(SubscriptionPlan::class);
    }

    public function offlinePayments()
    {
        return $this->hasMany(OfflinePayment::class);
    }

     public function admin()
    {
        return $this->hasOne(User::class)->where('type', 'tenant_admin');
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }
}