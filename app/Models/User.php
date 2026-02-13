<?php

namespace App\Models;

use App\Traits\AuditLogTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens , AuditLogTrait;

    protected $fillable = [
        'fname',
        'lname',
        'email',
        'password',
        'type',
        'phone',
        'tenant_id',
        'reset_session_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * The tenant this user belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id',);
    }

    public function orders()
    {
        return $this->hasMany(Order::class , 'customer_id');
    }

    public function services()
    {
        return $this->hasMany(Service::class, 'provider_id');
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function offlinePayments()
    {
        return $this->hasMany(OfflinePayment::class, 'requested_by');
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function routeNotificationForMail($notification)
    {
        return $this->email;
    }



}