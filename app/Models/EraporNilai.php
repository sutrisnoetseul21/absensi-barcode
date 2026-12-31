<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EraporNilai extends Model
{
    use HasUuids;

    protected $table = 'erapor_nilais';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'student_id',
        'mata_pelajaran_id',
        'academic_year_id',
        'class_id',
        'semester_id',
        'semester',
        'nama_rombel',
        'nilai_akhir',
        'predikat',
        'deskripsi_tertinggi',
        'deskripsi_bimbingan',
        'synced_at',
    ];

    protected $casts = [
        'nilai_akhir' => 'decimal:2',
        'synced_at'   => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'student_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'academic_year_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'class_id');
    }

    /**
     * Label human-readable untuk semester_id, mis. "20261" -> "2026/2027 Ganjil".
     */
    public function getSemesterLabelAttribute(): string
    {
        $sid = (string) $this->semester_id;
        if (preg_match('/^(\d{4})(\d)$/', $sid, $m)) {
            $start = (int) $m[1];
            $end = $start + 1;
            $smt = $m[2] === '2' ? 'Genap' : 'Ganjil';

            return "{$start}/{$end} {$smt}";
        }

        return $sid;
    }
}
