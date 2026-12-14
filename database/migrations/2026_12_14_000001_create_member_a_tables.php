<?php

/*
 * Modules 1 and 2: User and Role Management, Club Management
 * Author: Ng Shao Kang (Member A)
 * Tables 2 to 6: students, staff, restrictions, clubs, club_memberships.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('student_no', 20)->unique();
            $table->string('programme', 10);
            $table->string('tutorial_group', 10)->nullable();
            $table->unsignedTinyInteger('year_of_study')->default(1);
            $table->timestamps();
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('staff_no', 20)->unique();
            $table->string('department', 100);
            $table->string('position', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('restrictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['booking_ban', 'borrowing_ban']);
            $table->string('reason', 255);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'lifted'])->default('active');
            $table->timestamps();
            $table->index(['user_id', 'type', 'status']);
        });

        Schema::create('clubs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->foreignId('advisor_id')->nullable()->constrained('staff', 'user_id')->nullOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected', 'inactive'])->default('pending');
            $table->timestamps();
        });

        Schema::create('club_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained('clubs')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students', 'user_id')->cascadeOnDelete();
            $table->enum('position', ['member', 'president', 'secretary', 'treasurer'])->default('member');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->dateTime('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['club_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club_memberships');
        Schema::dropIfExists('clubs');
        Schema::dropIfExists('restrictions');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('students');
    }
};
