<?php

/*
 * Modules 7 and 8: Equipment Inventory and Status; Equipment Loan and Return
 * Author: Ng Wei Hong (Member D)
 * Tables 14 to 17: equipment, equipment_items, equipment_loans, loan_lines.
 * equipment.category is a key from the admin-editable list in config/campus.php.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('category', 30);
            $table->boolean('is_tracked')->default(true);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->unsignedTinyInteger('max_per_loan')->default(2);
            $table->timestamps();
        });

        Schema::create('equipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->string('item_code', 20)->unique();
            $table->enum('status', ['available', 'reserved', 'on_loan', 'overdue', 'damaged', 'retired', 'lost'])->default('available');
            $table->string('condition_note', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students', 'user_id');
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->enum('status', ['requested', 'collected', 'returned', 'overdue', 'cancelled'])->default('requested');
            $table->dateTime('requested_at');
            $table->dateTime('collected_at')->nullable();
            $table->dateTime('due_at');
            $table->dateTime('returned_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('staff', 'user_id')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loan_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('equipment_loans')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment');
            $table->foreignId('item_id')->nullable()->constrained('equipment_items')->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->enum('return_condition', ['good', 'damaged', 'lost'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_lines');
        Schema::dropIfExists('equipment_loans');
        Schema::dropIfExists('equipment_items');
        Schema::dropIfExists('equipment');
    }
};
