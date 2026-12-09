<?php

namespace App\Notifications;

use App\Models\EmailLoginCode;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailLoginCodeNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $code) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your '.config('app.name').' login code')
            ->line('Use the code below to sign in:')
            ->line('**'.$this->code.'**')
            ->line('This code expires in '.EmailLoginCode::LIFETIME_MINUTES.' minutes.')
            ->line('If you did not request this code, you can ignore this email.');
    }
}
