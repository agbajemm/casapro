<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive columns on the global personal_access_tokens table (Sanctum).
 * Owned by B1 (users/tokens spine). SECURITY.md Section 3: stepped_up_until is
 * server-side, never client-asserted. impersonated_by carries the real actor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->timestamp('stepped_up_until')->nullable()->after('expires_at');
            $table->unsignedBigInteger('impersonated_by')->nullable()->after('stepped_up_until');
            $table->unsignedBigInteger('acting_estate_id')->nullable()->after('impersonated_by');
            $table->string('last_ip', 45)->nullable()->after('acting_estate_id');
        });
    }

    public function down(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->dropColumn(['stepped_up_until', 'impersonated_by', 'acting_estate_id', 'last_ip']);
        });
    }
};
