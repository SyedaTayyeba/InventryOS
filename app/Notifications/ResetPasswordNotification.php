<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $plainToken,
        public string $companySlug,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = config('app.frontend_url', config('app.url'))
            . "/reset-password?token={$this->plainToken}&email=" . urlencode($notifiable->email)
            . "&company={$this->companySlug}";

        return (new MailMessage)
            ->subject('Reset your InventoryOS password')
            ->line('You requested a password reset.')
            ->action('Reset Password', $url)
            ->line('This link expires in 60 minutes. If you did not request this, no action is needed.');
    }
}
