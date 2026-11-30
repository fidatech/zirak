<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Class communities (one room per course), reports, student stories, and the means to warn, mute and ban. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('banned_at')->nullable();
            $table->string('ban_reason')->nullable();
            $table->timestamp('muted_until')->nullable();
            $table->unsignedSmallInteger('strikes')->default(0); // warnings from the community filter
        });

        Schema::create('community_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = the Zirak assistant
            $table->boolean('is_bot')->default(false);
            $table->text('body')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_kind', 10)->nullable(); // image | audio
            $table->timestamp('hidden_at')->nullable();
            $table->string('hidden_reason')->nullable();
            $table->timestamps();
            $table->index(['course_id', 'id']);
        });

        Schema::create('community_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['community_message_id', 'user_id']);
        });

        // Badges earned for achievements, and "student of the month" awards (key month:YYYY-MM, rank 1-3).
        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('badge', 40);
            $table->unsignedTinyInteger('rank')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'badge']);
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->string('video_id', 64)->nullable(); // Bunny Stream video
            $table->string('status', 12)->default('pending'); // pending | approved | rejected
            $table->string('reject_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('community_reports');
        Schema::dropIfExists('community_messages');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['banned_at', 'ban_reason', 'muted_until', 'strikes']));
    }
};
