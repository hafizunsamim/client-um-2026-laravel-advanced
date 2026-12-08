<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // The week calendar: some facilities, one date range.
            $table->index(['facility_id', 'starts_at']);
            // The usage export: one faculty, in date order.
            $table->index(['tenant_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['facility_id', 'starts_at']);
            $table->dropIndex(['tenant_id', 'starts_at']);
        });
    }
};
