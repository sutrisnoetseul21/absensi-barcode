<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('teachers', 'dapodik_id')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->uuid('dapodik_id')->nullable()->unique()->after('id');
            });
        }

        if (! Schema::hasColumn('students', 'dapodik_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->uuid('dapodik_id')->nullable()->unique()->after('id');
            });
        }

        if (! Schema::hasColumn('classes', 'dapodik_id')) {
            Schema::table('classes', function (Blueprint $table) {
                $table->uuid('dapodik_id')->nullable()->unique()->after('id');
            });
        }

        if (! Schema::hasColumn('mata_pelajarans', 'dapodik_id')) {
            Schema::table('mata_pelajarans', function (Blueprint $table) {
                $table->string('dapodik_id', 50)->nullable()->unique()->after('id');
            });
        }

        if (! Schema::hasColumn('pengajarans', 'dapodik_pembelajaran_id')) {
            Schema::table('pengajarans', function (Blueprint $table) {
                $table->uuid('dapodik_pembelajaran_id')->nullable()->unique()->after('id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengajarans', 'dapodik_pembelajaran_id')) {
            Schema::table('pengajarans', function (Blueprint $table) {
                $table->dropUnique(['dapodik_pembelajaran_id']);
                $table->dropColumn('dapodik_pembelajaran_id');
            });
        }

        if (Schema::hasColumn('mata_pelajarans', 'dapodik_id')) {
            Schema::table('mata_pelajarans', function (Blueprint $table) {
                $table->dropUnique(['dapodik_id']);
                $table->dropColumn('dapodik_id');
            });
        }

        if (Schema::hasColumn('classes', 'dapodik_id')) {
            Schema::table('classes', function (Blueprint $table) {
                $table->dropUnique(['dapodik_id']);
                $table->dropColumn('dapodik_id');
            });
        }

        if (Schema::hasColumn('students', 'dapodik_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropUnique(['dapodik_id']);
                $table->dropColumn('dapodik_id');
            });
        }

        if (Schema::hasColumn('teachers', 'dapodik_id')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->dropUnique(['dapodik_id']);
                $table->dropColumn('dapodik_id');
            });
        }
    }
};
