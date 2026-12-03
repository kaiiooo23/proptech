<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(public string $invitationUrl) {}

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
            ->subject('Undangan menjadi penghuni kost')
            ->greeting('Anda diundang menjadi penghuni kost')
            ->line('Pemilik kost mengundang Anda untuk membuat akun penyewa.')
            ->action('Terima undangan', $this->invitationUrl)
            ->line('Undangan ini berlaku selama 48 jam dan hanya dapat digunakan satu kali.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['invitation_url' => $this->invitationUrl];
    }
}
