<?php

namespace App\Services\DapodikBridge;

use App\Models\EraporNilai;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class DapodikNilaiRaporSyncService
{
    /**
     * Sinkronisasi nilai akhir rapor + deskripsi dari e-Rapor lokal ke erapor_nilais.
     * - Auto-create mapel minoritas (mis. 100012050 Kristen, 109011010 Kepercayaan YME) via dapodik_id + nama_mata_pelajaran.
     * - Match siswa via dapodik_id -> fallback nisn (termasuk mutasi/lulus agar riwayat tetap tersimpan).
     * - Multi-semester aman: semester lama (20251/20252) tidak memundurkan Tahun Ajaran aktif.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $mapelDict
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function sync(
        array $items,
        ?string $semesterId = null,
        array $mapelDict = [],
        array $options = []
    ): array {
        $dryRun = (bool) ($options['dry_run'] ?? false);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $mapelCreated = 0;
        $errors = [];

        // Preload mapel dictionary from payload
        $payloadMapelNames = [];
        foreach ($mapelDict as $m) {
            if (! is_array($m)) {
                continue;
            }
            $mId = DapodikNormalizer::cleanString($m['mata_pelajaran_id'] ?? null);
            $mName = DapodikNormalizer::cleanString($m['nama_mata_pelajaran'] ?? null);
            if ($mId !== null && $mName !== null) {
                $payloadMapelNames[$mId] = $mName;
            }
        }

        // Preload master lookups for fast batch processing (500+ rows/chunk)
        $allMapels = MataPelajaran::all(['id', 'dapodik_id', 'nama_mapel']);
        $mapelByDapodik = $allMapels->whereNotNull('dapodik_id')->pluck('id', 'dapodik_id')->all();
        $mapelByName = $allMapels->mapWithKeys(
            fn (MataPelajaran $m) => [mb_strtolower(trim($m->nama_mapel)) => $m->id]
        )->all();

        $allStudents = Siswa::withTrashed()->get(['id', 'dapodik_id', 'nisn']);
        $studentByDapodik = $allStudents->whereNotNull('dapodik_id')->pluck('id', 'dapodik_id')->all();
        $studentByNisn = $allStudents->whereNotNull('nisn')->pluck('id', 'nisn')->all();

        $allClasses = Kelas::withTrashed()->get(['id', 'dapodik_id', 'name']);
        $classByDapodik = $allClasses->whereNotNull('dapodik_id')->pluck('id', 'dapodik_id')->all();
        $classByNorm = $allClasses->mapWithKeys(
            fn (Kelas $k) => [DapodikNormalizer::normalizeClassKey($k->name) => $k->id]
        )->all();

        $taCache = [];
        $now = now();

        foreach ($items as $idx => $raw) {
            $itemSmt = DapodikNormalizer::cleanString($raw['semester_id'] ?? $semesterId);
            if ($itemSmt === null || ! preg_match('/^(\d{4})(\d)$/', $itemSmt, $smtMatch)) {
                $skipped++;
                $errors[] = "Baris #{$idx}: semester_id tidak valid.";
                continue;
            }

            $startYear = (int) $smtMatch[1];
            $semesterLabel = $smtMatch[2] === '2' ? 'genap' : 'ganjil';

            $pdId = DapodikNormalizer::cleanString($raw['peserta_didik_id'] ?? null);
            $nisn = DapodikNormalizer::cleanDigits($raw['nisn'] ?? null);

            $studentId = null;
            if ($pdId !== null && isset($studentByDapodik[$pdId])) {
                $studentId = $studentByDapodik[$pdId];
            } elseif ($nisn !== null && isset($studentByNisn[$nisn])) {
                $studentId = $studentByNisn[$nisn];
            }

            if ($studentId === null) {
                $skipped++;
                continue;
            }

            $mapelDapodikId = DapodikNormalizer::cleanString($raw['mata_pelajaran_id'] ?? null);
            $namaMapel = DapodikNormalizer::cleanString(
                $raw['nama_mata_pelajaran'] ?? ($mapelDapodikId !== null ? ($payloadMapelNames[$mapelDapodikId] ?? null) : null)
            );

            $mapelId = $this->resolveOrCreateMapel(
                $mapelDapodikId,
                $namaMapel,
                $dryRun,
                $mapelByDapodik,
                $mapelByName,
                $mapelCreated
            );

            if ($mapelId === null) {
                $skipped++;
                $errors[] = "Baris #{$idx}: mata_pelajaran_id / nama_mata_pelajaran tidak valid.";
                continue;
            }

            $rawNilai = $raw['nilai_akhir'] ?? $raw['nilai_peng'] ?? null;
            $nilaiAkhir = ($rawNilai !== null && $rawNilai !== '' && is_numeric($rawNilai))
                ? round((float) $rawNilai, 2)
                : null;

            if ($nilaiAkhir === null) {
                $skipped++;
                continue;
            }

            $predikat = DapodikNormalizer::cleanString($raw['predikat'] ?? $raw['predikat_peng'] ?? null);
            $descTertinggi = self::sanitizeDeskripsi($raw['deskripsi_tertinggi'] ?? $raw['deskripsi_peng_o'] ?? null);
            $descBimbingan = self::sanitizeDeskripsi($raw['deskripsi_bimbingan'] ?? $raw['deskripsi_peng_m'] ?? null);

            // Fallback defensif: jika deskripsi_tertinggi kosong (mis. karena berisi UUID TP)
            // sedangkan deskripsi_bimbingan berisi kalimat capaian ("Mencapai Kompetensi..."), pindahkan ke deskripsi_tertinggi.
            if ($descTertinggi === null && $descBimbingan !== null && stripos($descBimbingan, 'mencapai kompetensi') === 0) {
                $descTertinggi = $descBimbingan;
                $descBimbingan = null;
            }

            $rombelId = DapodikNormalizer::cleanString($raw['rombongan_belajar_id'] ?? null);
            $namaRombel = DapodikNormalizer::cleanString($raw['nama_rombel'] ?? null);
            $classId = null;
            if ($rombelId !== null && isset($classByDapodik[$rombelId])) {
                $classId = $classByDapodik[$rombelId];
            } elseif ($namaRombel !== null) {
                $norm = DapodikNormalizer::normalizeClassKey($namaRombel);
                $classId = $classByNorm[$norm] ?? null;
            }

            // Resolve academic year without downgrading active year
            if (! array_key_exists($startYear, $taCache)) {
                $ta = TahunAjaran::where('start_year', $startYear)->where('end_year', $startYear + 1)->first();
                if (! $ta && ! $dryRun) {
                    $hasActive = TahunAjaran::where('status', 'aktif')->exists();
                    $ta = TahunAjaran::create([
                        'start_year' => $startYear,
                        'end_year'   => $startYear + 1,
                        'status'     => $hasActive ? 'arsip' : 'aktif',
                    ]);
                }
                $taCache[$startYear] = $ta?->id;
            }
            $academicYearId = $taCache[$startYear];

            try {
                $existing = EraporNilai::where('student_id', $studentId)
                    ->where('mata_pelajaran_id', $mapelId)
                    ->where('semester_id', $itemSmt)
                    ->first();

                if ($dryRun) {
                    if (! $existing) {
                        $created++;
                    } elseif ($this->hasChanged($existing, $nilaiAkhir, $predikat, $descTertinggi, $descBimbingan, $classId)) {
                        $updated++;
                    } else {
                        $skipped++;
                    }
                    continue;
                }

                if ($existing) {
                    if ($this->hasChanged($existing, $nilaiAkhir, $predikat, $descTertinggi, $descBimbingan, $classId)) {
                        $existing->update([
                            'academic_year_id'    => $academicYearId ?? $existing->academic_year_id,
                            'class_id'            => $classId ?? $existing->class_id,
                            'nama_rombel'         => $namaRombel ? DapodikNormalizer::cleanClassName($namaRombel) : $existing->nama_rombel,
                            'nilai_akhir'         => $nilaiAkhir,
                            'predikat'            => $predikat,
                            'deskripsi_tertinggi' => $descTertinggi,
                            'deskripsi_bimbingan' => $descBimbingan,
                            'synced_at'           => $now,
                        ]);
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } else {
                    EraporNilai::create([
                        'student_id'          => $studentId,
                        'mata_pelajaran_id'   => $mapelId,
                        'academic_year_id'    => $academicYearId,
                        'class_id'            => $classId,
                        'semester_id'         => $itemSmt,
                        'semester'            => $semesterLabel,
                        'nama_rombel'         => $namaRombel ? DapodikNormalizer::cleanClassName($namaRombel) : null,
                        'nilai_akhir'         => $nilaiAkhir,
                        'predikat'            => $predikat,
                        'deskripsi_tertinggi' => $descTertinggi,
                        'deskripsi_bimbingan' => $descBimbingan,
                        'synced_at'           => $now,
                    ]);
                    $created++;
                }
            } catch (\Throwable $e) {
                $errors[] = "Baris #{$idx}: {$e->getMessage()}";
            }
        }

        return [
            'dry_run'        => $dryRun,
            'semester_id'    => $semesterId,
            'total_received' => count($items),
            'created'        => $created,
            'updated'        => $updated,
            'skipped'        => $skipped,
            'mapel_created'  => $mapelCreated,
            'conflicts'      => 0,
            'errors'         => count($errors),
            'error_details'  => array_slice($errors, 0, 20),
        ];
    }

    /**
     * @param  array<string, int>  $mapelByDapodik
     * @param  array<string, int>  $mapelByName
     */
    private function resolveOrCreateMapel(
        ?string $dapodikId,
        ?string $namaMapel,
        bool $dryRun,
        array &$mapelByDapodik,
        array &$mapelByName,
        int &$mapelCreated
    ): ?int {
        if ($dapodikId !== null && isset($mapelByDapodik[$dapodikId])) {
            return $mapelByDapodik[$dapodikId];
        }

        if ($namaMapel !== null) {
            $normName = mb_strtolower(trim($namaMapel));
            if (isset($mapelByName[$normName])) {
                $id = $mapelByName[$normName];
                if (! $dryRun && $dapodikId !== null) {
                    MataPelajaran::where('id', $id)->whereNull('dapodik_id')->update(['dapodik_id' => $dapodikId]);
                    $mapelByDapodik[$dapodikId] = $id;
                }

                return $id;
            }
        }

        if ($namaMapel === null) {
            return null;
        }

        $mapelCreated++;

        if ($dryRun) {
            // Virtual ID negatif agar dry-run tetap menghitung tanpa insert DB
            $virtualId = -$mapelCreated;
            if ($dapodikId !== null) {
                $mapelByDapodik[$dapodikId] = $virtualId;
            }
            $mapelByName[mb_strtolower(trim($namaMapel))] = $virtualId;

            return $virtualId;
        }

        $created = MataPelajaran::create([
            'dapodik_id'      => $dapodikId,
            'nama_mapel'      => $namaMapel,
            'kode_mapel'      => DapodikNormalizer::generateMapelCode($namaMapel, $dapodikId),
            'singkatan_rapor' => MataPelajaran::defaultSingkatanRapor($namaMapel, $dapodikId),
            'urutan_rapor'    => MataPelajaran::defaultUrutanRapor($namaMapel, $dapodikId),
            'kategori'        => 'Umum',
        ]);

        if ($dapodikId !== null) {
            $mapelByDapodik[$dapodikId] = $created->id;
        }
        $mapelByName[mb_strtolower(trim($namaMapel))] = $created->id;

        return $created->id;
    }

    /**
     * Bersihkan deskripsi capaian & tolak string yang hanya berisi daftar UUID TP (mis. "uuid1|uuid2|").
     */
    public static function sanitizeDeskripsi(mixed $value): ?string
    {
        $text = DapodikNormalizer::cleanString($value);
        if ($text === null) {
            return null;
        }

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}(\|[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})*\|?$/i', $text)) {
            return null;
        }

        return $text;
    }

    private function hasChanged(
        EraporNilai $existing,
        float $nilaiAkhir,
        ?string $predikat,
        ?string $descTertinggi,
        ?string $descBimbingan,
        ?string $classId
    ): bool {
        return abs((float) $existing->nilai_akhir - $nilaiAkhir) > 0.001
            || (string) $existing->predikat !== (string) $predikat
            || (string) $existing->deskripsi_tertinggi !== (string) $descTertinggi
            || (string) $existing->deskripsi_bimbingan !== (string) $descBimbingan
            || ($classId !== null && $existing->class_id !== $classId);
    }
}
