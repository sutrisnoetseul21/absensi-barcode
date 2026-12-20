<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('school_settings', 'sholat_dhuha_sync_time')) {
                $table->time('sholat_dhuha_sync_time')->nullable()->default('09:00:00')->after('sholat_dhuha_days');
            }
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            if (Schema::hasColumn('school_settings', 'sholat_dhuha_sync_time')) {
                $table->dropColumn('sholat_dhuha_sync_time');
            }
        });
    }
};
