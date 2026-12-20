<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('school_settings', 'sholat_dhuhur_start_time')) {
                $table->time('sholat_dhuhur_start_time')->nullable()->after('enable_sholat_jumat');
            }
            if (! Schema::hasColumn('school_settings', 'sholat_dhuhur_end_time')) {
                $table->time('sholat_dhuhur_end_time')->nullable()->after('sholat_dhuhur_start_time');
            }
            if (! Schema::hasColumn('school_settings', 'sholat_dhuha_start_time')) {
                $table->time('sholat_dhuha_start_time')->nullable()->after('sholat_dhuha_sync_time');
            }
            if (! Schema::hasColumn('school_settings', 'sholat_dhuha_end_time')) {
                $table->time('sholat_dhuha_end_time')->nullable()->after('sholat_dhuha_start_time');
            }
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $columns = [
                'sholat_dhuhur_start_time',
                'sholat_dhuhur_end_time',
                'sholat_dhuha_start_time',
                'sholat_dhuha_end_time',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('school_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
