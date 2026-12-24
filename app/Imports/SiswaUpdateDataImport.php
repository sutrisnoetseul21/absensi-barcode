<?php

namespace App\Imports;

use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class SiswaUpdateDataImport implements ToCollection
{
    private array $results = [];

    public function __construct(
        public bool $allowIdentityUpdate = true,
        public bool $syncBarcodeWithNisn = false
    ) {
    }

    /**
     * Deteksi apakah header file Excel memuat kolom "Kelas" di kolom E (index 4).
     */
    public static function hasKelasColumn(array $headers): bool
    {
        $headerAtFour = strtolower(trim((string) ($headers[4] ?? '')));

        return str_contains($headerAtFour, 'kelas') && ! str_contains($headerAtFour, 'masuk');
    }

    /**
     * Parse nilai tanggal dari string (DD-MM-YYYY, DD/MM/YYYY, YYYY-MM-DD) maupun angka serial Excel.
     */
    public static function parseDateValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_numeric($value)) {
            $num = (float) $value;
            if ($num >= 1 && $num <= 100000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($num))->format('Y-m-d');
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }

        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d'] as $fmt) {
            try {
                $parsed = Carbon::createFromFormat($fmt, $str);
                if ($parsed && $parsed->format($fmt) === $str) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // lanjut format berikutnya
            }
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Analisis perubahan satu baris terhadap model Siswa tanpa menyimpan ke DB.
     * Dipakai bersama oleh Preview Modal dan proses Import agar hasilnya selalu sinkron.
     *
     * @param  array<string, string>  $nisnOwnerMap  peta [nisn => student_id] (termasuk soft-deleted)
     * @return array{changes: list<string>, warnings: list<string>, updates: array<string, mixed>, parsed: array<string, mixed>}
     */
    public static function computeRowDiff(
        array $row,
        bool $hasKelasColumn,
        ?Siswa $siswa,
        array $nisnOwnerMap,
        bool $allowIdentityUpdate = true
    ): array {
        $offset = $hasKelasColumn ? 1 : 0;

        $trimPhone = static fn (mixed $v): string => trim((string) ($v ?? ''), " '\"\t\n\r\0\x0B");

        $parsed = [
            'id'              => trim((string) ($row[0] ?? '')),
            'nisn'            => $trimPhone($row[1] ?? ''),
            'nis'             => $trimPhone($row[2] ?? ''),
            'name'            => trim((string) ($row[3] ?? '')),
            'kelas'           => $hasKelasColumn ? trim((string) ($row[4] ?? '')) : '',
            'birth_place'     => trim((string) ($row[4 + $offset] ?? '')),
            'birth_date'      => self::parseDateValue($row[5 + $offset] ?? null),
            'gender'          => strtoupper(trim((string) ($row[6 + $offset] ?? ''))),
            'religion'        => trim((string) ($row[7 + $offset] ?? '')),
            'address'         => trim((string) ($row[8 + $offset] ?? '')),
            'no_hp'           => $trimPhone($row[9 + $offset] ?? ''),
            'previous_school' => trim((string) ($row[10 + $offset] ?? '')),
            'admission_date'  => self::parseDateValue($row[11 + $offset] ?? null),
            'admission_class' => trim((string) ($row[12 + $offset] ?? '')),
            'family_status'   => trim((string) ($row[13 + $offset] ?? '')),
            'child_order'     => is_numeric(trim((string) ($row[14 + $offset] ?? ''))) ? (int) trim((string) ($row[14 + $offset] ?? '')) : null,
            'nama_ayah'       => trim((string) ($row[15 + $offset] ?? '')),
            'pekerjaan_ayah'  => trim((string) ($row[16 + $offset] ?? '')),
            'nama_ibu'        => trim((string) ($row[17 + $offset] ?? '')),
            'pekerjaan_ibu'   => trim((string) ($row[18 + $offset] ?? '')),
            'nama_wali'       => trim((string) ($row[19 + $offset] ?? '')),
            'pekerjaan_wali'  => trim((string) ($row[20 + $offset] ?? '')),
            'no_hp_orang_tua' => $trimPhone($row[21 + $offset] ?? ''),
        ];

        $changes = [];
        $warnings = [];
        $updates = [];

        if (!$siswa) {
            return compact('changes', 'warnings', 'updates', 'parsed');
        }

        // Identitas utama (NISN, NIS, Nama Siswa)
        if ($allowIdentityUpdate) {
            if ($parsed['nisn'] !== '' && (string) $siswa->nisn !== $parsed['nisn']) {
                $ownerId = $nisnOwnerMap[$parsed['nisn']] ?? null;
                if ($ownerId !== null && $ownerId !== $siswa->id) {
                    $warnings[] = "NISN {$parsed['nisn']} sudah digunakan siswa lain";
                } else {
                    $updates['nisn'] = $parsed['nisn'];
                    $changes[] = 'NISN';
                }
            }

            if ($parsed['nis'] !== '' && (string) $siswa->nis !== $parsed['nis']) {
                $updates['nis'] = $parsed['nis'];
                $changes[] = 'NIS';
            }

            if ($parsed['name'] !== '' && $siswa->name !== $parsed['name']) {
                $updates['name'] = $parsed['name'];
                $changes[] = 'Nama Siswa';
            }
        }

        $simpleFields = [
            'birth_place'     => 'Tempat Lahir',
            'religion'        => 'Agama',
            'address'         => 'Alamat',
            'previous_school' => 'Asal Sekolah',
            'admission_class' => 'Kelas Masuk',
            'family_status'   => 'Status Keluarga',
            'nama_ayah'       => 'Nama Ayah',
            'pekerjaan_ayah'  => 'Pekerjaan Ayah',
            'nama_ibu'        => 'Nama Ibu',
            'pekerjaan_ibu'   => 'Pekerjaan Ibu',
            'nama_wali'       => 'Nama Wali',
            'pekerjaan_wali'  => 'Pekerjaan Wali',
        ];

        foreach ($simpleFields as $field => $label) {
            if ($parsed[$field] !== '' && $siswa->{$field} !== $parsed[$field]) {
                $updates[$field] = $parsed[$field];
                $changes[] = $label;
            }
        }

        // Normalisasi perbandingan nomor HP (model mutator menyimpan 62...)
        foreach (['no_hp' => 'No HP Siswa', 'no_hp_orang_tua' => 'No HP Ortu'] as $phoneField => $label) {
            if ($parsed[$phoneField] !== '') {
                $normalizedIncoming = self::normalizePhone($parsed[$phoneField]);
                $normalizedCurrent  = $siswa->{$phoneField} ? self::normalizePhone((string) $siswa->{$phoneField}) : '';
                if ($normalizedIncoming !== '' && $normalizedIncoming !== $normalizedCurrent) {
                    $updates[$phoneField] = $parsed[$phoneField];
                    $changes[] = $label;
                }
            }
        }

        $currentBirthDate = $siswa->birth_date ? $siswa->birth_date->format('Y-m-d') : null;
        if ($parsed['birth_date'] !== null && $currentBirthDate !== $parsed['birth_date']) {
            $updates['birth_date'] = $parsed['birth_date'];
            $changes[] = 'Tanggal Lahir';
        }

        if ($parsed['gender'] !== '' && in_array($parsed['gender'], ['L', 'P'], true) && $siswa->gender !== $parsed['gender']) {
            $updates['gender'] = $parsed['gender'];
            $changes[] = 'Jenis Kelamin';
        }

        $currentAdmissionDate = $siswa->admission_date ? $siswa->admission_date->format('Y-m-d') : null;
        if ($parsed['admission_date'] !== null && $currentAdmissionDate !== $parsed['admission_date']) {
            $updates['admission_date'] = $parsed['admission_date'];
            $changes[] = 'Tanggal Masuk';
        }

        if ($parsed['child_order'] !== null && $siswa->child_order !== $parsed['child_order']) {
            $updates['child_order'] = $parsed['child_order'];
            $changes[] = 'Anak Ke-';
        }

        return compact('changes', 'warnings', 'updates', 'parsed');
    }

    private static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D/', '', $raw) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (!str_starts_with($digits, '62')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public function collection(Collection $rows): void
    {
        set_time_limit(300);

        $hasKelasColumn = false;
        $dataRows = [];

        foreach ($rows as $index => $row) {
            $rowArr = $row instanceof Collection ? $row->toArray() : (array) $row;
            if ($index === 0) {
                $hasKelasColumn = self::hasKelasColumn($rowArr);
                continue;
            }
            $id = trim((string) ($rowArr[0] ?? ''));
            if ($id === '') {
                continue;
            }
            $dataRows[] = $rowArr;
        }

        $ids = array_values(array_unique(array_map(static fn (array $r): string => trim((string) $r[0]), $dataRows)));
        $siswaMap = !empty($ids) ? Siswa::with('presensiProfile')->whereIn('id', $ids)->get()->keyBy('id') : collect();

        $nisnOwnerMap = Siswa::withTrashed()
            ->whereNotNull('nisn')
            ->where('nisn', '!=', '')
            ->pluck('id', 'nisn')
            ->all();

        foreach ($dataRows as $rowArr) {
            $id = trim((string) $rowArr[0]);
            $siswa = $siswaMap->get($id);

            $diff = self::computeRowDiff(
                $rowArr,
                $hasKelasColumn,
                $siswa,
                $nisnOwnerMap,
                $this->allowIdentityUpdate
            );
            $parsed   = $diff['parsed'];
            $changes  = $diff['changes'];
            $warnings = $diff['warnings'];
            $updates  = $diff['updates'];

            if (!$siswa) {
                $this->results[] = [
                    'nisn'         => $parsed['nisn'],
                    'nis'          => $parsed['nis'],
                    'name'         => $parsed['name'],
                    'no_hp'        => $parsed['no_hp'],
                    'kelas'        => $parsed['kelas'],
                    'status'       => 'skip',
                    'status_label' => '❌ Tidak Ditemukan',
                    'keterangan'   => 'Data siswa dengan ID tersebut tidak ditemukan di database.',
                ];
                continue;
            }

            if (!empty($updates)) {
                $oldNisn = $siswa->nisn;
                $siswa->fill($updates);
                $siswa->save();

                // Perbarui peta kepemilikan NISN & opsional sinkronkan barcode presensi jika masih sama dengan NISN lama
                if (isset($updates['nisn'])) {
                    if ($oldNisn) {
                        unset($nisnOwnerMap[$oldNisn]);
                    }
                    $nisnOwnerMap[$updates['nisn']] = $siswa->id;

                    if ($this->syncBarcodeWithNisn) {
                        $profile = $siswa->presensiProfile;
                        if ($profile && (string) $profile->barcode_code === (string) $oldNisn) {
                            $barcodeTaken = \App\Models\StudentPresensiProfile::where('barcode_code', $updates['nisn'])
                                ->where('student_id', '!=', $siswa->id)
                                ->exists();
                            if (!$barcodeTaken) {
                                $profile->update(['barcode_code' => $updates['nisn']]);
                                $changes[] = 'Barcode Presensi';
                            } else {
                                $warnings[] = "Barcode {$updates['nisn']} sudah dipakai siswa lain";
                            }
                        }
                    }
                }

                $note = 'Berhasil memperbarui: ' . implode(', ', $changes);
                if (!empty($warnings)) {
                    $note .= ' (Catatan: ' . implode('; ', $warnings) . ')';
                }

                $this->results[] = [
                    'nisn'         => $siswa->nisn,
                    'nis'          => $siswa->nis,
                    'name'         => $siswa->name,
                    'no_hp'        => $siswa->no_hp,
                    'kelas'        => $parsed['kelas'],
                    'status'       => !empty($warnings) ? 'warning' : 'berhasil',
                    'status_label' => !empty($warnings) ? '⚠️ Diperbarui (Sebagian)' : '✅ Diperbarui',
                    'keterangan'   => $note,
                ];
            } else {
                $this->results[] = [
                    'nisn'         => $siswa->nisn,
                    'nis'          => $siswa->nis,
                    'name'         => $siswa->name,
                    'no_hp'        => $siswa->no_hp,
                    'kelas'        => $parsed['kelas'],
                    'status'       => !empty($warnings) ? 'warning' : 'skip',
                    'status_label' => !empty($warnings) ? '⚠️ Dilewati (Duplikat)' : 'ℹ️ Tidak Ada Perubahan',
                    'keterangan'   => !empty($warnings) ? implode('; ', $warnings) : 'Data sama dengan di database.',
                ];
            }
        }
    }

    public function getResults(): array
    {
        return $this->results;
    }

    public function getSummary(): array
    {
        $berhasil = count(array_filter($this->results, fn ($r) => in_array($r['status'], ['berhasil'], true)));
        $warning  = count(array_filter($this->results, fn ($r) => $r['status'] === 'warning'));
        $skip     = count(array_filter($this->results, fn ($r) => $r['status'] === 'skip'));

        return compact('berhasil', 'warning', 'skip');
    }
}
