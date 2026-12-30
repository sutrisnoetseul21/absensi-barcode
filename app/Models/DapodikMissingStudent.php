<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DapodikMissingStudent extends Model
{
    use HasUuids;

    protected $table = 'dapodik_missing_students';

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_PENDING = 'pending';
    public const STATUS_GRADUATED = 'graduated';
    public const STATUS_MUTATED = 'mutated';
    public const STATUS_IGNORED = 'ignored';

    public const SUGGEST_GRADUATE = 'graduate';
    public const SUGGEST_MUTATE = 'mutate';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'batch_id',
        'last_class_name',
        'last_grade_level',
        'suggested_action',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'last_grade_level' => 'integer',
        'resolved_at'      => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'student_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'academic_year_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
