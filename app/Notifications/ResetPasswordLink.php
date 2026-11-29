<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The link for choosing a new password. */
class ResetPasswordLink extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('app.mail.reset_subject'))
            ->view(['mail.message', 'mail.message-text'], [
                'heading' => __('app.mail.reset_heading'),
                'lines' => [__('app.mail.reset_text', ['minutes' => n(config('auth.passwords.users.expire'))])],
                'button' => [__('app.mail.reset_button'), route('password.reset', ['token' => $this->token, 'email' => $notifiable->email])],
                'footer' => __('app.mail.reset_ignore'),
            ]);
    }
}
