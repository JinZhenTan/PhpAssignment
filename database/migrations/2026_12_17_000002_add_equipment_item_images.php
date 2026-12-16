<?php

/*
 * Module 7 (Member D): a photo of a tracked item's condition, for example the damage
 * found when it came back. The file lives in public/uploads.
 * Author: Ng Wei Hong (Member D)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_items', function (Blueprint $table) {
            $table->string('image_path', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('equipment_items', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
