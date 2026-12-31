<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DapodikMissingStudent;
use App\Models\DapodikNisnConflict;
use App\Models\DapodikPendingChange;
use App\Models\Ekstrakurikuler;
use App\Models\EraporNilai;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KelompokGuruWali;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\DapodikBridge\DapodikAlamatSyncService;
use App\Services\DapodikBridge\DapodikEkskulSyncService;
use App\Services\DapodikBridge\DapodikGtkSyncService;
use App\Services\DapodikBridge\DapodikGuruWaliSyncService;
use App\Services\DapodikBridge\DapodikNilaiRaporSyncService;
use App\Services\DapodikBridge\DapodikRombelSyncService;
use App\Services\DapodikBridge\DapodikSekolahSyncService;
use App\Services\DapodikBridge\DapodikSiswaSyncService;
use App\Services\DapodikBridge\DapodikSyncLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DapodikBridgeController extends Controller
{
    public function __construct(
        private readonly DapodikSyncLoggerService $logger,
        private readonly DapodikSekolahSyncService $sekolahSync,
        private readonly DapodikGtkSyncService $gtkSync,
        private readonly DapodikRombelSyncService $rombelSync,
        private readonly DapodikSiswaSyncService $siswaSync,
        private readonly DapodikEkskulSyncService $ekskulSync,
        private readonly DapodikGuruWaliSyncService $guruWaliSync,
        private readonly DapodikNilaiRaporSyncService $nilaiRaporSync,
        private readonly DapodikAlamatSyncService $alamatSync
    ) {
    }

    /**
     * POST /api/v1/dapodik-bridge/ping
     * Verifikasi koneksi, 4 kunci autentikasi, dan kembalikan profil ringkas ERP.
     */
    public function ping(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $settings = PengaturanSekolah::first();

        $activeYear = null;
        if ($settings?->academic_year_id_active) {
            $activeYear = TahunAjaran::find($settings->academic_year_id_active);
        }
        if (! $activeYear) {
            $activeYear = TahunAjaran::where('status', 'aktif')->first();
        }

        $npsn = (string) ($settings?->school_npsn ?: $request->attributes->get('dapodik_bridge_npsn', ''));

        $data = [
            'school_name'          => $settings?->school_name ?? config('app.name'),
            'npsn'                 => $npsn,
            'auth_source'          => $request->attributes->get('dapodik_bridge_auth_source', 'database'),
            'active_academic_year' => $activeYear ? [
                'id'         => $activeYear->id,
                'name'       => $activeYear->name,
                'start_year' => $activeYear->start_year,
                'end_year'   => $activeYear->end_year,
            ] : null,
            'active_semester'      => $settings?->active_semester,
            'stats'                => [
                'teachers'                 => Guru::count(),
                'teachers_guru'            => Guru::where('jenis_ptk', '!=', 'tenaga_kependidikan')->count(),
                'teachers_tendik'          => Guru::where('jenis_ptk', 'tenaga_kependidikan')->count(),
                'classes'                  => Kelas::count(),
                'students_active'          => Siswa::where('status', 'aktif')->count(),
                'mata_pelajarans'          => MataPelajaran::count(),
                'ekstrakurikulers'         => Ekstrakurikuler::where('status_aktif', true)->count(),
                'kelompok_guru_wali'       => KelompokGuruWali::where('status_aktif', true)->count(),
                'erapor_nilais'            => EraporNilai::count(),
                'pending_nisn_conflicts'   => DapodikNisnConflict::pending()->count(),
                'pending_changes'          => DapodikPendingChange::pending()->count(),
                'pending_missing_students' => DapodikMissingStudent::pending()->count(),
            ],
            'last_sync_at'         => $settings?->dapodik_bridge_last_sync_at?->toIso8601String(),
        ];

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        $this->logger->record(
            request: $request,
            endpoint: 'ping',
            status: 'success',
            metrics: [
                'summary' => [
                    'client_version'  => $request->input('client_version'),
                    'dapodik_version' => $request->input('dapodik_version'),
                ],
            ],
            durationMs: $durationMs,
            updateLastSync: false
        );

        return response()->json([
            'status'      => 'ok',
            'message'     => 'Koneksi Dapodik Bridge valid.',
            'server_time' => time(),
            'data'        => $data,
        ]);
    }

    /**
     * POST /api/v1/dapodik-bridge/sync-sekolah
     */
    public function syncSekolah(Request $request): JsonResponse
    {
        $startedAt = microtime(true);

        $payload = $request->input('sekolah');
        if (! is_array($payload)) {
            $payload = $request->input('data');
        }
        if (! is_array($payload)) {
            $payload = $request->all();
        }

        if (empty($payload['nama'])) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'VALIDATION_ERROR',
                'message'     => 'Field nama sekolah wajib diisi.',
                'server_time' => time(),
            ], 422);
        }

        try {
            $result = $this->sekolahSync->sync($payload);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            $this->logger->record(
                request: $request,
                endpoint: 'sync-sekolah',
                status: 'success',
                metrics: array_merge($result, [
                    'summary' => ['changed_fields' => $result['changed_fields']],
                ]),
                durationMs: $durationMs
            );

            return response()->json([
                'status'      => 'ok',
                'message'     => 'Sinkronisasi profil sekolah selesai.',
                'server_time' => time(),
                'data'        => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleSyncException($request, 'sync-sekolah', $startedAt, $e);
        }
    }

    /**
     * POST /api/v1/dapodik-bridge/sync-gtk
     */
    public function syncGtk(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $items = $request->input('items');

        if (! is_array($items)) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'VALIDATION_ERROR',
                'message'     => 'Field items (array GTK) wajib disertakan.',
                'server_time' => time(),
            ], 422);
        }

        $chunkIndex = $request->filled('chunk_index') ? (int) $request->input('chunk_index') : null;
        $totalChunks = $request->filled('total_chunks') ? (int) $request->input('total_chunks') : null;
        $options = $this->extractSyncOptions($request);

        if ($request->has('default_teacher_password') && $request->input('default_teacher_password') !== null) {
            $rawPass = trim((string) $request->input('default_teacher_password'));
            if ($rawPass !== '' && mb_strlen($rawPass) < 6) {
                return response()->json([
                    'status'      => 'error',
                    'code'        => 'VALIDATION_ERROR',
                    'message'     => 'Field default_teacher_password minimal 6 karakter (atau kosongkan untuk memakai default "password").',
                    'server_time' => time(),
                ], 422);
            }
            if ($rawPass !== '') {
                $options['default_teacher_password'] = $rawPass;
            }
        }

        try {
            $result = $this->gtkSync->sync($items, $chunkIndex, $totalChunks, $options);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = ($result['errors'] ?? 0) > 0 ? 'partial' : 'success';

            if (! $options['dry_run']) {
                $this->logger->record(
                    request: $request,
                    endpoint: 'sync-gtk',
                    status: $status,
                    metrics: array_merge($result, [
                        'summary' => [
                            'review_mode'       => $options['review_mode'],
                            'queued_for_review' => $result['queued_for_review'] ?? 0,
                            'error_details'     => $result['error_details'],
                        ],
                    ]),
                    durationMs: $durationMs
                );
            }

            return response()->json([
                'status'      => 'ok',
                'message'     => $options['dry_run'] ? 'Preview (dry-run) GTK selesai.' : 'Sinkronisasi GTK selesai.',
                'server_time' => time(),
                'data'        => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleSyncException($request, 'sync-gtk', $startedAt, $e);
        }
    }

    /**
     * POST /api/v1/dapodik-bridge/sync-rombel
     */
    public function syncRombel(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $items = $request->input('items');

        if (! is_array($items)) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'VALIDATION_ERROR',
                'message'     => 'Field items (array rombongan belajar) wajib disertakan.',
                'server_time' => time(),
            ], 422);
        }

        $semesterId = $request->filled('semester_id') ? (string) $request->input('semester_id') : null;
        $options = $this->extractSyncOptions($request);

        try {
            $result = $this->rombelSync->sync($items, $semesterId, $options);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = ($result['errors'] ?? 0) > 0 ? 'partial' : 'success';

            if (! $options['dry_run']) {
                $this->logger->record(
                    request: $request,
                    endpoint: 'sync-rombel',
                    status: $status,
                    metrics: array_merge($result, [
                        'summary' => [
                            'mapel_created'     => $result['mapel_created'],
                            'pengajaran_synced' => $result['pengajaran_synced'],
                            'error_details'     => $result['error_details'],
                        ],
                    ]),
                    durationMs: $durationMs
                );
            }

            return response()->json([
                'status'      => 'ok',
                'message'     => $options['dry_run'] ? 'Preview (dry-run) rombel selesai.' : 'Sinkronisasi rombongan belajar & pembelajaran selesai.',
                'server_time' => time(),
                'data'        => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleSyncException($request, 'sync-rombel', $startedAt, $e);
        }
    }

    /**
     * POST /api/v1/dapodik-bridge/sync-siswa
     */
    public function syncSiswa(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $items = $request->input('items');

        if (! is_array($items)) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'VALIDATION_ERROR',
                'message'     => 'Field items (array peserta didik) wajib disertakan.',
                'server_time' => time(),
            ], 422);
        }

        $semesterId = $request->filled('semester_id') ? (string) $request->input('semester_id') : null;
        $allActiveIds = is_array($request->input('all_active_dapodik_ids'))
            ? $request->input('all_active_dapodik_ids')
            : null;
        $options = $this->extractSyncOptions($request);

        try {
            $result = $this->siswaSync->sync($items, $semesterId, $allActiveIds, $options);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $hasIssues = ($result['errors'] ?? 0) > 0 || ($result['conflicts'] ?? 0) > 0;
            $status = $hasIssues ? 'partial' : 'success';

            if (! $options['dry_run']) {
                $this->logger->record(
                    request: $request,
                    endpoint: 'sync-siswa',
                    status: $status,
                    metrics: array_merge($result, [
                        'summary' => [
                            'review_mode'            => $options['review_mode'],
                            'queued_for_review'      => $result['queued_for_review'] ?? 0,
                            'nisn_updated_count'     => count($result['nisn_updated']),
                            'missing_students_count' => count($result['missing_students']),
                            'error_details'          => $result['error_details'],
                        ],
                    ]),
                    durationMs: $durationMs
                );
            }

            return response()->json([
                'status'      => 'ok',
                'message'     => $options['dry_run'] ? 'Preview (dry-run) peserta didik selesai.' : 'Sinkronisasi peserta didik selesai.',
                'server_time' => time(),
                'data'        => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleSyncException($request, 'sync-siswa', $startedAt, $e);
        }
    }

    /**
     * POST /api/v1/dapodik-bridge/sync-ekskul
     * Sinkronisasi Rombel Ekstrakurikuler (jenis_rombel == 51) + pembina + anggota siswa.
     */
    public function syncEkskul(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $items = $request->input('items');

        if (! is_array($items)) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'VALIDATION_ERROR',
                'message'     => 'Field items (array ekstrakurikuler) wajib disertakan.',
                'server_time' => time(),
            ], 422);
        }

        $semesterId = $request->filled('semester_id') ? (string) $request->input('semester_id') : null;
        $options = $this->extractSyncOptions($request);

        try {
            $result = $this->ekskulSync->sync($items, $semesterId, $options);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = ($result['errors'] ?? 0) > 0 ? 'partial' : 'success';

            if (! $options['dry_run']) {
                $this->logger->record(
                    request: $request,
                    endpoint: 'sync-ekskul',
                    status: $status,
                    metrics: array_merge($result, [
                        'summary' => [
                            'pembina_synced' => $result['pembina_synced'],
                            'anggota_synced' => $result['anggota_synced'],
                            'error_details'  => $result['error_details'],
                        ],
                    ]),
                    durationMs: $durationMs
                );
            }

            return response()->json([
                'status'      => 'ok',
                'message'     => $options['dry_run'] ? 'Preview (dry-run) ekstrakurikuler selesai.' : 'Sinkronisasi ekstrakurikuler selesai.',
                'server_time' => time(),
                'data'        => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleSyncException($request, 'sync-ekskul', $startedAt, $e);
        }
    }

    /**
     * POST /api/v1/dapodik-bridge/sync-guru-wali
     * Sinkronisasi Rombel Wali / Guru Wali (jenis_rombel == 18) + anggota siswa binaan.
     */
    public function syncGuruWali(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $items = $request->input('items');

        if (! is_array($items)) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'VALIDATION_ERROR',
                'message'     => 'Field items (array rombel guru wali) wajib disertakan.',
                'server_time' => time(),
            ], 422);
        }

        $semesterId = $request->filled('semester_id') ? (string) $request->input('semester_id') : null;
        $options = $this->extractSyncOptions($request);

        try {
            $result = $this->guruWaliSync->sync($items, $semesterId, $options);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = ($result['errors'] ?? 0) > 0 ? 'partial' : 'success';

            if (! $options['dry_run']) {
                $this->logger->record(
                    request: $request,
                    endpoint: 'sync-guru-wali',
                    status: $status,
                    metrics: array_merge($result, [
                        'summary' => [
                            'anggota_synced' => $result['anggota_synced'],
                            'error_details'  => $result['error_details'],
                        ],
                    ]),
                    durationMs: $durationMs
                );
            }

            return response()->json([
                'status'      => 'ok',
                'message'     => $options['dry_run'] ? 'Preview (dry-run) guru wali selesai.' : 'Sinkronisasi guru wali selesai.',
                'server_time' => time(),
                'data'        => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleSyncException($request, 'sync-guru-wali', $startedAt, $e);
        }
    }

    /**
     * POST /api/v1/dapodik-bridge/sync-nilai-rapor
     * Sinkronisasi nilai akhir rapor + deskripsi mapel dari e-Rapor lokal (multi-semester).
     */
    public function syncNilaiRapor(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $items = $request->input('items');

        if (! is_array($items)) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'VALIDATION_ERROR',
                'message'     => 'Field items (array nilai rapor) wajib disertakan.',
                'server_time' => time(),
            ], 422);
        }

        $semesterId = $request->filled('semester_id') ? (string) $request->input('semester_id') : null;
        $mapelDict = is_array($request->input('mapels')) ? $request->input('mapels') : [];
        $options = $this->extractSyncOptions($request);

        try {
            $result = $this->nilaiRaporSync->sync($items, $semesterId, $mapelDict, $options);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = ($result['errors'] ?? 0) > 0 ? 'partial' : 'success';

            if (! $options['dry_run']) {
                $this->logger->record(
                    request: $request,
                    endpoint: 'sync-nilai-rapor',
                    status: $status,
                    metrics: array_merge($result, [
                        'summary' => [
                            'semester_id'   => $semesterId,
                            'mapel_created' => $result['mapel_created'],
                            'error_details' => $result['error_details'],
                        ],
                    ]),
                    durationMs: $durationMs
                );
            }

            return response()->json([
                'status'      => 'ok',
                'message'     => $options['dry_run'] ? 'Preview (dry-run) nilai rapor selesai.' : 'Sinkronisasi nilai rapor selesai.',
                'server_time' => time(),
                'data'        => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleSyncException($request, 'sync-nilai-rapor', $startedAt, $e);
        }
    }

    /**
     * POST /api/v1/dapodik-bridge/update-alamat
     */
    public function updateAlamat(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $items = $request->input('items');

        if (! is_array($items)) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'VALIDATION_ERROR',
                'message'     => 'Field items (array alamat siswa) wajib disertakan.',
                'server_time' => time(),
            ], 422);
        }

        try {
            $result = $this->alamatSync->sync($items);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = ($result['errors'] ?? 0) > 0 ? 'partial' : 'success';

            $this->logger->record(
                request: $request,
                endpoint: 'update-alamat',
                status: $status,
                metrics: array_merge($result, [
                    'summary' => ['error_details' => $result['error_details']],
                ]),
                durationMs: $durationMs
            );

            return response()->json([
                'status'      => 'ok',
                'message'     => 'Pembaruan alamat lengkap siswa selesai.',
                'server_time' => time(),
                'data'        => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleSyncException($request, 'update-alamat', $startedAt, $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function extractSyncOptions(Request $request): array
    {
        return [
            'dry_run'           => (bool) $request->boolean('dry_run', false),
            'review_mode'       => (bool) $request->boolean('review_mode', false),
            'overwrite_address' => (bool) $request->boolean('overwrite_address', false),
            'overwrite_phone'   => $request->has('overwrite_phone') ? (bool) $request->boolean('overwrite_phone') : true,
            'batch_id'          => $request->filled('batch_id') ? (string) $request->input('batch_id') : null,
        ];
    }

    private function handleSyncException(
        Request $request,
        string $endpoint,
        float $startedAt,
        \Throwable $e
    ): JsonResponse {
        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        $this->logger->record(
            request: $request,
            endpoint: $endpoint,
            status: 'failed',
            metrics: ['errors' => 1],
            durationMs: $durationMs,
            errorMessage: $e->getMessage(),
            updateLastSync: false
        );

        return response()->json([
            'status'      => 'error',
            'code'        => 'SYNC_FAILED',
            'message'     => "Gagal memproses {$endpoint}: {$e->getMessage()}",
            'server_time' => time(),
        ], 500);
    }
}
