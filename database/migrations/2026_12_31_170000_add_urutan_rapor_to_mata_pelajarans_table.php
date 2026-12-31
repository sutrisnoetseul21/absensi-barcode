<?php

use App\Models\MataPelajaran;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mata_pelajarans', function (Blueprint $table) {
            $table->unsignedSmallInteger('urutan_rapor')->nullable()->after('singkatan_rapor');
        });

        // Isi urutan default rapor (Agama -> PKN -> INDO -> MTK -> IPA -> IPS -> INGG -> ...)
        DB::table('mata_pelajarans')
            ->select(['id', 'dapodik_id', 'nama_mapel', 'urutan_rapor'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    if ($row->urutan_rapor !== null) {
                        continue;
                    }

                    $default = MataPelajaran::defaultUrutanRapor($row->nama_mapel, $row->dapodik_id);
                    if ($default !== null) {
                        DB::table('mata_pelajarans')
                            ->where('id', $row->id)
                            ->update(['urutan_rapor' => $default]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('mata_pelajarans', function (Blueprint $table) {
            $table->dropColumn('urutan_rapor');
        });
    }
};
