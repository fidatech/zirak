<?php

use App\Services\LevelClasses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/** Every AI level gets its own class now (see LevelClasses). Safe to run again; does nothing on an empty database. */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return; // tests set levels and classes up themselves
        }
        try {
            app(LevelClasses::class)->ensure();
        } catch (Throwable $e) {
            Log::warning('Level classes were not created in the migration; the hourly task will do it.', ['error' => $e->getMessage()]);
        }
    }

    public function down(): void {}
};
