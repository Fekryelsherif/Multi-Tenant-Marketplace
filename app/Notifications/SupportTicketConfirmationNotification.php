<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class SupportTicketConfirmationNotification extends Notification implements ShouldQueue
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
            'message' => 'Your support request has been received and will be reviewed shortly.',
        ];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Support Request Received')
            ->greeting('Hello '.$this->ticket->user_fname)
            ->line('We have received your support request. Our team will review it and get back to you soon.')
            ->line('Thank you for reaching out.');
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'ticket_id' => $this->ticket->id,
            'message' => 'Your support request has been received',
        ]);
    }
}
