<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->type, ['tenant_admin','super_admin']);
    }

    public function view(User $user, SupportTicket $ticket): bool
    {
        if ($user->type === 'super_admin') return true;
        if ($user->type === 'tenant_admin' && $user->tenant_id === $ticket->tenant_id) return true;
        if ($ticket->user_id && $ticket->user_id === $user->id) return true;
        return false;
    }
}
