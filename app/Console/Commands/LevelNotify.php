<?php

namespace App\Console\Commands;

use App\Models\AiLevel;
use App\Models\LevelInterest;
use App\Notifications\LevelOpened;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;
use Throwable;

/** Emails each level's waiting list once the level has a published course. Safe to run again: everyone is told once. */
class LevelNotify extends Command
{
    protected $signature = 'zirak:level-notify';

    protected $description = 'Tell people who were waiting for a level that it is open';

    public function handle(): int
    {
        $sent = 0;
        // "Open" for this email means there is something to study: a class with no lessons yet is not announced.
        foreach (AiLevel::active()->with('course')->get()->filter(fn (AiLevel $l) => $l->isOpen() && $l->course->lessons()->exists()) as $level) {
            LevelInterest::where('ai_level_id', $level->id)->whereNull('notified_at')->with('user')->chunkById(100, function ($rows) use ($level, &$sent) {
                foreach ($rows as $row) {
                    $row->update(['notified_at' => now()]); // first, so a failed send is never repeated forever
                    if ($row->user) {
                        app(TelegramNotifier::class)->levelOpened($row->user, $level);
                    }
                    if (! $row->user?->email) {
                        continue;
                    }
                    try {
                        App::setLocale($row->user->preferredLocale());
                        $row->user->notify(new LevelOpened($level));
                        $sent++;
                    } catch (Throwable $e) {
                        report($e);
                    }
                }
            });
        }
        $this->info("Level waiting lists: {$sent} emails sent.");

        return self::SUCCESS;
    }
}
