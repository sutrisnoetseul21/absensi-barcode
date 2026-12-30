<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Siswa extends Authenticatable
{
    use HasUuids, SoftDeletes;

    protected static function booted()
    {
        static::created(function ($siswa) {
            $siswa->presensiProfile()->create([
                'barcode_code' => $siswa->nisn,
                'barcode_active' => true,
            ]);
        });
    }
    protected $table = 'students';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'dapodik_id',
        'user_id',
        'nisn',
        'nis',
        'name',
        'birth_place',
        'birth_date',
        'address',
        'photo_path',
        'status',
        'no_hp',
        // Data profil tambahan
        'gender',
        'religion',
        'previous_school',
        'admission_date',
        'admission_class',
        'family_status',
        'child_order',
        // Data Orang Tua / Wali
        'nama_ayah',
        'pekerjaan_ayah',
        'nama_ibu',
        'pekerjaan_ibu',
        'nama_wali',
        'pekerjaan_wali',
        'no_hp_orang_tua',
        // Data Mutasi
        'tujuan_mutasi',
        'alasan_mutasi',
        'tanggal_mutasi',
        // Data Tracer Study (Alumni)
        'status_melanjutkan',
        'jenjang_lanjutan_id',
        'nama_sekolah_lanjutan',
        'tahun_lulus_override',
    ];

    protected $casts = [
        'birth_date'          => 'date',
        'admission_date'      => 'date',
        'tanggal_mutasi'      => 'date',
        'status_melanjutkan'  => 'boolean',
        'tahun_lulus_override'=> 'integer',
        'status'              => 'string',
        'child_order'         => 'integer',
    ];

    public function jenjangLanjutan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\AlumniJenjang::class, 'jenjang_lanjutan_id');
    }

    public function isLulus(): bool
    {
        return $this->status === 'lulus';
    }

    public function isMutasi(): bool
    {
        return in_array($this->status, ['mutasi', 'mutasi_keluar']);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getBarcodeCodeAttribute()
    {
        return $this->presensiProfile?->barcode_code;
    }

    public function getBarcodeActiveAttribute()
    {
        return $this->presensiProfile?->barcode_active ?? false;
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->photo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->photo_path)) {
            return asset('storage/' . $this->photo_path);
        }

        if ($this->gender === 'P') {
            return asset('images/avatar-f.svg');
        }

        return asset('images/avatar-m.svg');
    }


    // Semua riwayat enrollment (kelas per tahun ajaran)
    public function enrollments(): HasMany
    {
        return $this->hasMany(EnrollmentSiswa::class, 'student_id');
    }

    public function enrollmentAktif(): HasOne
    {
        return $this->hasOne(EnrollmentSiswa::class, 'student_id')
            ->whereHas('tahunAjaran', function ($q) {
                $q->where('status', 'aktif');
            })
            ->where('status', 'aktif')
            ->latest();
    }

    /**
     * Mengambil enrollment siswa pada tahun ajaran tertentu, atau enrollment aktif / terbaru.
     */
    public function resolveEnrollment(?string $academicYearId = null): ?EnrollmentSiswa
    {
        if ($academicYearId) {
            $enrollment = $this->enrollments()
                ->where('academic_year_id', $academicYearId)
                ->with(['kelas', 'tahunAjaran'])
                ->orderByRaw("CASE WHEN status = 'aktif' THEN 1 ELSE 2 END")
                ->latest()
                ->first();

            if ($enrollment) {
                return $enrollment;
            }
        }

        // Coba enrollment aktif
        $aktif = $this->enrollmentAktif;
        if ($aktif) {
            return $aktif;
        }

        // Coba enrollment terakhir
        return $this->enrollments()
            ->with(['kelas', 'tahunAjaran'])
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 1 ELSE 2 END")
            ->latest()
            ->first();
    }

    /**
     * Mengambil model Kelas dari enrollment atau fallback ke admission_class.
     */
    public function resolveKelasModel(?string $academicYearId = null): ?Kelas
    {
        $enrollment = $this->resolveEnrollment($academicYearId);
        if ($enrollment?->kelas) {
            return $enrollment->kelas;
        }

        if ($this->admission_class) {
            return Kelas::where('name', $this->admission_class)->first();
        }

        return null;
    }

    /**
     * Mendapatkan tingkat kelas / angkatan (misal: 7, 8, 9).
     */
    public function getGradeLevel(?string $academicYearId = null): ?string
    {
        $kelas = $this->resolveKelasModel($academicYearId);
        if ($kelas?->grade_level) {
            return (string) $kelas->grade_level;
        }

        $rombel = $kelas?->name ?? $this->admission_class;
        if ($rombel && preg_match('/\d+/', $rombel, $matches)) {
            return $matches[0];
        }

        return null;
    }

    /**
     * Mendapatkan nama rombel spesifik (misal: 7A, 7B, 8A).
     */
    public function getRombelName(?string $academicYearId = null): ?string
    {
        $kelas = $this->resolveKelasModel($academicYearId);
        return $kelas?->name ?? $this->admission_class;
    }

    /**
     * Mendapatkan format label Kelas / Rombel (misal: "7 / 7A").
     * Kelas = Angkatan/Tingkat (7, 8, 9)
     * Rombel = Spesifik Rombongan Belajar (7A, 7B, dsb)
     */
    public function getKelasRombelFormatted(?string $academicYearId = null): string
    {
        $grade = $this->getGradeLevel($academicYearId);
        $rombel = $this->getRombelName($academicYearId);

        if ($grade && $rombel) {
            return $grade === $rombel ? $rombel : "{$grade} / {$rombel}";
        }

        return $rombel ?? $grade ?? '—';
    }

    // Semua record absensi siswa
    public function absensis(): HasMany
    {
        return $this->hasMany(Presensi::class, 'student_id');
    }

    // Semua record ijin kehadiran siswa
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'student_id');
    }

    // Profil presensi (barcode dsb)
    public function presensiProfile(): HasOne
    {
        return $this->hasOne(StudentPresensiProfile::class, 'student_id');
    }

    // Profil CBT (password kartu & sesi)
    public function cbtProfile(): HasOne
    {
        return $this->hasOne(StudentCbtProfile::class, 'student_id');
    }

    // Nilai Ujian Akademik
    public function nilaiUjians(): HasMany
    {
        return $this->hasMany(NilaiUjian::class, 'student_id');
    }

    /**
     * Keanggotaan aktif siswa di kelompok Guru Wali saat ini.
     * Mengembalikan satu baris KelompokGuruWaliSiswa dengan status_aktif = true.
     * Null jika siswa belum/tidak lagi punya Guru Wali aktif.
     */
    public function kelompokGuruWali(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\KelompokGuruWaliSiswa::class, 'student_id')
                    ->where('status_aktif', true);
    }

    /**
     * Semua riwayat keanggotaan kelompok Guru Wali (aktif maupun arsip).
     * Dipakai untuk histori "pernah didampingi Guru Wali siapa saja"
     * di Portal Siswa/Admin (read-only).
     * Berbeda dengan kelompokGuruWali() yang hanya mengembalikan yang aktif.
     */
    public function riwayatGuruWali(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\KelompokGuruWaliSiswa::class, 'student_id')
                    ->orderBy('created_at', 'desc');
    }

    public function jurnalGuruWalis(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\JurnalGuruWali::class, 'student_id');
    }

    public function konsultasiGuruWalis(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\KonsultasiGuruWali::class, 'student_id');
    }

    public function ekstrakurikulerSiswas(): HasMany
    {
        return $this->hasMany(EkstrakurikulerSiswa::class, 'student_id');
    }

    public function ekstrakurikulerAktif(): HasMany
    {
        return $this->hasMany(EkstrakurikulerSiswa::class, 'student_id')
            ->where('status_aktif', true);
    }

    public function profileChangeRequests(): HasMany
    {
        return $this->hasMany(StudentProfileChangeRequest::class, 'student_id');
    }



    protected function noHp(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if (!$value) return null;
                $digits = preg_replace('/\D/', '', $value);
                if (str_starts_with($digits, '0')) {
                    $digits = '62' . substr($digits, 1);
                } elseif (!str_starts_with($digits, '62')) {
                    $digits = '62' . $digits;
                }
                return $digits;
            }
        );
    }

    protected function noHpOrangTua(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if (!$value) return null;
                $digits = preg_replace('/\D/', '', $value);
                if (str_starts_with($digits, '0')) {
                    $digits = '62' . substr($digits, 1);
                } elseif (!str_starts_with($digits, '62')) {
                    $digits = '62' . $digits;
                }
                return $digits;
            }
        );
    }
}
