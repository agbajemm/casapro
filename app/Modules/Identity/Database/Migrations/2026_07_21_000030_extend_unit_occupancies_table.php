<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive columns on unit_occupancies (identity.md 2.5, 3.3). Household members
 * and domestic staff hang under a primary via parent_occupancy_id and may not
 * hold a user account, so user_id becomes nullable and member fields are added.
 * Clearance state gates occupancy close.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_occupancies', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_occupancy_id')->nullable()->after('user_id');
            $table->string('member_name')->nullable()->after('parent_occupancy_id');
            $table->string('member_phone', 32)->nullable()->after('member_name');
            $table->string('relationship')->nullable()->after('member_phone');
            $table->string('close_reason')->nullable()->after('status');
            $table->json('clearance')->nullable()->after('close_reason');
        });

        // Members/staff may have no user account; make user_id nullable.
        Schema::table('unit_occupancies', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('unit_occupancies', function (Blueprint $table) {
            $table->dropColumn([
                'parent_occupancy_id', 'member_name', 'member_phone',
                'relationship', 'close_reason', 'clearance',
            ]);
        });
    }
};
