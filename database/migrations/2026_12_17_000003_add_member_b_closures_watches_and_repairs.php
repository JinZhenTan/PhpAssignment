<?php

/*
 * Modules 3 and 4 (Member B):
 * - facility_closures: planned maintenance windows when a facility cannot be booked;
 * - slot_watches: students waiting for a taken slot to free up;
 * - fault_report_supporters: other students saying "Me too" on an open fault report;
 * - fault_reports gain the repair note and "after" photo staff add when they mark it fixed.
 * Author: Tan Jin Zhen (Member B)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason', 200);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['facility_id', 'starts_at']);
        });

        Schema::create('slot_watches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            $table->dateTime('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['facility_id', 'student_id', 'start_datetime']);
        });

        Schema::create('fault_report_supporters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fault_report_id')->constrained('fault_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['fault_report_id', 'user_id']);
        });

        Schema::table('fault_reports', function (Blueprint $table) {
            $table->text('repair_note')->nullable();
            $table->string('repair_image_path', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fault_reports', fn (Blueprint $table) => $table->dropColumn(['repair_note', 'repair_image_path']));
        Schema::dropIfExists('fault_report_supporters');
        Schema::dropIfExists('slot_watches');
        Schema::dropIfExists('facility_closures');
    }
};
