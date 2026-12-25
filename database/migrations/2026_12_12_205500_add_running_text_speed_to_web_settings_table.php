<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('web_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('running_text_speed')->default(20)->after('running_text');
            $table->unsignedSmallInteger('running_text_speed_mobile')->default(30)->after('running_text_speed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('web_settings', function (Blueprint $table) {
            $table->dropColumn(['running_text_speed', 'running_text_speed_mobile']);
        });
    }
};

