<?php

namespace App\Notifications;

use App\Models\AiLevel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "The level you were waiting for is open." Sent once to everyone on that level's waiting list. */
class LevelOpened extends Notification
{
    public function __construct(public AiLevel $level) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = __('app.levels.level_n', ['n' => n($this->level->number)]).sep().$this->level->text('title');

        return (new MailMessage)
            ->subject(__('app.mail.level_subject', ['level' => $name]))
            ->view(['mail.message', 'mail.message-text'], [
                'heading' => __('app.mail.level_heading', ['level' => $name]),
                'lines' => [__('app.mail.level_text')],
                'button' => [__('app.mail.level_button'), $this->level->startUrl()],
                'footer' => __('app.mail.level_footer'),
            ]);
    }
}
