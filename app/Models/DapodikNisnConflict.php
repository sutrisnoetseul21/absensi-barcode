<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DapodikNisnConflict extends Model
{
    use HasUuids;

    protected $table = 'dapodik_nisn_conflicts';

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_PENDING = 'pending';
    public const STATUS_MERGED = 'merged';
    public const STATUS_IGNORED = 'ignored';

    protected $fillable = [
        'student_id',
        'dapodik_id',
        'current_nisn',
        'incoming_nisn',
        'incoming_nis',
        'incoming_name',
        'match_reason',
        'payload',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'payload'     => 'array',
        'resolved_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'student_id');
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
