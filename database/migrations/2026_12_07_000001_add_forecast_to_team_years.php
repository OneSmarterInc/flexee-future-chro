<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PA-4: a team's odds on the three futures for a decision year, scored at the replay. Null means the team
 * left the box at even odds.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_years', function (Blueprint $table) {
            $table->json('forecast')->nullable()->after('cards');
        });
    }

    public function down(): void
    {
        Schema::table('team_years', function (Blueprint $table) {
            $table->dropColumn('forecast');
        });
    }
};
