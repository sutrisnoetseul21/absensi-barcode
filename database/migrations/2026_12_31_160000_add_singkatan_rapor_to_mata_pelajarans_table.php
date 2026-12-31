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
            $table->string('singkatan_rapor', 20)->nullable()->after('kode_mapel');
        });

        // Isi default singkatan rapor untuk mata pelajaran yang sudah ada (tanpa mengubah kode_mapel)
        DB::table('mata_pelajarans')
            ->select(['id', 'dapodik_id', 'nama_mapel', 'singkatan_rapor'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    if ($row->singkatan_rapor !== null && trim((string) $row->singkatan_rapor) !== '') {
                        continue;
                    }

                    $default = MataPelajaran::defaultSingkatanRapor($row->nama_mapel, $row->dapodik_id);
                    if ($default !== null) {
                        DB::table('mata_pelajarans')
                            ->where('id', $row->id)
                            ->update(['singkatan_rapor' => $default]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('mata_pelajarans', function (Blueprint $table) {
            $table->dropColumn('singkatan_rapor');
        });
    }
};
