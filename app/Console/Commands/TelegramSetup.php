<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramBot;
use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('zirak:telegram-setup {--commands-only : Only refresh the command list; leave the webhook as it is}')]
#[Description('Register the Telegram webhook and bot commands (run once after setting TELEGRAM_* in .env)')]
class TelegramSetup extends Command
{
    public function handle(TelegramClient $telegram): int
    {
        if (! $telegram->configured() || ! filled(config('services.telegram.webhook_secret'))) {
            $this->error('Set TELEGRAM_BOT_TOKEN, TELEGRAM_BOT_USERNAME and TELEGRAM_WEBHOOK_SECRET in .env first.');

            return self::FAILURE;
        }

        if (! $this->option('commands-only')) {
            $url = route('webhooks.telegram');
            $result = $telegram->call('setWebhook', [
                'url' => $url,
                'secret_token' => config('services.telegram.webhook_secret'),
                'allowed_updates' => ['message', 'callback_query'],
                'drop_pending_updates' => false,
            ]);

            if (! $result?->json('ok')) {
                $this->error('setWebhook failed: '.($result?->json('description') ?? 'no response'));

                return self::FAILURE;
            }
            $this->info('Webhook set to '.$url);
        }

        // '' = the list for every other Telegram language (English).
        foreach (['prs' => 'fa', 'ps' => 'ps', 'en' => 'en', 'en ' => ''] as $locale => $code) {
            app()->setLocale(trim($locale));
            $telegram->call('setMyCommands', array_filter(['language_code' => $code]) + [
                'commands' => array_map(fn (string $command) => ['command' => $command, 'description' => __('app.telegram.cmd_'.$command)], TelegramBot::COMMANDS),
            ]);
        }
        $this->info('Bot commands set in Dari, Pashto and English.');

        return self::SUCCESS;
    }
}
