<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DapodikSyncLog extends Model
{
    use HasUuids;

    protected $table = 'dapodik_sync_logs';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'endpoint',
        'batch_id',
        'chunk_index',
        'total_chunks',
        'status',
        'total_received',
        'created_count',
        'updated_count',
        'skipped_count',
        'conflict_count',
        'error_count',
        'duration_ms',
        'ip_address',
        'summary',
        'error_message',
    ];

    protected $casts = [
        'chunk_index'    => 'integer',
        'total_chunks'   => 'integer',
        'total_received' => 'integer',
        'created_count'  => 'integer',
        'updated_count'  => 'integer',
        'skipped_count'  => 'integer',
        'conflict_count' => 'integer',
        'error_count'    => 'integer',
        'duration_ms'    => 'integer',
        'summary'        => 'array',
    ];
}
