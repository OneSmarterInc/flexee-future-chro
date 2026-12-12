<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RW-D69: grading by four parts, as in DigitalCo. The parts (AI score, adjustment, reason), the total in steps of
 * 0.5, and the written feedback the team reads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_years', function (Blueprint $table) {
            $table->json('grade_parts')->nullable();
            $table->decimal('grade_total', 4, 1)->nullable();
            $table->text('grade_feedback')->nullable();
            $table->timestamp('grade_feedback_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('team_years', function (Blueprint $table) {
            $table->dropColumn(['grade_parts', 'grade_total', 'grade_feedback', 'grade_feedback_at']);
        });
    }
};
