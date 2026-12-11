<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RW-D56: a class's own changes to the readings (hidden, added, order).
 * Walk 11 Dec item 2: when an instructor chose to see a future that was drawn at random.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->json('readings')->nullable()->after('archived_at');
            $table->timestamp('future_seen_at')->nullable()->after('readings');
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropColumn(['readings', 'future_seen_at']);
        });
    }
};
