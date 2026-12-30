<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DapodikPendingChange extends Model
{
    use HasUuids;

    protected $table = 'dapodik_pending_changes';

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const TYPE_FIELD_UPDATE = 'field_update';
    public const TYPE_REACTIVATE_STUDENT = 'reactivate_student';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'entity_label',
        'change_type',
        'dapodik_id',
        'changes',
        'raw_payload',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'changes'     => 'array',
        'raw_payload' => 'array',
        'resolved_at' => 'datetime',
    ];

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
