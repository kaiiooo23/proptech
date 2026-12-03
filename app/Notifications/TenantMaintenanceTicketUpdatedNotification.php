<?php

namespace App\Notifications;

use App\Models\MaintenanceTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantMaintenanceTicketUpdatedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public MaintenanceTicket $ticket) {}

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
        $mail = (new MailMessage)
            ->subject('Pembaruan komplain perawatan')
            ->greeting('Halo '.$notifiable->name)
            ->line('Status komplain Anda: '.str_replace('_', ' ', $this->ticket->status).'.');

        if ($this->ticket->resolution_notes) {
            $mail->line($this->ticket->resolution_notes);
        }

        return $mail->action('Lihat komplain', route('tenant.maintenance-tickets.show', $this->ticket));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['maintenance_ticket_id' => $this->ticket->id, 'status' => $this->ticket->status];
    }
}
