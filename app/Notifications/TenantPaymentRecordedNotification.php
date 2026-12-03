<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantPaymentRecordedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Payment $payment) {}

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
            ->subject('Pembayaran tagihan kost tercatat')
            ->greeting('Halo '.$notifiable->name)
            ->line('Pembayaran sebesar Rp '.number_format((int) $this->payment->amount, 0, ',', '.').' telah dicatat.')
            ->action('Lihat tagihan', route('tenant.invoices.show', $this->payment->invoice_id));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['payment_id' => $this->payment->id, 'invoice_id' => $this->payment->invoice_id];
    }
}
