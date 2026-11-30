<?php

namespace App\Notifications;

use App\Support\Awards;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** "You are a student of the month." Sent when the owner has chosen email as one of the awards. */
class AwardWon extends Notification
{
    public function __construct(public Carbon $month, public int $rank) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $month = n($this->month->translatedFormat('F Y'));
        $lines = [__('app.awards.mail_text', ['month' => $month, 'rank' => n($this->rank)])];
        if (Awards::has('plus') && config('zirak.subscription.enabled')) {
            $lines[] = __('app.awards.mail_plus', ['days' => n(config('zirak.subscription.days'))]);
        }
        if (Awards::has('certificate')) {
            $lines[] = __('app.awards.mail_certificate');
        }

        return (new MailMessage)
            ->subject(__('app.awards.mail_subject', ['month' => $month]))
            ->view(['mail.message', 'mail.message-text'], [
                'heading' => __('app.awards.mail_subject', ['month' => $month]),
                'lines' => $lines,
                'button' => [__('app.awards.mail_button'), route('certificates.index')],
                'footer' => __('app.awards.mail_footer'),
            ]);
    }
}
