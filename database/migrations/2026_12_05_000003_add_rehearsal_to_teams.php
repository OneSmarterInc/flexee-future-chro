<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RW-D26: an instructor's rehearsal team. It is a team in the class that holds one staff login, so an instructor can
 * play the sim alone. Every list of teams for results, the gradebook, the replay and reports leaves it out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->boolean('rehearsal')->default(false)->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('rehearsal');
        });
    }
};
