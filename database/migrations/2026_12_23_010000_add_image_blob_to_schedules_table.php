<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->string('image_path')->nullable()->change();
            $table->longText('image_data')->nullable()->after('image_path');
            $table->string('image_mime', 50)->nullable()->after('image_data');
            $table->unsignedInteger('image_size')->nullable()->after('image_mime');
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['image_data', 'image_mime', 'image_size']);
        });
    }
};
