<?php

namespace App\Services\DapodikBridge;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use Illuminate\Support\Facades\DB;

class DapodikRombelSyncService
{
    /**
     * Sinkronisasi Rombel Reguler (jenis_rombel == 1), Wali Kelas (class_academic_year),
     * Mata Pelajaran (mata_pelajarans), dan Penugasan Mengajar (pengajarans).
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
        $mapelCreated = 0;
        $pengajaranSynced = 0;
        $previewChanges = [];
        $errors = [];

        // Preload map kelas eksisting tanpa dapodik_id berdasarkan normalized key
        $existingClassesByNorm = Kelas::withTrashed()
            ->whereNull('dapodik_id')
            ->get()
            ->keyBy(fn (Kelas $k) => DapodikNormalizer::normalizeClassKey($k->name));

        // Preload map guru berdasarkan dapodik_id
        $guruMap = Guru::whereNotNull('dapodik_id')
            ->pluck('id', 'dapodik_id')
            ->all();

        foreach ($items as $idx => $raw) {
            // Pengaman wajib: hanya rombel reguler (jenis_rombel == 1)
            $jenisRombel = (int) ($raw['jenis_rombel'] ?? 0);
            if ($jenisRombel !== 1) {
                $skipped++;
                continue;
            }

            $rombelId = DapodikNormalizer::cleanString($raw['rombongan_belajar_id'] ?? null);
            $rawNama = DapodikNormalizer::cleanString($raw['nama'] ?? null);

            if ($rombelId === null || $rawNama === null) {
                $skipped++;
                $errors[] = "Rombel #{$idx}: rombongan_belajar_id atau nama kosong.";
                continue;
            }

            $tingkat = (int) ($raw['tingkat_pendidikan_id'] ?? 0);
            $itemSemester = DapodikNormalizer::cleanString($raw['semester_id'] ?? $semesterId);
            $waliPtkId = DapodikNormalizer::cleanString($raw['ptk_id'] ?? null);
            $pembelajaranList = is_array($raw['pembelajaran'] ?? null) ? $raw['pembelajaran'] : [];

            if ($dryRun) {
                $kelas = Kelas::withTrashed()->where('dapodik_id', $rombelId)->first();
                $normKey = DapodikNormalizer::normalizeClassKey($rawNama);
                if (! $kelas && $existingClassesByNorm->has($normKey)) {
                    $kelas = $existingClassesByNorm->get($normKey);
                }
                $kelas ? $updated++ : $created++;
                $previewChanges[] = [
                    'action'             => $kelas ? 'update' : 'create',
                    'name'               => $kelas?->name ?? DapodikNormalizer::cleanClassName($rawNama),
                    'pembelajaran_count' => count($pembelajaranList),
                ];
                continue;
            }

            try {
                DB::transaction(function () use (
                    $rombelId,
                    $rawNama,
                    $tingkat,
                    $itemSemester,
                    $waliPtkId,
                    $pembelajaranList,
                    &$existingClassesByNorm,
                    $guruMap,
                    &$created,
                    &$updated,
                    &$skipped,
                    &$mapelCreated,
                    &$pengajaranSynced
                ): void {
                    $ta = DapodikNormalizer::resolveAcademicYear($itemSemester);

                    // 1. Match / Upsert Kelas
                    $kelas = Kelas::withTrashed()->where('dapodik_id', $rombelId)->first();
                    $normKey = DapodikNormalizer::normalizeClassKey($rawNama);

                    if (! $kelas && $existingClassesByNorm->has($normKey)) {
                        $kelas = $existingClassesByNorm->get($normKey);
                        $existingClassesByNorm->forget($normKey);
                    }

                    if ($kelas && $kelas->trashed()) {
                        $skipped++;
                        return;
                    }

                    if ($kelas) {
                        $updates = [];
                        if ($kelas->dapodik_id !== $rombelId) {
                            $updates['dapodik_id'] = $rombelId;
                        }
                        if ($tingkat > 0 && (int) $kelas->grade_level !== $tingkat) {
                            $updates['grade_level'] = $tingkat;
                        }
                        if (! empty($updates)) {
                            $kelas->update($updates);
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        $cleanName = DapodikNormalizer::cleanClassName($rawNama);
                        $kelas = Kelas::create([
                            'dapodik_id'  => $rombelId,
                            'name'        => $cleanName,
                            'grade_level' => $tingkat > 0 ? $tingkat : 7,
                        ]);
                        $created++;
                    }

                    if (! $ta) {
                        return;
                    }

                    // 2. Upsert class_academic_year (Wali Kelas)
                    $waliTeacherId = ($waliPtkId !== null && isset($guruMap[$waliPtkId]))
                        ? $guruMap[$waliPtkId]
                        : null;

                    $kelasAjaran = KelasAjaran::firstOrCreate(
                        [
                            'class_id'         => $kelas->id,
                            'academic_year_id' => $ta->id,
                        ],
                        [
                            'teacher_id' => $waliTeacherId,
                        ]
                    );

                    // Hanya update wali kelas jika ter-resolve (jangan hapus wali manual dengan null)
                    if ($waliTeacherId !== null && $kelasAjaran->teacher_id !== $waliTeacherId) {
                        $kelasAjaran->update(['teacher_id' => $waliTeacherId]);
                    }

                    // 3. Upsert mata_pelajarans & pengajarans
                    foreach ($pembelajaranList as $pb) {
                        if (! is_array($pb)) {
                            continue;
                        }

                        $mapelDapodikId = DapodikNormalizer::cleanString($pb['mata_pelajaran_id'] ?? null);
                        $namaMapel = DapodikNormalizer::cleanString($pb['nama_mata_pelajaran'] ?? $pb['mata_pelajaran_id_str'] ?? null);
                        $pbPtkId = DapodikNormalizer::cleanString($pb['ptk_id'] ?? null);
                        $pembelajaranId = DapodikNormalizer::cleanString($pb['pembelajaran_id'] ?? null);

                        if ($namaMapel === null) {
                            continue;
                        }

                        $mapel = $this->resolveOrCreateMapel($mapelDapodikId, $namaMapel, $mapelCreated);

                        $teacherId = ($pbPtkId !== null && isset($guruMap[$pbPtkId]))
                            ? $guruMap[$pbPtkId]
                            : null;

                        if ($teacherId === null) {
                            continue;
                        }

                        $pengajaran = null;
                        if ($pembelajaranId !== null) {
                            $pengajaran = Pengajaran::where('dapodik_pembelajaran_id', $pembelajaranId)->first();
                        }
                        if (! $pengajaran) {
                            $pengajaran = Pengajaran::where('class_academic_year_id', $kelasAjaran->id)
                                ->where('mata_pelajaran_id', $mapel->id)
                                ->where('teacher_id', $teacherId)
                                ->first();
                        }

                        if ($pengajaran) {
                            $pbUpdates = [];
                            if ($pembelajaranId !== null && $pengajaran->dapodik_pembelajaran_id !== $pembelajaranId) {
                                $pbUpdates['dapodik_pembelajaran_id'] = $pembelajaranId;
                            }
                            if ($pengajaran->teacher_id !== $teacherId) {
                                $pbUpdates['teacher_id'] = $teacherId;
                            }
                            if ($pengajaran->class_academic_year_id !== $kelasAjaran->id) {
                                $pbUpdates['class_academic_year_id'] = $kelasAjaran->id;
                            }
                            if ($pengajaran->mata_pelajaran_id !== $mapel->id) {
                                $pbUpdates['mata_pelajaran_id'] = $mapel->id;
                            }
                            if (! empty($pbUpdates)) {
                                $pengajaran->update($pbUpdates);
                            }
                        } else {
                            Pengajaran::create([
                                'dapodik_pembelajaran_id' => $pembelajaranId,
                                'class_academic_year_id'  => $kelasAjaran->id,
                                'teacher_id'              => $teacherId,
                                'mata_pelajaran_id'       => $mapel->id,
                            ]);
                        }

                        $guru = Guru::find($teacherId);
                        $guru?->mataPelajarans()->syncWithoutDetaching([$mapel->id]);

                        $pengajaranSynced++;
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = "Rombel {$rawNama} ({$rombelId}): {$e->getMessage()}";
            }
        }

        return [
            'dry_run'           => $dryRun,
            'total_received'    => count($items),
            'created'           => $created,
            'updated'           => $updated,
            'skipped'           => $skipped,
            'conflicts'         => 0,
            'errors'            => count($errors),
            'mapel_created'     => $mapelCreated,
            'pengajaran_synced' => $pengajaranSynced,
            'preview_changes'   => $dryRun ? array_slice($previewChanges, 0, 100) : [],
            'error_details'     => array_slice($errors, 0, 20),
        ];
    }

    private function resolveOrCreateMapel(?string $dapodikId, string $namaMapel, int &$mapelCreated): MataPelajaran
    {
        if ($dapodikId !== null) {
            $byDapodik = MataPelajaran::where('dapodik_id', $dapodikId)->first();
            if ($byDapodik) {
                return $byDapodik;
            }
        }

        $byName = MataPelajaran::whereRaw('LOWER(TRIM(nama_mapel)) = ?', [mb_strtolower($namaMapel)])->first();
        if ($byName) {
            if ($dapodikId !== null && empty($byName->dapodik_id)) {
                $byName->update(['dapodik_id' => $dapodikId]);
            }
            return $byName;
        }

        $mapelCreated++;

        return MataPelajaran::create([
            'dapodik_id'      => $dapodikId,
            'nama_mapel'      => $namaMapel,
            'kode_mapel'      => DapodikNormalizer::generateMapelCode($namaMapel, $dapodikId),
            'singkatan_rapor' => MataPelajaran::defaultSingkatanRapor($namaMapel, $dapodikId),
            'urutan_rapor'    => MataPelajaran::defaultUrutanRapor($namaMapel, $dapodikId),
            'kategori'        => 'Umum',
        ]);
    }
}
