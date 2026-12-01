<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Jobs\SendTelegramMessage;
use App\Models\Course;
use App\Models\User;
use App\Services\Telegram\TelegramClient;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // An announcement from the bot to everyone who connected Telegram (or a part of them), each in their own language.
            Action::make('telegramAnnouncement')->label('Telegram announcement')->icon('heroicon-m-megaphone')->color('gray')
                ->visible(fn () => app(TelegramClient::class)->configured())
                ->modalDescription('Sent by the Zirak bot to people who connected Telegram. Each person gets the text in their own language; if that one is empty they get the first text you filled in. Banned accounts are skipped.')
                ->modalSubmitActionLabel('Send')
                ->schema([
                    Select::make('audience')->label('Send to')->required()->default('all')->native(false)
                        ->options(['all' => 'Everyone who connected Telegram', 'plus' => 'Zirak Plus subscribers', 'me' => 'Only me (a test)']
                            + Course::published()->orderBy('title')->pluck('title', 'id')->mapWithKeys(fn ($title, $id) => ['class:'.$id => 'Students of: '.$title])->all()),
                    Textarea::make('en')->label('English')->rows(3)->maxLength(1500),
                    Textarea::make('prs')->label('Dari')->rows(3)->maxLength(1500),
                    Textarea::make('ps')->label('Pashto')->rows(3)->maxLength(1500),
                ])
                ->action(function (array $data) {
                    $count = self::announce($data['audience'], array_filter(['en' => $data['en'] ?? null, 'prs' => $data['prs'] ?? null, 'ps' => $data['ps'] ?? null], 'filled'));
                    $count === null
                        ? Notification::make()->title('Write the message in at least one language')->warning()->send()
                        : Notification::make()->title("Announcement on its way to {$count} ".($count === 1 ? 'person' : 'people'))->body($count ? 'Messages go out over the next minutes.' : 'Nobody in this group has connected Telegram yet.')->success()->send();
                }),
            CreateAction::make(),
        ];
    }

    /** @param  array<string,string>  $texts  by locale  @return int|null people queued, or null when there is no text */
    public static function announce(string $audience, array $texts): ?int
    {
        if (! $texts) {
            return null;
        }
        $people = User::query()->whereNotNull('telegram_id')->whereNull('banned_at');
        match (true) {
            $audience === 'me' => $people->whereKey(auth()->id()),
            $audience === 'plus' => $people->whereHas('subscriptions', fn ($q) => $q->where('starts_at', '<=', now())->where('ends_at', '>', now())),
            str_starts_with($audience, 'class:') => $people->whereHas('enrollments', fn ($q) => $q->where('course_id', (int) substr($audience, 6))),
            default => null,
        };

        $count = 0;
        $people->select(['id', 'locale'])->chunkById(500, function ($users) use ($texts, &$count) {
            foreach ($users as $user) {
                SendTelegramMessage::dispatch($user->id, $texts[$user->locale] ?? reset($texts));
                $count++;
            }
        });

        return $count;
    }
}
