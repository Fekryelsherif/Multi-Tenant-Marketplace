<?php

namespace App\Listeners;

use App\Events\SupportTicketCreated;
use App\Models\User;
use App\Notifications\SupportTicketReceivedNotification;
use App\Notifications\SupportTicketConfirmationNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

class SendSupportNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(SupportTicketCreated $event)
    {
        $ticket = $event->ticket;

        $tenantAdmins = User::where('type', 'tenant_admin')
            ->when($ticket->tenant_id, fn($q) => $q->where('tenant_id', $ticket->tenant_id))
            ->get();

        $superAdmin = User::where('type', 'super_admin')->first();

        $recipients = $tenantAdmins->push($superAdmin)->filter()->unique('id');

        Notification::send($recipients, new SupportTicketReceivedNotification($ticket));

        if ($ticket->user_id) {
            $submitter = User::find($ticket->user_id);
            if ($submitter) {
                $submitter->notify(new SupportTicketConfirmationNotification($ticket));
            }
        } else {
            Notification::route('mail', $ticket->user_email)
                ->notify(new SupportTicketConfirmationNotification($ticket));
        }

        if ($superAdmin) {
            $superAdmin->notify(new SupportTicketConfirmationNotification($ticket));
        }
    }
}
