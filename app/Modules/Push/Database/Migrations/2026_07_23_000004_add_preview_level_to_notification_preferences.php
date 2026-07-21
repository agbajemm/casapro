<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive extension of B1's notification_preferences (never a rewrite). push.md
 * adds a message preview_level key (full | sender | generic, default sender per
 * B3) that narrows community push previews. A REQUESTS entry asks Core to surface
 * this key on GET/PUT /me/notification-preferences; the push engine reads the
 * column directly meanwhile so the preference is honored end to end.
 *
 * MariaDB 10.4 note: the column is given a non-null default so existing rows are
 * backfilled without a useCurrent concern (it is a string, not a timestamp).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->string('preview_level', 20)->default('sender')->after('quiet_hours');
        });
    }

    public function down(): void
    {
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropColumn('preview_level');
        });
    }
};
