<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceCreatedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */

    public function __construct(public Invoice $invoice) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tagihan kost baru')
            ->greeting('Halo '.$notifiable->name)
            ->line('Tagihan baru untuk periode '.$this->invoice->period_month->format('m/Y').'.')
            ->line('Total tagihan: Rp '.number_format((int) $this->invoice->total_amount, 0, ',', '.'))
            ->line('Jatuh tempo: '.$this->invoice->due_date->format('d-m-Y'))
            ->action('Masuk ke aplikasi', route('login'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['invoice_id' => $this->invoice->id];
    }
}
