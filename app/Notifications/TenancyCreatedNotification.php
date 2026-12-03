<?php

namespace App\Notifications;

use App\Models\Tenancy;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenancyCreatedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Tenancy $tenancy) {}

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
            ->subject('Data sewa kost Anda telah dibuat')
            ->greeting('Halo '.$notifiable->name)
            ->line('Pemilik telah mencatat data sewa kamar Anda.')
            ->line('Kamar: '.$this->tenancy->room->room_number)
            ->line('Mulai: '.$this->tenancy->start_date->format('d-m-Y'))
            ->action('Masuk ke aplikasi', route('login'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['tenancy_id' => $this->tenancy->id];
    }
}
