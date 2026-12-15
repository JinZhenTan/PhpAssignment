<?php

/*
 * Shared: Member B (bookings) and Member C (events).
 * bookings.event_id and events.venue_booking_id point at each other, so the two
 * foreign keys are added after both tables exist.
 * Author: Tan Jin Zhen (Member B), Tang Jun Ping (Member C)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreign('event_id')->references('id')->on('events')->nullOnDelete();
        });
        Schema::table('events', function (Blueprint $table) {
            $table->foreign('venue_booking_id')->references('id')->on('bookings')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropForeign(['venue_booking_id']));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropForeign(['event_id']));
    }
};
