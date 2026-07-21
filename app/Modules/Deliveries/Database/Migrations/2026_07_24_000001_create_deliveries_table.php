<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] The delivery lifecycle record (deliveries.md, ADDENDUM_C C5). A delivery is
 * expected (resident pre-cleared, mints a purpose:delivery M2 code) or a walk-up
 * (guard logged, no code). Status advances expected -> arrived -> in_custody ->
 * out_for_handover -> collected under an idempotent status guard. `courier_phone`
 * and the Parcel Snap/waybill data are PII purged 180 days after collected/close
 * (SECURITY.md 17.4); the record and its event trail are retained for disputes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('expected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('logged_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('access_code_id')->nullable()->constrained('access_codes')->nullOnDelete();
            $table->unsignedBigInteger('saved_vendor_id')->nullable();

            $table->string('kind')->default('expected'); // expected | walkup
            $table->string('status')->default('expected'); // expected|arrived|in_custody|out_for_handover|collected

            $table->string('vendor')->nullable();
            $table->text('description')->nullable();
            $table->string('courier_name')->nullable();
            $table->string('courier_phone')->nullable();   // PII, purged on schedule
            $table->boolean('perishable')->default(false);

            $table->string('drop_preference')->nullable(); // leave_at_gate|call_me|hand_to_staff
            $table->boolean('hold_requested')->default(false);
            $table->string('resolution')->nullable();       // let_up|hold_at_gate|hand_to_staff
            $table->unsignedBigInteger('named_occupancy_id')->nullable(); // release-to-named target

            $table->string('custody_location')->nullable();
            $table->json('parcel_snap')->nullable();        // {status, vendor, tracking, confidence} (purged with waybill)
            $table->string('proof_photo_path')->nullable();

            $table->unsignedBigInteger('received_occupancy_id')->nullable();
            $table->foreignId('received_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('expected_from')->nullable();
            $table->timestamp('expected_to')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('custody_at')->nullable();
            $table->timestamp('out_for_handover_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('pii_purged_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'unit_id', 'status']);
            $table->index(['estate_id', 'kind']);
            $table->index(['estate_id', 'collected_at']); // custody-aging + purge sweeps
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
