<?php

/*
 * Modules 5 and 6: Event Proposal and Approval; Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * Tables 10 to 13: events, registrations, attendances, merit_records.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained('clubs');
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->enum('category', ['sports', 'academic', 'cultural', 'community']);
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            $table->unsignedInteger('quota');
            $table->decimal('budget', 10, 2)->default(0);
            $table->unsignedTinyInteger('merit_points')->default(3);
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'completed', 'cancelled'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('staff', 'user_id')->nullOnDelete();
            $table->string('rejection_reason', 255)->nullable();
            $table->unsignedBigInteger('venue_booking_id')->nullable();
            $table->timestamps();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students', 'user_id')->cascadeOnDelete();
            $table->string('qr_token', 80)->unique();
            $table->enum('status', ['registered', 'waitlisted', 'cancelled'])->default('registered');
            $table->dateTime('registered_at');
            $table->timestamps();
            $table->unique(['event_id', 'student_id']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->dateTime('check_in_time');
            $table->foreignId('scanned_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('merit_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->unique()->constrained('attendances')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students', 'user_id')->cascadeOnDelete();
            $table->unsignedTinyInteger('points');
            $table->dateTime('awarded_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merit_records');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('events');
    }
};
