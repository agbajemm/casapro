<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] WiFi credentials (wifi.md 2.2, SECURITY.md 5). `password` is an encrypted
 * cast (Laravel Crypt), never returned in list/card responses; plaintext only via
 * the audited reveal endpoint. A rotation issues a new version and retires the
 * prior. `occupancy_id` + `expires_at` bind a stayer-scoped credential to a booking
 * window so it expires at checkout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wifi_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('network_id')->constrained('wifi_networks')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->text('password'); // encrypted cast
            $table->string('status')->default('active'); // active | retired | expired

            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->timestamp('rotation_due_at')->nullable();

            $table->unsignedBigInteger('occupancy_id')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'network_id', 'status']);
            $table->index(['estate_id', 'occupancy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wifi_credentials');
    }
};
