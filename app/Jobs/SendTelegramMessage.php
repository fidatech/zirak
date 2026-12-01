<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Telegram\TelegramClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** One message from the bot to one person, sent outside the web request so a slow Telegram never slows the site. */
class SendTelegramMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $userId, public string $text, public array $buttons = [])
    {
        $this->afterCommit();
    }

    public function handle(TelegramClient $telegram): void
    {
        $user = User::find($this->userId);
        if (! $user?->telegram_id || ! $telegram->configured()) {
            return;
        }
        $response = $telegram->send($user->telegram_id, $this->text, $this->buttons);

        // 403 = they blocked the bot: stop the daily reminders too.
        if ($response?->status() === 403 && $user->telegram_reminders) {
            $user->forceFill(['telegram_reminders' => false])->save();
        }
    }
}
