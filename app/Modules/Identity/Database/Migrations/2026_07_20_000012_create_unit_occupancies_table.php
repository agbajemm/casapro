<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_occupancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role'); // owner | tenant | shortlet_guest | household_member | domestic_staff
            $table->timestamp('starts_at')->useCurrent();
            $table->timestamp('ends_at')->nullable();
            $table->string('status')->default('active'); // active | closing | closed
            $table->unsignedBigInteger('rent_amount')->nullable(); // kobo, reminder engine (M1/M4)
            $table->unsignedTinyInteger('rent_due_day')->nullable();
            $table->string('rent_frequency')->nullable(); // monthly | quarterly | annual
            $table->timestamps();

            $table->index(['estate_id', 'unit_id', 'status']);
            $table->index(['estate_id', 'user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_occupancies');
    }
};
