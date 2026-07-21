<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Reveal audit (wifi.md 2.4, checklist 9). Every plaintext reveal writes a row
 * here (viewer, credential, scope, whether step-up was used, timestamp), in
 * addition to the append-only audit_logs chain row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wifi_credential_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('credential_id')->constrained('wifi_credentials')->cascadeOnDelete();
            $table->foreignId('network_id')->constrained('wifi_networks')->cascadeOnDelete();
            $table->foreignId('viewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('scope');
            $table->boolean('stepped_up')->default(false);
            $table->timestamp('revealed_at')->useCurrent();
            $table->timestamps();

            $table->index(['estate_id', 'credential_id']);
            $table->index(['estate_id', 'viewer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wifi_credential_views');
    }
};
