<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** People who asked to be told when a level's classes open. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_level_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['ai_level_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('level_interests');
    }
};
