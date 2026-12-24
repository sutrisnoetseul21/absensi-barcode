<?php

namespace App\Imports;

use App\Models\EnrollmentSiswa;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Spatie\Permission\Models\Role;

/**
 * Import langsung dari file ekspor Dapodik (daftar_pd*.xlsx).
 *
 * Mendukung header 2 baris (grouped: "Data Ayah" / "Data Ibu" / "Data Wali" di atas sub-header "Nama", "Pekerjaan")
 * maupun header 1 baris datar ("Nama Ayah", "Pekerjaan Ayah", dst.).
 */
class SiswaDapodikImport implements ToCollection
{
    private array $results = [];

    public function __construct(public bool $updateExisting = false)
    {
    }

    /**
     * Deteksi baris header Dapodik beserta peta indeks kolom untuk tiap field.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{header_row: int, columns: array<string, int>}|null
     */
    public static function detectHeaderMap(array $rows): ?array
    {
        $maxScan = min(15, count($rows));
        $headerRowIdx = null;

        for ($i = 0; $i < $maxScan; $i++) {
            $normalized = array_map(
                static fn ($v): string => self::normalizeHeader($v),
                is_array($rows[$i]) ? $rows[$i] : (array) $rows[$i]
            );
            $hasNisn = in_array('nisn', $normalized, true);
            $hasNama = in_array('nama', $normalized, true) || in_array('nama siswa', $normalized, true) || in_array('nama peserta didik', $normalized, true);
            if ($hasNisn && $hasNama) {
                $headerRowIdx = $i;
                break;
            }
        }

        if ($headerRowIdx === null) {
            return null;
        }

        $headerRow = is_array($rows[$headerRowIdx]) ? $rows[$headerRowIdx] : (array) $rows[$headerRowIdx];
        $groupRow = $headerRowIdx > 0
            ? (is_array($rows[$headerRowIdx - 1]) ? $rows[$headerRowIdx - 1] : (array) $rows[$headerRowIdx - 1])
            : [];

        $colCount = max(count($headerRow), count($groupRow));
        $currentGroup = '';
        $columns = [];

        for ($c = 0; $c < $colCount; $c++) {
            $groupCell = self::normalizeHeader($groupRow[$c] ?? '');
            if ($groupCell !== '' && (str_contains($groupCell, 'ayah') || str_contains($groupCell, 'ibu') || str_contains($groupCell, 'wali'))) {
                if (str_contains($groupCell, 'ayah')) {
                    $currentGroup = 'ayah';
                } elseif (str_contains($groupCell, 'ibu')) {
                    $currentGroup = 'ibu';
                } elseif (str_contains($groupCell, 'wali')) {
                    $currentGroup = 'wali';
                }
            } elseif ($groupCell !== '') {
                $currentGroup = '';
            }

            $h = self::normalizeHeader($headerRow[$c] ?? '');
            if ($h === '') {
                continue;
            }

            // Field dalam grup Data Ayah / Ibu / Wali
            $parentSubHeaders = ['nama', 'tahun lahir', 'jenjang pendidikan', 'pekerjaan', 'penghasilan', 'nik'];
            if ($currentGroup !== '') {
                if (in_array($h, $parentSubHeaders, true)) {
                    if ($h === 'nama' && !isset($columns["nama_{$currentGroup}"])) {
                        $columns["nama_{$currentGroup}"] = $c;
                    } elseif ($h === 'pekerjaan' && !isset($columns["pekerjaan_{$currentGroup}"])) {
                        $columns["pekerjaan_{$currentGroup}"] = $c;
                    }
                    continue;
                }
                // Keluar dari grup Data Ayah/Ibu/Wali begitu menemui kolom siswa berikutnya (mis. HP, Rombel Saat Ini, Sekolah Asal)
                $currentGroup = '';
            }

            // Field datar (baik header 1 baris maupun kolom utama header 2 baris)
            match (true) {
                $h === 'nisn' && !isset($columns['nisn']) => $columns['nisn'] = $c,
                in_array($h, ['nipd', 'nis'], true) && !isset($columns['nis']) => $columns['nis'] = $c,
                in_array($h, ['nama', 'nama siswa', 'nama peserta didik'], true) && !isset($columns['name']) => $columns['name'] = $c,
                in_array($h, ['jk', 'jenis kelamin', 'l/p'], true) && !isset($columns['gender']) => $columns['gender'] = $c,
                $h === 'tempat lahir' && !isset($columns['birth_place']) => $columns['birth_place'] = $c,
                str_starts_with($h, 'tanggal lahir') && !isset($columns['birth_date']) => $columns['birth_date'] = $c,
                $h === 'agama' && !isset($columns['religion']) => $columns['religion'] = $c,
                $h === 'alamat' && !isset($columns['address']) => $columns['address'] = $c,
                $h === 'rt' && !isset($columns['rt']) => $columns['rt'] = $c,
                $h === 'rw' && !isset($columns['rw']) => $columns['rw'] = $c,
                $h === 'dusun' && !isset($columns['dusun']) => $columns['dusun'] = $c,
                in_array($h, ['kelurahan', 'desa', 'desa/kelurahan'], true) && !isset($columns['kelurahan']) => $columns['kelurahan'] = $c,
                in_array($h, ['hp', 'no hp', 'no. hp', 'nomor hp', 'no hp siswa'], true) && !isset($columns['no_hp']) => $columns['no_hp'] = $c,
                $h === 'telepon' && !isset($columns['telepon']) => $columns['telepon'] = $c,
                in_array($h, ['rombel saat ini', 'rombel', 'kelas saat ini', 'kelas'], true) && !isset($columns['kelas']) => $columns['kelas'] = $c,
                in_array($h, ['sekolah asal', 'asal sekolah'], true) && !isset($columns['previous_school']) => $columns['previous_school'] = $c,
                str_starts_with($h, 'anak ke') && !isset($columns['child_order']) => $columns['child_order'] = $c,
                $h === 'nama ayah' && !isset($columns['nama_ayah']) => $columns['nama_ayah'] = $c,
                $h === 'pekerjaan ayah' && !isset($columns['pekerjaan_ayah']) => $columns['pekerjaan_ayah'] = $c,
                $h === 'nama ibu' && !isset($columns['nama_ibu']) => $columns['nama_ibu'] = $c,
                $h === 'pekerjaan ibu' && !isset($columns['pekerjaan_ibu']) => $columns['pekerjaan_ibu'] = $c,
                $h === 'nama wali' && !isset($columns['nama_wali']) => $columns['nama_wali'] = $c,
                $h === 'pekerjaan wali' && !isset($columns['pekerjaan_wali']) => $columns['pekerjaan_wali'] = $c,
                default => null,
            };
        }

        if (!isset($columns['nisn']) || !isset($columns['name'])) {
            return null;
        }

        return [
            'header_row' => $headerRowIdx,
            'columns'    => $columns,
        ];
    }

    /**
     * Ekstrak nilai satu baris Dapodik berdasarkan peta kolom.
     *
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $cols
     * @return array<string, mixed>
     */
    public static function extractRow(array $row, array $cols): array
    {
        $get = static fn (string $key): mixed => isset($cols[$key]) ? ($row[$cols[$key]] ?? null) : null;
        $str = static fn (string $key): string => trim((string) ($get($key) ?? ''), " '\"\t\n\r\0\x0B");

        $nisn = preg_replace('/\D/', '', $str('nisn')) ?? '';
        $gender = strtoupper($str('gender'));
        if (!in_array($gender, ['L', 'P'], true)) {
            $gender = str_starts_with($gender, 'P') ? 'P' : (str_starts_with($gender, 'L') ? 'L' : '');
        }

        // Susun alamat lengkap bila RT/RW/Dusun/Kelurahan tersedia
        $addrParts = [];
        if (($a = $str('address')) !== '') {
            $addrParts[] = $a;
        }
        $rt = $str('rt');
        $rw = $str('rw');
        if ($rt !== '' || $rw !== '') {
            $addrParts[] = trim("RT {$rt}/RW {$rw}");
        }
        if (($dusun = $str('dusun')) !== '') {
            $addrParts[] = $dusun;
        }
        if (($kel = $str('kelurahan')) !== '') {
            $addrParts[] = $kel;
        }

        $noHp = $str('no_hp') !== '' ? $str('no_hp') : $str('telepon');
        $childRaw = $str('child_order');

        return [
            'nisn'            => $nisn,
            'nis'             => $str('nis'),
            'name'            => $str('name'),
            'gender'          => $gender,
            'birth_place'     => $str('birth_place'),
            'birth_date'      => SiswaUpdateDataImport::parseDateValue($get('birth_date')),
            'religion'        => $str('religion'),
            'address'         => implode(', ', $addrParts),
            'no_hp'           => $noHp,
            'kelas'           => $str('kelas'),
            'previous_school' => $str('previous_school'),
            'child_order'     => is_numeric($childRaw) ? (int) $childRaw : null,
            'nama_ayah'       => $str('nama_ayah'),
            'pekerjaan_ayah'  => $str('pekerjaan_ayah'),
            'nama_ibu'        => $str('nama_ibu'),
            'pekerjaan_ibu'   => $str('pekerjaan_ibu'),
            'nama_wali'       => $str('nama_wali'),
            'pekerjaan_wali'  => $str('pekerjaan_wali'),
        ];
    }

    public function collection(Collection $rows): void
    {
        Config::set('hashing.bcrypt.rounds', 4);
        set_time_limit(300);

        $rowsArr = $rows->map(static fn ($r): array => $r instanceof Collection ? $r->toArray() : (array) $r)->all();
        $detected = self::detectHeaderMap($rowsArr);

        if ($detected === null) {
            $this->results[] = [
                'nisn'         => '',
                'nis'          => '',
                'name'         => '',
                'no_hp'        => '',
                'kelas'        => '',
                'status'       => 'skip',
                'status_label' => '❌ Format Tidak Dikenali',
                'keterangan'   => 'Header kolom NISN dan Nama tidak ditemukan pada 15 baris pertama file Dapodik.',
            ];
            return;
        }

        $headerRowIdx = $detected['header_row'];
        $cols = $detected['columns'];

        Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);

        $validKelasMap = Kelas::all(['id', 'name'])
            ->mapWithKeys(static fn (Kelas $k) => [mb_strtolower(trim($k->name)) => ['id' => $k->id, 'name' => $k->name]])
            ->all();

        $schoolSetting = PengaturanSekolah::current();
        $activeYearId = $schoolSetting?->academic_year_id_active;
        $defaultAdmissionClass = match (strtoupper((string) ($schoolSetting?->school_level ?? 'SMP'))) {
            'SD'         => '1',
            'SMA', 'SMK' => '10',
            default      => '7',
        };

        $existingByNisn = Siswa::withTrashed()->whereNotNull('nisn')->where('nisn', '!=', '')->get()->keyBy('nisn');
        $existingNises = Siswa::withTrashed()->whereNotNull('nis')->where('nis', '!=', '')->pluck('id', 'nis')->all();

        for ($i = $headerRowIdx + 1; $i < count($rowsArr); $i++) {
            $data = self::extractRow($rowsArr[$i], $cols);
            if ($data['nisn'] === '' && $data['name'] === '') {
                continue;
            }

            $baseRow = [
                'nisn'  => $data['nisn'],
                'nis'   => $data['nis'],
                'name'  => $data['name'],
                'no_hp' => $data['no_hp'],
                'kelas' => $data['kelas'],
            ];

            if ($data['nisn'] === '' || strlen($data['nisn']) < 5) {
                $this->results[] = array_merge($baseRow, [
                    'status'       => 'skip',
                    'status_label' => '❌ Skip',
                    'keterangan'   => 'NISN kosong atau tidak valid.',
                ]);
                continue;
            }

            if ($data['name'] === '') {
                $this->results[] = array_merge($baseRow, [
                    'status'       => 'skip',
                    'status_label' => '❌ Skip',
                    'keterangan'   => 'Nama siswa kosong.',
                ]);
                continue;
            }

            // Kasus 1: NISN sudah ada di database
            if ($existingByNisn->has($data['nisn'])) {
                if (!$this->updateExisting) {
                    $this->results[] = array_merge($baseRow, [
                        'status'       => 'skip',
                        'status_label' => '❌ Skip (Sudah Ada)',
                        'keterangan'   => "NISN {$data['nisn']} sudah terdaftar di database.",
                    ]);
                    continue;
                }

                /** @var Siswa $existing */
                $existing = $existingByNisn->get($data['nisn']);
                if ($existing->trashed()) {
                    $this->results[] = array_merge($baseRow, [
                        'status'       => 'skip',
                        'status_label' => '❌ Skip (Terhapus)',
                        'keterangan'   => "NISN {$data['nisn']} berada di tempat sampah (soft-deleted).",
                    ]);
                    continue;
                }

                $changes = $this->applyDapodikUpdates($existing, $data);
                if (!empty($changes)) {
                    $existing->save();
                    $this->results[] = array_merge($baseRow, [
                        'status'       => 'berhasil',
                        'status_label' => '✅ Diperbarui',
                        'keterangan'   => 'Memperbarui dari Dapodik: ' . implode(', ', $changes),
                    ]);
                } else {
                    $this->results[] = array_merge($baseRow, [
                        'status'       => 'skip',
                        'status_label' => 'ℹ️ Tidak Ada Perubahan',
                        'keterangan'   => 'Biodata sudah sama dengan data Dapodik.',
                    ]);
                }
                continue;
            }

            // Kasus 2: Siswa baru — cek duplikat NIS
            if ($data['nis'] !== '' && isset($existingNises[$data['nis']])) {
                $this->results[] = array_merge($baseRow, [
                    'status'       => 'skip',
                    'status_label' => '❌ Skip (NIS Duplikat)',
                    'keterangan'   => "NIS {$data['nis']} sudah dipakai siswa lain.",
                ]);
                continue;
            }

            // Buat akun user siswa (email sintetis konsisten jika belum ada)
            $email = "{$data['nisn']}@siswa.sekolah.local";
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'     => $data['name'],
                    'password' => Hash::make($data['nisn']),
                ]
            );
            if (!$user->hasRole('siswa')) {
                $user->assignRole('siswa');
            }

            $siswa = Siswa::create([
                'user_id'         => $user->id,
                'nisn'            => $data['nisn'],
                'nis'             => $data['nis'] ?: null,
                'name'            => $data['name'],
                'gender'          => $data['gender'] ?: null,
                'birth_place'     => $data['birth_place'] ?: null,
                'birth_date'      => $data['birth_date'],
                'religion'        => $data['religion'] ?: null,
                'address'         => $data['address'] ?: null,
                'no_hp'           => $data['no_hp'] ?: null,
                'previous_school' => $data['previous_school'] ?: null,
                'admission_class' => $defaultAdmissionClass,
                'child_order'     => $data['child_order'],
                'nama_ayah'       => $data['nama_ayah'] ?: null,
                'pekerjaan_ayah'  => $data['pekerjaan_ayah'] ?: null,
                'nama_ibu'        => $data['nama_ibu'] ?: null,
                'pekerjaan_ibu'   => $data['pekerjaan_ibu'] ?: null,
                'nama_wali'       => $data['nama_wali'] ?: null,
                'pekerjaan_wali'  => $data['pekerjaan_wali'] ?: null,
                'status'          => 'aktif',
            ]);

            $existingByNisn->put($siswa->nisn, $siswa);
            if ($siswa->nis) {
                $existingNises[$siswa->nis] = $siswa->id;
            }

            if ($data['kelas'] === '') {
                $this->results[] = array_merge($baseRow, [
                    'status'       => 'berhasil_tanpa_kelas',
                    'status_label' => '✅ Berhasil (Tanpa Kelas)',
                    'keterangan'   => 'Siswa baru berhasil ditambahkan tanpa rombel.',
                ]);
                continue;
            }

            $kelasKey = mb_strtolower(trim($data['kelas']));
            if (!isset($validKelasMap[$kelasKey])) {
                $this->results[] = array_merge($baseRow, [
                    'status'       => 'warning',
                    'status_label' => '⚠️ Disimpan (Rombel Tidak Cocok)',
                    'keterangan'   => "Siswa disimpan, tetapi rombel \"{$data['kelas']}\" belum ada di data Kelas.",
                ]);
                continue;
            }

            if (!$activeYearId) {
                $this->results[] = array_merge($baseRow, [
                    'status'       => 'warning',
                    'status_label' => '⚠️ Disimpan (Tanpa TA Aktif)',
                    'keterangan'   => 'Siswa disimpan, tetapi belum ada Tahun Ajaran Aktif.',
                ]);
                continue;
            }

            $matched = $validKelasMap[$kelasKey];
            EnrollmentSiswa::firstOrCreate([
                'student_id'       => $siswa->id,
                'academic_year_id' => $activeYearId,
            ], [
                'class_id' => $matched['id'],
                'status'   => 'aktif',
            ]);

            $this->results[] = array_merge($baseRow, [
                'kelas'        => $matched['name'],
                'status'       => 'berhasil',
                'status_label' => '✅ Berhasil + Rombel',
                'keterangan'   => "Siswa baru berhasil ditambahkan ke kelas {$matched['name']}.",
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function applyDapodikUpdates(Siswa $siswa, array $data): array
    {
        $changes = [];
        $map = [
            'nis'             => 'NIS',
            'name'            => 'Nama Siswa',
            'gender'          => 'Jenis Kelamin',
            'birth_place'     => 'Tempat Lahir',
            'religion'        => 'Agama',
            'address'         => 'Alamat',
            'no_hp'           => 'No HP',
            'previous_school' => 'Asal Sekolah',
            'nama_ayah'       => 'Nama Ayah',
            'pekerjaan_ayah'  => 'Pekerjaan Ayah',
            'nama_ibu'        => 'Nama Ibu',
            'pekerjaan_ibu'   => 'Pekerjaan Ibu',
            'nama_wali'       => 'Nama Wali',
            'pekerjaan_wali'  => 'Pekerjaan Wali',
        ];

        foreach ($map as $field => $label) {
            if (($data[$field] ?? '') !== '' && (string) $siswa->{$field} !== (string) $data[$field]) {
                $siswa->{$field} = $data[$field];
                $changes[] = $label;
            }
        }

        $curBirth = $siswa->birth_date ? $siswa->birth_date->format('Y-m-d') : null;
        if ($data['birth_date'] !== null && $curBirth !== $data['birth_date']) {
            $siswa->birth_date = $data['birth_date'];
            $changes[] = 'Tanggal Lahir';
        }

        if ($data['child_order'] !== null && $siswa->child_order !== $data['child_order']) {
            $siswa->child_order = $data['child_order'];
            $changes[] = 'Anak Ke-';
        }

        return $changes;
    }

    public function getResults(): array
    {
        return $this->results;
    }

    public function getSummary(): array
    {
        $berhasil   = count(array_filter($this->results, fn ($r) => $r['status'] === 'berhasil'));
        $tanpaKelas = count(array_filter($this->results, fn ($r) => $r['status'] === 'berhasil_tanpa_kelas'));
        $warning    = count(array_filter($this->results, fn ($r) => $r['status'] === 'warning'));
        $skip       = count(array_filter($this->results, fn ($r) => $r['status'] === 'skip'));

        return compact('berhasil', 'tanpaKelas', 'warning', 'skip');
    }

    private static function normalizeHeader(mixed $value): string
    {
        $str = strtolower(trim((string) ($value ?? '')));
        return preg_replace('/\s+/', ' ', $str) ?? '';
    }
}
