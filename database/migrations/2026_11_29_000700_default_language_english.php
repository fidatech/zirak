<?php

use App\Services\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * English becomes the language a new visitor sees first. Saved as a setting so it wins over an old
 * value in .env and stays editable in Admin → Settings → Language. People who already chose a language keep it.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Accounts made without a language (by an admin or a command) now start in English too.
        Schema::table('users', fn (Blueprint $table) => $table->string('locale', 5)->default('en')->change());

        $settings = app(Settings::class);
        $settings->refresh();
        if (! $settings->isSaved('default_locale')) {
            $settings->save(['default_locale' => 'en']);
        }
    }

    public function down(): void {}
};
