<?php

/*
 * Module 1 and 2 (Member A): a profile photo for each user and a logo or cover image for each club.
 * The file itself lives in public/uploads; the column keeps its path inside that folder.
 * Author: Ng Shao Kang (Member A)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('image_path', 120)->nullable();
        });
        Schema::table('clubs', function (Blueprint $table) {
            $table->string('image_path', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('image_path'));
        Schema::table('clubs', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
