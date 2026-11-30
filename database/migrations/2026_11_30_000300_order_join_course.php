<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A Zirak Plus order can remember the class the learner was trying to join, so paying enrols them in it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->foreignId('join_course_id')->nullable()->constrained('courses')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropConstrainedForeignId('join_course_id'));
    }
};
