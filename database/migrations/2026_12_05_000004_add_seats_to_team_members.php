<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RW-D29: a team member can hold more than one seat, and any seat can be empty. `seats` holds the list of seats a
 * member holds; a row with no list still holds the one seat in `seat`. `seat` stays as the first seat held ('' when
 * none), so anything that reads one seat keeps working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->json('seats')->nullable()->after('seat');
        });
    }

    public function down(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->dropColumn('seats');
        });
    }
};
