<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] WiFi networks (wifi.md 2.1). scope = estate | building | amenity | unit.
 * `instructions_html` is rich text sanitized on write (SanitizedHtml allowlist).
 * `sharing_rule` gates resident guest-share (guest networks shareable; unit-scope
 * never shareable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wifi_networks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('scope'); // estate | building | amenity | unit
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->string('ssid');
            $table->string('security_type')->default('WPA2'); // WPA2 | WPA3 | WPA | nopass
            $table->string('band')->nullable();
            $table->text('instructions_html')->nullable();
            $table->json('isp_contact')->nullable();
            $table->string('sharing_rule')->default('none'); // none | guest
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unsignedInteger('rotation_interval_days')->nullable();
            $table->unsignedInteger('rotation_reminder_lead_days')->nullable();
            $table->timestamp('rotation_due_at')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->index(['estate_id', 'scope', 'scope_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wifi_networks');
    }
};
