<?php

use App\Services\Settings;
use Illuminate\Database\Migrations\Migration;

/**
 * Teachers' share goes from 70% to 55%, for course sales and for the Zirak Plus pool.
 * Saved as settings so it wins over an old value in .env; both stay editable in Admin → Settings.
 * Shares the owner already changed away from 70 are left alone. Past sales keep their own share.
 */
return new class extends Migration
{
    public function up(): void
    {
        $settings = app(Settings::class);
        $settings->refresh();
        $values = [];
        foreach (['teacher_share', 'plan_teacher_share'] as $key) {
            if (! $settings->isSaved($key) || (int) $settings->get($key) === 70) {
                $values[$key] = 55;
            }
        }
        if ($values) {
            $settings->save($values);
        }
    }

    public function down(): void {}
};
