<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/** The bot gained a full menu: register its new command list with Telegram where the bot is already connected. */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || blank(config('services.telegram.bot_token')) || blank(config('services.telegram.webhook_secret'))) {
            return;
        }
        try {
            Artisan::call('zirak:telegram-setup', ['--commands-only' => true]); // the webhook stays exactly as it is
        } catch (Throwable $e) {
            Log::warning('Telegram commands were not registered in the migration; press "Connect" in Admin → Settings → Telegram.', ['error' => $e->getMessage()]);
        }
    }

    public function down(): void {}
};
