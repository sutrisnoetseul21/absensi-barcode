<?php

namespace App\Services\DapodikBridge;

use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use Carbon\Carbon;

class DapodikNormalizer
{
    public static function cleanString(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return null;
        }

        $str = trim((string) $value, " \t\n\r\0\x0B\"'");

        if ($str === '' || $str === '-' || $str === '--') {
            return null;
        }

        return $str;
    }

    public static function cleanDigits(mixed $value): ?string
    {
        $str = self::cleanString($value);
        if ($str === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $str) ?? '';

        return $digits === '' ? null : $digits;
    }

    /**
     * Normalisasi nomor HP ke format 628...
     * Menangani format riil Dapodik: "82xxxxxxxxx", "08...", "+62...", "62...",
     * serta nilai kotor seperti "0" dan "-" yang diubah menjadi null.
     */
    public static function normalizePhone(mixed $value): ?string
    {
        $digits = self::cleanDigits($value);
        if ($digits === null || $digits === '0' || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public static function normalizeGender(mixed $value): ?string
    {
        $str = self::cleanString($value);
        if ($str === null) {
            return null;
        }

        $upper = strtoupper($str);
        if ($upper === 'L' || str_starts_with($upper, 'L')) {
            return 'L';
        }
        if ($upper === 'P' || str_starts_with($upper, 'P')) {
            return 'P';
        }

        return null;
    }

    public static function normalizeDate(mixed $value): ?string
    {
        $str = self::cleanString($value);
        if ($str === null) {
            return null;
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    public static function normalizePositiveInt(mixed $value): ?int
    {
        $str = self::cleanString($value);
        if ($str === null || ! is_numeric($str)) {
            return null;
        }

        $int = (int) $str;

        return $int > 0 ? $int : null;
    }

    public static function normalizeReligion(mixed $value): ?string
    {
        $str = self::cleanString($value);
        if ($str === null) {
            return null;
        }

        return match (mb_strtolower($str)) {
            'islam'   => 'Islam',
            'kristen' => 'Kristen',
            'katolik', 'katholik' => 'Katolik',
            'hindu'   => 'Hindu',
            'budha', 'buddha' => 'Buddha',
            'khonghucu', 'konghucu' => 'Khonghucu',
            'lainnya' => 'Lainnya',
            default   => $str,
        };
    }

    /**
     * Kunci normalisasi untuk pencocokan nama kelas lintas format:
     * "Kelas 7A", "7 A", "VII A", "7A" -> "7a".
     */
    public static function normalizeClassKey(string $name): string
    {
        $str = mb_strtolower(trim($name));
        $str = preg_replace('/^(kelas|kls\.?|rombel)\s+/iu', '', $str) ?? $str;
        $str = trim($str);

        $romans = [
            'xii'  => '12',
            'xi'   => '11',
            'x'    => '10',
            'ix'   => '9',
            'viii' => '8',
            'vii'  => '7',
            'vi'   => '6',
            'v'    => '5',
            'iv'   => '4',
            'iii'  => '3',
            'ii'   => '2',
            'i'    => '1',
        ];

        foreach ($romans as $roman => $arabic) {
            if (preg_match('/^' . $roman . '(?=[\s\-_.]|[a-z0-9]|$)/i', $str)) {
                $str = preg_replace('/^' . $roman . '/i', $arabic, $str, 1) ?? $str;
                break;
            }
        }

        return preg_replace('/[\s\-_.]+/', '', $str) ?? $str;
    }

    /**
     * Bersihkan nama kelas baru dari prefix "Kelas " (mis. "Kelas 7A" -> "7A").
     */
    public static function cleanClassName(string $name): string
    {
        $trimmed = trim($name);
        $cleaned = trim(preg_replace('/^(kelas|kls\.?)\s+/iu', '', $trimmed) ?? $trimmed);

        return $cleaned !== '' ? $cleaned : $trimmed;
    }

    /**
     * Rakit alamat lengkap dari potongan Dapodik dengan anti-prefix dobel (Kec./Kab.)
     * serta zero-padding RT/RW ("1" -> "01").
     *
     * @param  array<string, mixed>  $parts
     */
    public static function buildAddress(array $parts): ?string
    {
        $segments = [];

        $jalan = self::cleanString($parts['alamat_jalan'] ?? $parts['alamat'] ?? null);
        if ($jalan !== null) {
            $segments[] = $jalan;
        }

        $rt = self::cleanDigits($parts['rt'] ?? null);
        $rw = self::cleanDigits($parts['rw'] ?? null);
        if (($rt !== null && (int) $rt > 0) || ($rw !== null && (int) $rw > 0)) {
            $rtPad = $rt !== null ? str_pad($rt, 2, '0', STR_PAD_LEFT) : '00';
            $rwPad = $rw !== null ? str_pad($rw, 2, '0', STR_PAD_LEFT) : '00';
            $segments[] = "RT {$rtPad}/RW {$rwPad}";
        }

        $dusun = self::cleanString($parts['dusun'] ?? null);
        if ($dusun !== null) {
            $segments[] = preg_match('/^dusun\b/i', $dusun) ? $dusun : "Dusun {$dusun}";
        }

        $desa = self::cleanString($parts['desa_kelurahan'] ?? $parts['kelurahan'] ?? null);
        if ($desa !== null) {
            $segments[] = $desa;
        }

        $kec = self::cleanString($parts['kecamatan'] ?? null);
        if ($kec !== null) {
            $segments[] = preg_match('/^(kec\.?|kecamatan)\b/i', $kec) ? $kec : "Kec. {$kec}";
        }

        $kab = self::cleanString($parts['kabupaten_kota'] ?? null);
        if ($kab !== null) {
            $segments[] = $kab;
        }

        $prov = self::cleanString($parts['provinsi'] ?? null);
        if ($prov !== null) {
            $segments[] = $prov;
        }

        $kodePos = self::cleanDigits($parts['kode_pos'] ?? null);
        if ($kodePos !== null) {
            $segments[] = $kodePos;
        }

        if (empty($segments)) {
            return null;
        }

        return implode(', ', $segments);
    }

    /**
     * Cek apakah alamat eksisting di ERP sudah rinci (mis. hasil impor Excel daftar_pd).
     */
    public static function isAddressDetailed(?string $existing): bool
    {
        $addr = self::cleanString($existing);
        if ($addr === null) {
            return false;
        }

        return (bool) preg_match('/\b(rt\.?\s*\d|rw\.?\s*\d|dusun|desa|kel\.|kelurahan|kec\.|kecamatan)\b/i', $addr);
    }

    /**
     * Resolusi TahunAjaran berdasarkan semester_id ("20261") atau tahun_ajaran_id ("2026").
     * Pengaman Tahap 5:
     * - Jika start_year baru > TA aktif sekarang, otomatis membuat & mengaktifkan TA baru (maju saja, tidak pernah mundur).
     * - Memperbarui school_settings.active_semester ('ganjil'/'genap') bila cocok dengan TA aktif.
     */
    public static function resolveAcademicYear(
        ?string $semesterId = null,
        ?string $tahunAjaranId = null,
        bool $dryRun = false
    ): ?TahunAjaran {
        $yearStr = null;
        $semesterDigit = null;

        if ($semesterId !== null && preg_match('/^(\d{4})(\d)?/', trim($semesterId), $m)) {
            $yearStr = $m[1];
            $semesterDigit = $m[2] ?? null;
        } elseif ($tahunAjaranId !== null && preg_match('/^(\d{4})/', trim($tahunAjaranId), $m)) {
            $yearStr = $m[1];
        }

        $activeYear = TahunAjaran::where('status', 'aktif')->first();

        if ($yearStr !== null) {
            $startYear = (int) $yearStr;
            $endYear = $startYear + 1;
            $shouldActivateForward = $activeYear === null || $startYear > (int) $activeYear->start_year;

            $existing = TahunAjaran::where('start_year', $startYear)
                ->where('end_year', $endYear)
                ->first();

            if ($existing) {
                if (! $dryRun && $shouldActivateForward && $existing->status !== 'aktif') {
                    $existing->update(['status' => 'aktif']);
                }
                if (! $dryRun && $semesterDigit !== null && ($shouldActivateForward || $activeYear?->id === $existing->id)) {
                    self::syncActiveSemester($semesterDigit);
                }

                return $existing;
            }

            if ($dryRun) {
                return $activeYear;
            }

            $created = TahunAjaran::create([
                'start_year' => $startYear,
                'end_year'   => $endYear,
                'status'     => $shouldActivateForward ? 'aktif' : 'arsip',
            ]);

            if ($semesterDigit !== null && $shouldActivateForward) {
                self::syncActiveSemester($semesterDigit);
            }

            return $created;
        }

        $settings = PengaturanSekolah::first();
        if ($settings?->academic_year_id_active) {
            $active = TahunAjaran::find($settings->academic_year_id_active);
            if ($active) {
                return $active;
            }
        }

        return $activeYear;
    }

    private static function syncActiveSemester(string $semesterDigit): void
    {
        $semester = match ($semesterDigit) {
            '1' => 'ganjil',
            '2' => 'genap',
            default => null,
        };

        if ($semester === null) {
            return;
        }

        $settings = PengaturanSekolah::first();
        if ($settings && $settings->active_semester !== $semester) {
            $settings->active_semester = $semester;
            $settings->saveQuietly();
        }
    }

    /**
     * Peta jenis_ptk Dapodik ("91", "92", "93") ke kategori internal teachers.jenis_ptk.
     */
    public static function normalizeJenisPtk(mixed $jenisPtkId = null, mixed $jenisPtkStr = null): string
    {
        $id = trim((string) ($jenisPtkId ?? ''));
        $str = mb_strtolower(trim((string) ($jenisPtkStr ?? '')));

        if ($id === '91' || str_contains($str, 'kepala sekolah')) {
            return 'kepala_sekolah';
        }

        if (
            $id === '93'
            || str_contains($str, 'tenaga kependidikan')
            || str_contains($str, 'tendik')
            || str_contains($str, 'administrasi')
            || str_contains($str, 'penjaga')
            || str_contains($str, 'pustakawan')
            || str_contains($str, 'laboran')
        ) {
            return 'tenaga_kependidikan';
        }

        return 'guru';
    }

    /**
     * Tingkat kelas akhir berdasarkan jenjang sekolah (untuk saran Lulus vs Mutasi).
     */
    public static function finalGradeLevelForSchool(?string $schoolLevel): int
    {
        return match (strtoupper((string) $schoolLevel)) {
            'SD', 'MI'          => 6,
            'SMA', 'SMK', 'MA'  => 12,
            default             => 9, // SMP / MTs
        };
    }

    /**
     * Buat kode mapel singkat yang unik untuk mata pelajaran baru.
     */
    public static function generateMapelCode(string $namaMapel, ?string $dapodikId = null): string
    {
        $words = preg_split('/[\s\/\-(),]+/u', strtoupper(trim($namaMapel)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $code = '';
        foreach ($words as $w) {
            if (in_array($w, ['DAN', 'DI', 'KE', 'DARI', 'YANG', 'UNTUK', 'ATAU'], true)) {
                continue;
            }
            $code .= mb_substr($w, 0, 1);
            if (strlen($code) >= 6) {
                break;
            }
        }

        if (strlen($code) < 2) {
            $code = $dapodikId ? 'MP' . substr($dapodikId, -4) : 'MAPEL';
        }

        return $code;
    }
}
