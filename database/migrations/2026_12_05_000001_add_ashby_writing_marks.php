<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The instructor's mark for a team's yearly paragraph (F10): a score out of 10, an adjustment that starts
        // at 0 and is added once, the instructor's note, and the AI's draft, which the instructor accepts or ignores.
        Schema::table('team_years', function (Blueprint $table) {
            $table->unsignedTinyInteger('writing_score')->nullable()->after('feedback_note');
            $table->smallInteger('writing_adjustment')->default(0)->after('writing_score');
            $table->text('writing_note')->nullable()->after('writing_adjustment');
            $table->json('writing_draft')->nullable()->after('writing_note');
            $table->string('writing_draft_note', 255)->nullable()->after('writing_draft');
        });
    }

    public function down(): void
    {
        Schema::table('team_years', fn (Blueprint $t) => $t->dropColumn(['writing_score', 'writing_adjustment', 'writing_note', 'writing_draft', 'writing_draft_note']));
    }
};
