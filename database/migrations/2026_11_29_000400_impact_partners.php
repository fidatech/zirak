<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Impact numbers, partner enquiries, sponsored cohorts and "what happened after the certificate". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Both optional; only ever shown as totals (impact page, partner reports).
            $table->string('gender', 10)->nullable()->after('locale');
            $table->string('province', 40)->nullable()->after('gender');
        });

        Schema::create('cohorts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('partner')->nullable();
            $table->string('code', 40)->unique();
            $table->string('report_token', 64)->unique();
            $table->unsignedInteger('seats')->nullable(); // null = no limit
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cohort_course', function (Blueprint $table) {
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->primary(['cohort_id', 'course_id']);
        });

        Schema::create('cohort_user', function (Blueprint $table) {
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->primary(['cohort_id', 'user_id']);
        });

        Schema::create('partner_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('organization', 160);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->text('message');
            $table->string('locale', 5)->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->boolean('earned')->default(false); // earned money with a skill learned here
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outcomes');
        Schema::dropIfExists('partner_inquiries');
        Schema::dropIfExists('cohort_user');
        Schema::dropIfExists('cohort_course');
        Schema::dropIfExists('cohorts');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['gender', 'province']));
    }
};
