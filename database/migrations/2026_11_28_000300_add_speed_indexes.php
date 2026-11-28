<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Indexes for the dashboard and catalog queries (by date and status). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->index(['status', 'paid_at']));
        Schema::table('orders', fn (Blueprint $t) => $t->index(['teacher_id', 'status', 'paid_at']));
        Schema::table('enrollments', fn (Blueprint $t) => $t->index('created_at'));
        Schema::table('courses', fn (Blueprint $t) => $t->index(['status', 'published_at']));
        Schema::table('lesson_completions', fn (Blueprint $t) => $t->index(['user_id', 'completed_at']));
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropIndex(['status', 'paid_at']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropIndex(['teacher_id', 'status', 'paid_at']));
        Schema::table('enrollments', fn (Blueprint $t) => $t->dropIndex(['created_at']));
        Schema::table('courses', fn (Blueprint $t) => $t->dropIndex(['status', 'published_at']));
        Schema::table('lesson_completions', fn (Blueprint $t) => $t->dropIndex(['user_id', 'completed_at']));
    }
};
