<?php

namespace App\Services\DapodikBridge;

use App\Models\Guru;
use App\Models\KelompokGuruWali;
use App\Models\KelompokGuruWaliSiswa;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;

class DapodikGuruWaliSyncService
{
    /**
     * Sinkronisasi Rombel Wali / Guru Wali (jenis_rombel == 18 di Dapodik 2027.b)
     * ke kelompok_guru_wali dan kelompok_guru_wali_siswa (soft-archive jika siswa pindah kelompok).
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
        $previewChanges = [];
        $errors = [];

        $guruMap = Guru::whereNotNull('dapodik_id')->pluck('id', 'dapodik_id')->all();
        $siswaMap = Siswa::whereNotNull('dapodik_id')->pluck('id', 'dapodik_id')->all();

        foreach ($items as $idx => $raw) {
            $jenisRombel = (int) ($raw['jenis_rombel'] ?? 18);
            if ($jenisRombel !== 18) {
                $skipped++;
                continue;
            }

            $rombelId = DapodikNormalizer::cleanString($raw['rombongan_belajar_id'] ?? null);
            $namaKelompok = DapodikNormalizer::cleanString($raw['nama'] ?? null);
            $ptkId = DapodikNormalizer::cleanString($raw['ptk_id'] ?? null);
            $itemSemester = DapodikNormalizer::cleanString($raw['semester_id'] ?? $semesterId);
            $anggotaList = is_array($raw['anggota_rombel'] ?? null) ? $raw['anggota_rombel'] : [];

            if ($rombelId === null || $ptkId === null || ! isset($guruMap[$ptkId])) {
                $skipped++;
                $errors[] = "Rombel Wali #{$idx}: rombongan_belajar_id kosong atau ptk_id belum ada di tabel teachers.";
                continue;
            }

            $teacherId = $guruMap[$ptkId];

            try {
                $ta = DapodikNormalizer::resolveAcademicYear($itemSemester, null, $dryRun);
                $tahunMasuk = $ta?->start_year ?? (int) now()->format('Y');

                $kelompok = KelompokGuruWali::withTrashed()->where('dapodik_id', $rombelId)->first();
                if (! $kelompok) {
                    $kelompok = KelompokGuruWali::withTrashed()->where('teacher_id', $teacherId)->first();
                }

                if ($dryRun) {
                    $kelompok ? $updated++ : $created++;
                    $previewChanges[] = [
                        'action'        => $kelompok ? 'update' : 'create',
                        'nama_kelompok' => $namaKelompok ?? 'Kelompok Guru Wali',
                        'anggota_count' => count($anggotaList),
                    ];
                    continue;
                }

                DB::transaction(function () use (
                    $kelompok,
                    $rombelId,
                    $namaKelompok,
                    $teacherId,
                    $tahunMasuk,
                    $anggotaList,
                    $siswaMap,
                    &$created,
                    &$updated,
                    &$skipped,
                    &$anggotaSynced
                ): void {
                    if ($kelompok) {
                        if ($kelompok->trashed()) {
                            $kelompok->restore();
                        }
                        $updates = [];
                        if ($kelompok->dapodik_id !== $rombelId) {
                            $updates['dapodik_id'] = $rombelId;
                        }
                        if ($namaKelompok !== null && $kelompok->nama_kelompok !== $namaKelompok) {
                            $updates['nama_kelompok'] = $namaKelompok;
                        }
                        if (! $kelompok->status_aktif) {
                            $updates['status_aktif'] = true;
                        }
                        if (! empty($updates)) {
                            $kelompok->update($updates);
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        $guru = Guru::find($teacherId);
                        $kelompok = KelompokGuruWali::create([
                            'dapodik_id'    => $rombelId,
                            'teacher_id'    => $teacherId,
                            'nama_kelompok' => $namaKelompok ?? ('Kelompok ' . ($guru?->name ?? 'Guru Wali')),
                            'status_aktif'  => true,
                        ]);
                        $created++;
                    }

                    foreach ($anggotaList as $ag) {
                        $pdId = is_array($ag)
                            ? DapodikNormalizer::cleanString($ag['peserta_didik_id'] ?? null)
                            : DapodikNormalizer::cleanString($ag);

                        if ($pdId === null || ! isset($siswaMap[$pdId])) {
                            continue;
                        }

                        $studentId = $siswaMap[$pdId];

                        // Soft-archive keanggotaan aktif di kelompok lain agar riwayat jurnal tetap utuh
                        KelompokGuruWaliSiswa::where('student_id', $studentId)
                            ->where('kelompok_id', '!=', $kelompok->id)
                            ->where('status_aktif', true)
                            ->update(['status_aktif' => false]);

                        KelompokGuruWaliSiswa::updateOrCreate(
                            [
                                'kelompok_id' => $kelompok->id,
                                'student_id'  => $studentId,
                            ],
                            [
                                'tahun_masuk'  => $tahunMasuk,
                                'status_aktif' => true,
                            ]
                        );
                        $anggotaSynced++;
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = "Rombel Wali {$namaKelompok} ({$rombelId}): {$e->getMessage()}";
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
            'anggota_synced'  => $anggotaSynced,
            'preview_changes' => $dryRun ? array_slice($previewChanges, 0, 100) : [],
            'error_details'   => array_slice($errors, 0, 20),
        ];
    }
}
