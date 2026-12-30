<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            if (! Schema::hasColumn('teachers', 'jenis_ptk')) {
                $table->string('jenis_ptk', 30)->default('guru')->after('nip')->index();
            }
            if (! Schema::hasColumn('teachers', 'jabatan_ptk')) {
                $table->string('jabatan_ptk', 120)->nullable()->after('jenis_ptk');
            }
            if (! Schema::hasColumn('teachers', 'status_kepegawaian')) {
                $table->string('status_kepegawaian', 80)->nullable()->after('jabatan_ptk');
            }
        });

        if (Schema::hasTable('ekstrakurikulers') && ! Schema::hasColumn('ekstrakurikulers', 'dapodik_id')) {
            Schema::table('ekstrakurikulers', function (Blueprint $table) {
                $table->uuid('dapodik_id')->nullable()->unique()->after('id');
            });
        }

        if (Schema::hasTable('kelompok_guru_wali') && ! Schema::hasColumn('kelompok_guru_wali', 'dapodik_id')) {
            Schema::table('kelompok_guru_wali', function (Blueprint $table) {
                $table->uuid('dapodik_id')->nullable()->unique()->after('id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kelompok_guru_wali') && Schema::hasColumn('kelompok_guru_wali', 'dapodik_id')) {
            Schema::table('kelompok_guru_wali', function (Blueprint $table) {
                $table->dropUnique(['dapodik_id']);
                $table->dropColumn('dapodik_id');
            });
        }

        if (Schema::hasTable('ekstrakurikulers') && Schema::hasColumn('ekstrakurikulers', 'dapodik_id')) {
            Schema::table('ekstrakurikulers', function (Blueprint $table) {
                $table->dropUnique(['dapodik_id']);
                $table->dropColumn('dapodik_id');
            });
        }

        Schema::table('teachers', function (Blueprint $table) {
            $cols = [];
            foreach (['status_kepegawaian', 'jabatan_ptk', 'jenis_ptk'] as $col) {
                if (Schema::hasColumn('teachers', $col)) {
                    $cols[] = $col;
                }
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
