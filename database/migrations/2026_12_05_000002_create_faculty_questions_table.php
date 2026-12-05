<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A question an instructor typed into Ask Claude: the page, what Claude looked up, the answer, what was dropped, the cost.
        // Rows are kept 90 days (RW-D21), as in the marketing strategy sim.
        Schema::create('faculty_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('page', 16);
            $table->text('question');
            $table->text('answer')->nullable();
            $table->string('status', 16)->default('pending'); // pending, shown or dropped
            $table->json('lookups')->nullable();
            $table->json('dropped')->nullable();
            $table->unsignedSmallInteger('figures_checked')->default(0);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->decimal('cost_usd', 8, 4)->default(0);
            $table->string('model', 64)->nullable();
            $table->timestamps();
            $table->index(['section_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_questions');
    }
};
