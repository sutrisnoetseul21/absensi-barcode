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
        Schema::table('school_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('school_settings', 'enable_sholat_dhuha')) {
                $table->boolean('enable_sholat_dhuha')->default(false)->after('enable_sholat_jumat');
            }
            if (! Schema::hasColumn('school_settings', 'sholat_dhuha_days')) {
                $table->json('sholat_dhuha_days')->nullable()->after('enable_sholat_dhuha');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('school_settings', 'sholat_dhuha_days')) {
                $columns[] = 'sholat_dhuha_days';
            }
            if (Schema::hasColumn('school_settings', 'enable_sholat_dhuha')) {
                $columns[] = 'enable_sholat_dhuha';
            }
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
