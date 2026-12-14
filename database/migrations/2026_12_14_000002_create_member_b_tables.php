<?php

/*
 * Modules 3 and 4: Facilities and Fault Reporting, Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Tables 7 to 9: facilities, bookings, fault_reports.
 *
 * Confirmed design decisions:
 *  - facilities.type is a key from the admin-editable list in config/campus.php
 *    (badminton, basketball and netball courts do not fit the brief's fixed five).
 *  - facilities.location is the official Penang map venue number (1 to 14).
 *  - facilities.parent_id: a court inside a hall. Booking the hall blocks its courts,
 *    and booking a court blocks the hall.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 30);
            $table->string('location', 3);
            $table->foreignId('parent_id')->nullable()->constrained('facilities')->nullOnDelete();
            $table->unsignedInteger('capacity')->default(1);
            $table->enum('bookable_by', ['student', 'club', 'both'])->default('student');
            $table->time('open_time')->default('08:00:00');
            $table->time('close_time')->default('22:00:00');
            $table->unsignedTinyInteger('max_hours_per_booking')->default(2);
            $table->unsignedTinyInteger('advance_days')->default(7);
            $table->enum('status', ['available', 'under_maintenance', 'inactive'])->default('available');
            $table->timestamps();
            $table->unique(['location', 'name']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities');
            $table->foreignId('student_id')->nullable()->constrained('students', 'user_id')->nullOnDelete();
            $table->unsignedBigInteger('event_id')->nullable();
            $table->enum('booking_type', ['personal', 'club'])->default('personal');
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            $table->enum('status', ['pending', 'confirmed', 'rejected', 'cancelled', 'checked_in', 'no_show'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('staff', 'user_id')->nullOnDelete();
            $table->dateTime('checked_in_at')->nullable();
            $table->string('qr_token', 80)->nullable()->unique();
            $table->timestamps();
            $table->index(['facility_id', 'start_datetime', 'end_datetime']);
        });

        Schema::create('fault_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities');
            $table->foreignId('reported_by')->constrained('users');
            $table->foreignId('assigned_to')->nullable()->constrained('staff', 'user_id')->nullOnDelete();
            $table->text('description');
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->enum('status', ['open', 'in_progress', 'resolved'])->default('open');
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fault_reports');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('facilities');
    }
};
