<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TenantAdminRegistered
{
    use Dispatchable, SerializesModels;

    public User $admin;

    public function __construct(User $admin)
    {
        $this->admin = $admin;
    }

    public function broadcastOn()
    {
        return ['tenant-admin-registration-channel'];
    }

    public function broadcastAs()
    {
        return 'tenant-admin.registered';
    }
}