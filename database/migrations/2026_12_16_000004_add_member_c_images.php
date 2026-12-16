<?php

/*
 * Module 5 (Member C): a poster image for each event.
 * The file itself lives in public/uploads; the column keeps its path inside that folder.
 * Author: Tang Jun Ping (Member C)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('image_path', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
