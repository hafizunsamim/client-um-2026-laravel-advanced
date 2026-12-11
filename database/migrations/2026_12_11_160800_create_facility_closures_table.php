<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_closures', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained();
            $table->foreignId('facility_id')->constrained();
            $table->foreignId('closed_by')->constrained('users');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason');
            $table->timestamps();

            // CreateBooking asks "is this facility closed at that time?" on every booking.
            $table->index(['facility_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_closures');
    }
};
