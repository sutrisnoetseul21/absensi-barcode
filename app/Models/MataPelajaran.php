<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    protected $fillable = [
        'dapodik_id',
        'nama_mapel',
        'kode_mapel',
        'singkatan_rapor',
        'urutan_rapor',
        'kategori',
        'kkm_default',
    ];

    protected $casts = [
        'kkm_default'  => 'decimal:2',
        'urutan_rapor' => 'integer',
    ];

    public function getNamaAttribute(): ?string
    {
        return $this->nama_mapel;
    }

    public function getKodeAttribute(): ?string
    {
        return $this->kode_mapel;
    }

    /**
     * Default istilah/singkatan mata pelajaran khusus tampilan leger rapor.
     * Tidak mengubah kode_mapel yang dipakai oleh modul lain (CBT, Sholat, dsb).
     */
    public static function defaultSingkatanRapor(?string $namaMapel, ?string $dapodikId = null): ?string
    {
        $byDapodik = [
            '300110000' => 'INDO',
            '300210000' => 'INGG',
            '401100000' => 'IPA',
            '401200000' => 'IPS',
            '700106100' => 'TIK',
            '401000000' => 'MTK',
            '300311900' => 'MULOK',
            '100011070' => 'PAI',
            '100012050' => 'PAK',
            '500010000' => 'PJOK',
            '109011010' => 'PKY',
            '200010300' => 'PKN',
            '600012000' => 'SENBUD',
            '500050000' => 'BK',
            '200040000' => 'PBP',
        ];

        $did = trim((string) ($dapodikId ?? ''));
        if ($did !== '' && isset($byDapodik[$did])) {
            return $byDapodik[$did];
        }

        $name = mb_strtolower(trim((string) ($namaMapel ?? '')));
        if ($name === '') {
            return null;
        }

        $byName = [
            'bahasa indonesia'                                       => 'INDO',
            'bahasa inggris'                                         => 'INGG',
            'ilmu pengetahuan alam (ipa)'                            => 'IPA',
            'ilmu pengetahuan sosial (ips)'                          => 'IPS',
            'informatika'                                            => 'TIK',
            'matematika (umum)'                                      => 'MTK',
            'matematika'                                             => 'MTK',
            'muatan lokal bahasa daerah'                             => 'MULOK',
            'pendidikan agama islam dan budi pekerti'                => 'PAI',
            'pendidikan agama kristen dan budi pekerti'              => 'PAK',
            'pendidikan jasmani, olahraga, dan kesehatan'            => 'PJOK',
            'pendidikan kepercayaan terhadap tuhan yme dan budi'     => 'PKY',
            'pendidikan kepercayaan terhadap tuhan yme dan budi pekerti' => 'PKY',
            'pendidikan pancasila'                                   => 'PKN',
            'seni, budaya dan prakarya'                              => 'SENBUD',
            'seni budaya / prakarya'                                 => 'SENBUD',
            'seni budaya'                                            => 'SENBUD',
            'bimbingan dan konseling/konselor (bp/bk)'               => 'BK',
            'bimbingan dan konseling (bk)'                           => 'BK',
            'pembelajaran berbasis projek'                           => 'PBP',
        ];

        if (isset($byName[$name])) {
            return $byName[$name];
        }

        // Fallback kata kunci untuk agama minoritas lain bila kelak muncul
        if (str_contains($name, 'agama islam')) {
            return 'PAI';
        }
        if (str_contains($name, 'agama kristen')) {
            return 'PAK';
        }
        if (str_contains($name, 'kepercayaan')) {
            return 'PKY';
        }

        return null;
    }

    /**
     * Urutkan mata pelajaran sesuai urutan_rapor (null diletakkan di akhir, lalu alfabetis).
     */
    public function scopeOrderedForRapor($query)
    {
        return $query->orderByRaw('CASE WHEN urutan_rapor IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('urutan_rapor')
            ->orderBy('nama_mapel');
    }

    /**
     * Default urutan tampil mata pelajaran pada leger/rapor (standar Kurikulum Merdeka).
     */
    public static function defaultUrutanRapor(?string $namaMapel, ?string $dapodikId = null): ?int
    {
        $byDapodik = [
            '100011070' => 1,  // PAI
            '100012050' => 2,  // PAK
            '109011010' => 3,  // PKY
            '200010300' => 4,  // PKN
            '300110000' => 5,  // INDO
            '401000000' => 6,  // MTK
            '401100000' => 7,  // IPA
            '401200000' => 8,  // IPS
            '300210000' => 9,  // INGG
            '500010000' => 10, // PJOK
            '700106100' => 11, // TIK
            '600012000' => 12, // SENBUD
            '300311900' => 13, // MULOK
            '200040000' => 14, // PBP
            '500050000' => 15, // BK
        ];

        $did = trim((string) ($dapodikId ?? ''));
        if ($did !== '' && isset($byDapodik[$did])) {
            return $byDapodik[$did];
        }

        $short = self::defaultSingkatanRapor($namaMapel, $dapodikId);
        $byShort = [
            'PAI'    => 1,
            'PAK'    => 2,
            'PKY'    => 3,
            'PKN'    => 4,
            'INDO'   => 5,
            'MTK'    => 6,
            'IPA'    => 7,
            'IPS'    => 8,
            'INGG'   => 9,
            'PJOK'   => 10,
            'TIK'    => 11,
            'SENBUD' => 12,
            'MULOK'  => 13,
            'PBP'    => 14,
            'BK'     => 15,
        ];

        return $short !== null ? ($byShort[$short] ?? null) : null;
    }

    /**
     * Label singkat efektif untuk tampilan kolom leger rapor.
     */
    public function getLabelSingkatRapor(): string
    {
        $custom = trim((string) ($this->singkatan_rapor ?? ''));
        if ($custom !== '') {
            return mb_strtoupper($custom);
        }

        $default = self::defaultSingkatanRapor($this->nama_mapel, $this->dapodik_id);
        if ($default !== null) {
            return $default;
        }

        $cleanKode = trim((string) ($this->kode_mapel ?? ''));
        if ($cleanKode !== '' && mb_strlen($cleanKode) <= 7) {
            return mb_strtoupper($cleanKode);
        }

        $nama = (string) ($this->nama_mapel ?? '');
        $words = preg_split('/[\s\/\-(),]+/u', mb_strtoupper(trim($nama)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $abbr = '';
        foreach ($words as $w) {
            if (in_array($w, ['DAN', 'DI', 'KE', 'DARI', 'YANG', 'UNTUK', 'ATAU', 'TERHADAP', 'UMUM'], true)) {
                continue;
            }
            $abbr .= mb_substr($w, 0, 1);
            if (mb_strlen($abbr) >= 4) {
                break;
            }
        }

        return $abbr !== '' ? $abbr : mb_strtoupper(mb_substr($nama, 0, 4));
    }

    public function pengajarans(): HasMany
    {
        return $this->hasMany(Pengajaran::class, 'mata_pelajaran_id');
    }

    public function gurus(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Guru::class, 'teacher_mata_pelajaran', 'mata_pelajaran_id', 'teacher_id')
            ->withTimestamps();
    }

    public function ujianAkademiks(): HasMany
    {
        return $this->hasMany(UjianAkademik::class, 'mata_pelajaran_id');
    }

    /**
     * Daftar mata pelajaran standar berdasarkan jenjang sekolah.
     * Untuk SMK hanya menyertakan mapel umum/normatif-adaptif; mapel kejuruan diinput manual.
     *
     * @return array<int, array{nama_mapel: string, kode_mapel: string, kategori: string}>
     */
    public static function standardByJenjang(?string $level): array
    {
        return match (strtoupper((string) $level)) {
            'SD' => [
                ['nama_mapel' => 'Pendidikan Agama dan Budi Pekerti', 'kode_mapel' => 'PAI', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Pendidikan Pancasila', 'kode_mapel' => 'PPKN', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bahasa Indonesia', 'kode_mapel' => 'BIND', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'kode_mapel' => 'IPAS', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'kode_mapel' => 'PJOK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Seni Budaya', 'kode_mapel' => 'SBK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bahasa Inggris', 'kode_mapel' => 'BING', 'kategori' => 'Umum'],
            ],
            'SMA' => [
                ['nama_mapel' => 'Pendidikan Agama dan Budi Pekerti', 'kode_mapel' => 'PAI', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Pendidikan Pancasila', 'kode_mapel' => 'PPKN', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bahasa Indonesia', 'kode_mapel' => 'BIND', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bahasa Inggris', 'kode_mapel' => 'BING', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'kode_mapel' => 'PJOK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Sejarah', 'kode_mapel' => 'SEJ', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Seni Budaya', 'kode_mapel' => 'SBK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Informatika', 'kode_mapel' => 'INF', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bimbingan dan Konseling (BK)', 'kode_mapel' => 'BK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Fisika', 'kode_mapel' => 'FIS', 'kategori' => 'Pilihan'],
                ['nama_mapel' => 'Kimia', 'kode_mapel' => 'KIM', 'kategori' => 'Pilihan'],
                ['nama_mapel' => 'Biologi', 'kode_mapel' => 'BIO', 'kategori' => 'Pilihan'],
                ['nama_mapel' => 'Ekonomi', 'kode_mapel' => 'EKO', 'kategori' => 'Pilihan'],
                ['nama_mapel' => 'Sosiologi', 'kode_mapel' => 'SOS', 'kategori' => 'Pilihan'],
                ['nama_mapel' => 'Geografi', 'kode_mapel' => 'GEO', 'kategori' => 'Pilihan'],
            ],
            'SMK' => [
                ['nama_mapel' => 'Pendidikan Agama dan Budi Pekerti', 'kode_mapel' => 'PAI', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Pendidikan Pancasila', 'kode_mapel' => 'PPKN', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bahasa Indonesia', 'kode_mapel' => 'BIND', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bahasa Inggris', 'kode_mapel' => 'BING', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'kode_mapel' => 'PJOK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Sejarah', 'kode_mapel' => 'SEJ', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Seni Budaya', 'kode_mapel' => 'SBK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Informatika', 'kode_mapel' => 'INF', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Projek IPAS', 'kode_mapel' => 'IPAS', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bimbingan dan Konseling (BK)', 'kode_mapel' => 'BK', 'kategori' => 'Umum'],
            ],
            default => [ // SMP
                ['nama_mapel' => 'Pendidikan Agama dan Budi Pekerti', 'kode_mapel' => 'PAI', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Pendidikan Pancasila', 'kode_mapel' => 'PPKN', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bahasa Indonesia', 'kode_mapel' => 'BIND', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Ilmu Pengetahuan Alam (IPA)', 'kode_mapel' => 'IPA', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Ilmu Pengetahuan Sosial (IPS)', 'kode_mapel' => 'IPS', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bahasa Inggris', 'kode_mapel' => 'BING', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'kode_mapel' => 'PJOK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Informatika', 'kode_mapel' => 'INF', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Seni Budaya / Prakarya', 'kode_mapel' => 'SBK', 'kategori' => 'Umum'],
                ['nama_mapel' => 'Bimbingan dan Konseling (BK)', 'kode_mapel' => 'BK', 'kategori' => 'Umum'],
            ],
        };
    }
}
