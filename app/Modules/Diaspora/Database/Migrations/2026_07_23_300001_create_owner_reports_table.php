<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Monthly AI-written Owner Report (diaspora.md M12). Verdict-first inverted
 * pyramid per SYNTHESIS 2.4. The FX rate is stamped immutably at issue time so
 * the USD projection never drifts. All stored money is kobo; USD is display only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('period', 7); // YYYY-MM
            $table->string('verdict_state'); // green | amber | red
            $table->string('headline');
            $table->text('verdict_line');
            $table->json('kpi_strip')->nullable();
            $table->text('narrative')->nullable();
            $table->json('needs_attention')->nullable(); // always present, [] when clean
            $table->json('evidence')->nullable();
            $table->json('fx')->nullable(); // {base, quote, rate, rate_stamped_at}
            $table->string('generated_by')->default('system'); // model id or "system"
            $table->string('label')->default('AI-written report');
            $table->json('delivery')->nullable(); // {in_app, email, parity}
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->unique(['estate_id', 'unit_id', 'period']);
            $table->index(['estate_id', 'owner_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_reports');
    }
};
