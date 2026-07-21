<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive extension of B1's user_devices registry (never a rewrite of theirs).
 * The push contract (push.md Section 3, checklist item 5) requires that a physical
 * device be identified by a stable install id so that an FCM onTokenRefresh
 * rotation swaps the token on the existing row instead of leaving a duplicate.
 * B1's table upserts by (user_id, fcm_token); this column lets the push module's
 * DeviceRegistrar upsert by install id. A REQUESTS entry asks Core to route
 * POST /me/devices through the registrar so the endpoint gains the same semantics.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_devices', function (Blueprint $table) {
            $table->string('device_install_id', 191)->nullable()->after('fcm_token');
            $table->index(['user_id', 'device_install_id']);
        });
    }

    public function down(): void
    {
        Schema::table('user_devices', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'device_install_id']);
            $table->dropColumn('device_install_id');
        });
    }
};
