<?php

namespace App\Imports;

use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class SiswaUpdateDataImport implements ToCollection
{
    private array $results = [];

    public function __construct(public bool $allowIdentityUpdate = true)
    {
    }

    public function collection(Collection $rows): void
    {
        set_time_limit(300);

        $hasKelasColumn = false;

        foreach ($rows as $index => $row) {
            if ($index === 0) {
                $headerAtFour = strtolower(trim((string) ($row[4] ?? '')));
                $hasKelasColumn = str_contains($headerAtFour, 'kelas') && ! str_contains($headerAtFour, 'masuk');
                continue;
            }

            // Geser indeks kolom +1 jika file hasil download versi baru yang menyertakan kolom "Kelas" di kolom E (index 4)
            $offset = $hasKelasColumn ? 1 : 0;

            $id              = trim((string) ($row[0] ?? ''));
            $nisn            = trim((string) ($row[1] ?? ''), " '\"\t\n\r\0\x0B");
            $nis             = trim((string) ($row[2] ?? ''), " '\"\t\n\r\0\x0B");
            $name            = trim((string) ($row[3] ?? ''));
            $birth_place     = trim((string) ($row[4 + $offset] ?? ''));
            $birth_date      = $this->parseDate(trim((string) ($row[5 + $offset] ?? '')));
            $gender          = strtoupper(trim((string) ($row[6 + $offset] ?? '')));
            $religion        = trim((string) ($row[7 + $offset] ?? ''));
            $address         = trim((string) ($row[8 + $offset] ?? ''));
            $no_hp           = trim((string) ($row[9 + $offset] ?? ''), " '\"\t\n\r\0\x0B");
            $previous_school = trim((string) ($row[10 + $offset] ?? ''));
            $admission_date  = $this->parseDate(trim((string) ($row[11 + $offset] ?? '')));
            $admission_class = trim((string) ($row[12 + $offset] ?? ''));
            $family_status   = trim((string) ($row[13 + $offset] ?? ''));
            $child_order_raw = trim((string) ($row[14 + $offset] ?? ''));
            $child_order     = is_numeric($child_order_raw) ? (int) $child_order_raw : null;
            $nama_ayah       = trim((string) ($row[15 + $offset] ?? ''));
            $pekerjaan_ayah  = trim((string) ($row[16 + $offset] ?? ''));
            $nama_ibu        = trim((string) ($row[17 + $offset] ?? ''));
            $pekerjaan_ibu   = trim((string) ($row[18 + $offset] ?? ''));
            $nama_wali       = trim((string) ($row[19 + $offset] ?? ''));
            $pekerjaan_wali  = trim((string) ($row[20 + $offset] ?? ''));
            $no_hp_orang_tua = trim((string) ($row[21 + $offset] ?? ''), " '\"\t\n\r\0\x0B");

            if ($id === '') {
                continue; // Skip baris yang tidak ada ID
            }

            $siswa = Siswa::find($id);

            if (!$siswa) {
                $this->results[] = [
                    'nisn'         => $nisn,
                    'name'         => $name,
                    'status'       => 'skip',
                    'status_label' => '❌ Tidak Ditemukan',
                    'keterangan'   => 'Data siswa dengan ID tersebut tidak ditemukan di database.',
                ];
                continue;
            }

            $changes = [];
            $warnings = [];

            // Pembaruan identitas utama (NISN, NIS, Nama Siswa)
            if ($this->allowIdentityUpdate) {
                if ($nisn !== '' && (string) $siswa->nisn !== $nisn) {
                    $duplicateNisn = Siswa::withTrashed()
                        ->where('nisn', $nisn)
                        ->where('id', '!=', $siswa->id)
                        ->exists();

                    if ($duplicateNisn) {
                        $warnings[] = "NISN {$nisn} sudah digunakan siswa lain";
                    } else {
                        $siswa->nisn = $nisn;
                        $changes[] = 'NISN';
                    }
                }

                if ($nis !== '' && (string) $siswa->nis !== $nis) {
                    $siswa->nis = $nis;
                    $changes[] = 'NIS';
                }

                if ($name !== '' && $siswa->name !== $name) {
                    $siswa->name = $name;
                    $changes[] = 'Nama Siswa';
                }
            }

            if ($birth_place !== '' && $siswa->birth_place !== $birth_place) {
                $siswa->birth_place = $birth_place;
                $changes[] = 'Tempat Lahir';
            }

            $currentBirthDate = $siswa->birth_date ? $siswa->birth_date->format('Y-m-d') : null;
            if ($birth_date !== null && $currentBirthDate !== $birth_date) {
                $siswa->birth_date = $birth_date;
                $changes[] = 'Tanggal Lahir';
            }

            if ($gender !== '' && in_array($gender, ['L', 'P'], true) && $siswa->gender !== $gender) {
                $siswa->gender = $gender;
                $changes[] = 'Jenis Kelamin';
            }

            if ($religion !== '' && $siswa->religion !== $religion) {
                $siswa->religion = $religion;
                $changes[] = 'Agama';
            }

            if ($address !== '' && $siswa->address !== $address) {
                $siswa->address = $address;
                $changes[] = 'Alamat';
            }

            if ($no_hp !== '' && $siswa->no_hp !== $no_hp) {
                $siswa->no_hp = $no_hp;
                $changes[] = 'No HP Siswa';
            }

            if ($previous_school !== '' && $siswa->previous_school !== $previous_school) {
                $siswa->previous_school = $previous_school;
                $changes[] = 'Asal Sekolah';
            }

            $currentAdmissionDate = $siswa->admission_date ? $siswa->admission_date->format('Y-m-d') : null;
            if ($admission_date !== null && $currentAdmissionDate !== $admission_date) {
                $siswa->admission_date = $admission_date;
                $changes[] = 'Tanggal Masuk';
            }

            if ($admission_class !== '' && $siswa->admission_class !== $admission_class) {
                $siswa->admission_class = $admission_class;
                $changes[] = 'Kelas Masuk';
            }

            if ($family_status !== '' && $siswa->family_status !== $family_status) {
                $siswa->family_status = $family_status;
                $changes[] = 'Status Keluarga';
            }

            if ($child_order !== null && $siswa->child_order !== $child_order) {
                $siswa->child_order = $child_order;
                $changes[] = 'Anak Ke-';
            }

            if ($nama_ayah !== '' && $siswa->nama_ayah !== $nama_ayah) {
                $siswa->nama_ayah = $nama_ayah;
                $changes[] = 'Nama Ayah';
            }

            if ($pekerjaan_ayah !== '' && $siswa->pekerjaan_ayah !== $pekerjaan_ayah) {
                $siswa->pekerjaan_ayah = $pekerjaan_ayah;
                $changes[] = 'Pekerjaan Ayah';
            }

            if ($nama_ibu !== '' && $siswa->nama_ibu !== $nama_ibu) {
                $siswa->nama_ibu = $nama_ibu;
                $changes[] = 'Nama Ibu';
            }

            if ($pekerjaan_ibu !== '' && $siswa->pekerjaan_ibu !== $pekerjaan_ibu) {
                $siswa->pekerjaan_ibu = $pekerjaan_ibu;
                $changes[] = 'Pekerjaan Ibu';
            }

            if ($nama_wali !== '' && $siswa->nama_wali !== $nama_wali) {
                $siswa->nama_wali = $nama_wali;
                $changes[] = 'Nama Wali';
            }

            if ($pekerjaan_wali !== '' && $siswa->pekerjaan_wali !== $pekerjaan_wali) {
                $siswa->pekerjaan_wali = $pekerjaan_wali;
                $changes[] = 'Pekerjaan Wali';
            }

            if ($no_hp_orang_tua !== '' && $siswa->no_hp_orang_tua !== $no_hp_orang_tua) {
                $siswa->no_hp_orang_tua = $no_hp_orang_tua;
                $changes[] = 'No HP Ortu';
            }

            if (!empty($changes)) {
                $siswa->save();
                $note = 'Berhasil memperbarui: ' . implode(', ', $changes);
                if (!empty($warnings)) {
                    $note .= ' (Catatan: ' . implode('; ', $warnings) . ')';
                }
                $this->results[] = [
                    'nisn'         => $siswa->nisn,
                    'name'         => $siswa->name,
                    'status'       => 'berhasil',
                    'status_label' => '✅ Diperbarui',
                    'keterangan'   => $note,
                ];
            } else {
                $this->results[] = [
                    'nisn'         => $siswa->nisn,
                    'name'         => $siswa->name,
                    'status'       => 'skip',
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
        $berhasil = count(array_filter($this->results, fn ($r) => $r['status'] === 'berhasil'));
        $skip     = count(array_filter($this->results, fn ($r) => $r['status'] === 'skip'));

        return compact('berhasil', 'skip');
    }

    private function parseDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        try {
            return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        } catch (\Exception $e) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }
    }
}
