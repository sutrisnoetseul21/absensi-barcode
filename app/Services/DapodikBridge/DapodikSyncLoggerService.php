<?php

namespace App\Services\DapodikBridge;

use App\Models\DapodikSyncLog;
use App\Models\PengaturanSekolah;
use Illuminate\Http\Request;

class DapodikSyncLoggerService
{
    /**
     * Catat hasil eksekusi endpoint Dapodik Bridge ke dapodik_sync_logs.
     *
     * @param  array<string, mixed>  $metrics
     */
    public function record(
        Request $request,
        string $endpoint,
        string $status,
        array $metrics = [],
        ?int $durationMs = null,
        ?string $errorMessage = null,
        bool $updateLastSync = true
    ): DapodikSyncLog {
        $log = DapodikSyncLog::create([
            'endpoint'       => $endpoint,
            'batch_id'       => $request->input('batch_id'),
            'chunk_index'    => $request->filled('chunk_index') ? (int) $request->input('chunk_index') : null,
            'total_chunks'   => $request->filled('total_chunks') ? (int) $request->input('total_chunks') : null,
            'status'         => $status,
            'total_received' => (int) ($metrics['total_received'] ?? 0),
            'created_count'  => (int) ($metrics['created'] ?? 0),
            'updated_count'  => (int) ($metrics['updated'] ?? 0),
            'skipped_count'  => (int) ($metrics['skipped'] ?? 0),
            'conflict_count' => (int) ($metrics['conflicts'] ?? 0),
            'error_count'    => (int) ($metrics['errors'] ?? 0),
            'duration_ms'    => $durationMs,
            'ip_address'     => $request->ip(),
            'summary'        => $metrics['summary'] ?? null,
            'error_message'  => $errorMessage,
        ]);

        if ($updateLastSync && $status !== 'failed') {
            $settings = PengaturanSekolah::first();
            if ($settings) {
                $settings->dapodik_bridge_last_sync_at = now();
                $settings->saveQuietly();
            }
        }

        return $log;
    }
}
