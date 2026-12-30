<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('school_settings', 'dapodik_bridge_enabled')) {
                $table->boolean('dapodik_bridge_enabled')->default(false)->after('cbt_api_key');
            }

            if (! Schema::hasColumn('school_settings', 'dapodik_bridge_key')) {
                $table->text('dapodik_bridge_key')->nullable()->after('dapodik_bridge_enabled');
            }

            if (! Schema::hasColumn('school_settings', 'dapodik_bridge_last_sync_at')) {
                $table->timestamp('dapodik_bridge_last_sync_at')->nullable()->after('dapodik_bridge_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $columns = [];
            foreach (['dapodik_bridge_last_sync_at', 'dapodik_bridge_key', 'dapodik_bridge_enabled'] as $col) {
                if (Schema::hasColumn('school_settings', $col)) {
                    $columns[] = $col;
                }
            }

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
