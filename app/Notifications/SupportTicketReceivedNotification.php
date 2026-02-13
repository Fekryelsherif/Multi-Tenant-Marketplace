<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupportTicketReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public SupportTicket $ticket;

    public function __construct(SupportTicket $ticket)
    {
        $this->ticket = $ticket;
    }

    public function via($notifiable)
    {
        return ['database', 'mail', 'broadcast'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'ticket_id' => $this->ticket->id,
            'subject' => $this->ticket->subject,
            'message' => 'A support request was submitted',
            'tenant_id' => $this->ticket->tenant_id,
            'user_role' => $this->ticket->user_role,
        ];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('New Support Request Received')
            ->line('A new support request was submitted.')
            ->line('Subject: '.$this->ticket->subject)
            ->action('View Ticket', url('/tenant/support/'.$this->ticket->id));
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'ticket_id' => $this->ticket->id,
            'subject' => $this->ticket->subject,
            'message' => 'A support request was submitted',
        ]);
    }
}
