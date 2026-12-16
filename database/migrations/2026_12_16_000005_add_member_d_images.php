<?php

/*
 * Module 7 (Member D): a photo for each equipment type.
 * The file itself lives in public/uploads; the column keeps its path inside that folder.
 * Author: Ng Wei Hong (Member D)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->string('image_path', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('equipment', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
