<?php

namespace App\Notifications;

use App\Services\EmailCodeService;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The 6-digit code that confirms an email address. Sent straight away (not queued) in the reader's language. */
class ConfirmEmailCode extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('app.mail.code_subject', ['code' => $this->code]))
            ->view(['mail.message', 'mail.message-text'], [
                'heading' => __('app.mail.code_heading'),
                'lines' => [__('app.mail.code_text', ['minutes' => n(EmailCodeService::MINUTES)])],
                'code' => $this->code,
                'footer' => __('app.mail.code_ignore'),
            ]);
    }
}
