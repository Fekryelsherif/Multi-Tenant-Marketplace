<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;

class InvoiceCreatedNotification extends Notification
{
    use Queueable;

    protected Invoice $invoice;

    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
    }

    public function via($notifiable)
    {
        return ['mail','database','broadcast'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject("Invoice {$this->invoice->number} issued")
            ->line("Invoice amount: {$this->invoice->amount} {$this->invoice->currency}")
            ->action('View Invoice', url("/invoices/{$this->invoice->id}"));
    }

    public function toDatabase($notifiable)
    {
        return [
            'invoice_id' => $this->invoice->id,
            'tenant_id' => $this->invoice->tenant_id,
            'number' => $this->invoice->number,
            'amount' => $this->invoice->amount,
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'invoice_id' => $this->invoice->id,
            'number' => $this->invoice->number,
            'amount' => $this->invoice->amount,
        ]);
    }
}
