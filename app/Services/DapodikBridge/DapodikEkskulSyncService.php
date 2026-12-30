<?php

namespace App\Services\DapodikBridge;

use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerSiswa;
use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;

class DapodikEkskulSyncService
{
    /**
     * Sinkronisasi Rombel Ekstrakurikuler (jenis_rombel == 51) ke
     * ekstrakurikulers, ekstrakurikuler_pembinas, dan ekstrakurikuler_siswas.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function sync(array $items, ?string $semesterId = null, array $options = []): array
    {
        $dryRun = (bool) ($options['dry_run'] ?? false);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $anggotaSynced = 0;
        $pembinaSynced = 0;
        $previewChanges = [];
        $errors = [];

        $guruMap = Guru::whereNotNull('dapodik_id')->pluck('id', 'dapodik_id')->all();
        $siswaMap = Siswa::whereNotNull('dapodik_id')->pluck('id', 'dapodik_id')->all();

        foreach ($items as $idx => $raw) {
            $jenisRombel = (int) ($raw['jenis_rombel'] ?? 51);
            if ($jenisRombel !== 51) {
                $skipped++;
                continue;
            }

            $rombelId = DapodikNormalizer::cleanString($raw['rombongan_belajar_id'] ?? null);
            $namaEkskul = DapodikNormalizer::cleanString(
                $raw['nm_ekskul'] ?? $raw['id_ekskul_str'] ?? $raw['nama'] ?? null
            );

            if ($rombelId === null || $namaEkskul === null) {
                $skipped++;
                $errors[] = "Ekskul #{$idx}: rombongan_belajar_id atau nama ekskul kosong.";
                continue;
            }

            $itemSemester = DapodikNormalizer::cleanString($raw['semester_id'] ?? $semesterId);
            $pembinaPtkId = DapodikNormalizer::cleanString($raw['ptk_id'] ?? null);
            $anggotaList = is_array($raw['anggota_rombel'] ?? null) ? $raw['anggota_rombel'] : [];

            try {
                $ta = DapodikNormalizer::resolveAcademicYear($itemSemester, null, $dryRun);
                if (! $ta) {
                    $skipped++;
                    $errors[] = "Ekskul {$namaEkskul}: Tahun Ajaran aktif tidak ditemukan.";
                    continue;
                }

                $ekskul = Ekstrakurikuler::withTrashed()->where('dapodik_id', $rombelId)->first();
                if (! $ekskul) {
                    $ekskul = Ekstrakurikuler::withTrashed()
                        ->where('academic_year_id', $ta->id)
                        ->whereRaw('LOWER(TRIM(nama_ekskul)) = ?', [mb_strtolower($namaEkskul)])
                        ->first();
                }

                if ($ekskul && $ekskul->trashed()) {
                    $skipped++;
                    continue;
                }

                if ($dryRun) {
                    $ekskul ? $updated++ : $created++;
                    $previewChanges[] = [
                        'action'        => $ekskul ? 'update' : 'create',
                        'nama_ekskul'   => $namaEkskul,
                        'anggota_count' => count($anggotaList),
                    ];
                    continue;
                }

                DB::transaction(function () use (
                    $ekskul,
                    $rombelId,
                    $namaEkskul,
                    $ta,
                    $pembinaPtkId,
                    $anggotaList,
                    $guruMap,
                    $siswaMap,
                    &$created,
                    &$updated,
                    &$skipped,
                    &$pembinaSynced,
                    &$anggotaSynced
                ): void {
                    if ($ekskul) {
                        $updates = [];
                        if ($ekskul->dapodik_id !== $rombelId) {
                            $updates['dapodik_id'] = $rombelId;
                        }
                        if ($ekskul->nama_ekskul !== $namaEkskul) {
                            $updates['nama_ekskul'] = $namaEkskul;
                        }
                        if (! $ekskul->status_aktif) {
                            $updates['status_aktif'] = true;
                        }
                        if (! empty($updates)) {
                            $ekskul->update($updates);
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        $ekskul = Ekstrakurikuler::create([
                            'dapodik_id'       => $rombelId,
                            'academic_year_id' => $ta->id,
                            'nama_ekskul'      => $namaEkskul,
                            'status_aktif'     => true,
                        ]);
                        $created++;
                    }

                    if ($pembinaPtkId !== null && isset($guruMap[$pembinaPtkId])) {
                        $ekskul->pembinas()->syncWithoutDetaching([$guruMap[$pembinaPtkId]]);
                        $pembinaSynced++;
                    }

                    foreach ($anggotaList as $ag) {
                        $pdId = is_array($ag)
                            ? DapodikNormalizer::cleanString($ag['peserta_didik_id'] ?? null)
                            : DapodikNormalizer::cleanString($ag);

                        if ($pdId === null || ! isset($siswaMap[$pdId])) {
                            continue;
                        }

                        EkstrakurikulerSiswa::updateOrCreate(
                            [
                                'ekstrakurikuler_id' => $ekskul->id,
                                'student_id'         => $siswaMap[$pdId],
                            ],
                            [
                                'status_aktif'   => true,
                                'tanggal_gabung' => now()->toDateString(),
                            ]
                        );
                        $anggotaSynced++;
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = "Ekskul {$namaEkskul} ({$rombelId}): {$e->getMessage()}";
            }
        }

        return [
            'dry_run'         => $dryRun,
            'total_received'  => count($items),
            'created'         => $created,
            'updated'         => $updated,
            'skipped'         => $skipped,
            'conflicts'       => 0,
            'errors'          => count($errors),
            'pembina_synced'  => $pembinaSynced,
            'anggota_synced'  => $anggotaSynced,
            'preview_changes' => $dryRun ? array_slice($previewChanges, 0, 100) : [],
            'error_details'   => array_slice($errors, 0, 20),
        ];
    }
}
