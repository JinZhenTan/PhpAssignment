<?php

/*
 * Module 3 (Member B): a photo for each facility, and a photo of the problem on a fault report.
 * The file itself lives in public/uploads; the column keeps its path inside that folder.
 * Author: Tan Jin Zhen (Member B)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->string('image_path', 120)->nullable();
        });
        Schema::table('fault_reports', function (Blueprint $table) {
            $table->string('image_path', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('facilities', fn (Blueprint $table) => $table->dropColumn('image_path'));
        Schema::table('fault_reports', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
