<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerPertemuan;
use App\Models\EkstrakurikulerPresensi;
use App\Models\Guru;
use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuruEkstrakurikulerController extends Controller
{
    protected function resolveUser(Request $request): ?User
    {
        $user = auth('sanctum')->user() ?? $request->user();
        return $user instanceof User ? $user : null;
    }

    protected function getActiveAcademicYear(): ?TahunAjaran
    {
        return TahunAjaran::where('status', 'aktif')
            ->orderBy('start_year', 'desc')
            ->first()
            ?: TahunAjaran::orderBy('start_year', 'desc')->first();
    }

    protected function isAdminUser(User $user): bool
    {
        return (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || $user->hasAnyRole([
                'super_admin',
                'admin_presensi',
                'admin_presensi_editor',
                'admin_akademik_editor',
            ]);
    }

    protected function getAccessibleEkskuls(User $user, ?string $academicYearId)
    {
        if (!$academicYearId) {
            return collect();
        }

        $query = Ekstrakurikuler::aktif()
            ->where('academic_year_id', $academicYearId)
            ->withCount(['anggotaAktif', 'pertemuans'])
            ->with(['pembinas:id,name'])
            ->orderBy('nama_ekskul');

        if (!$this->isAdminUser($user)) {
            $teacher = $user->teacher ?: Guru::where('user_id', $user->id)->first();
            if (!$teacher) {
                return collect();
            }
            $query->whereHas('pembinas', fn ($q) => $q->where('teachers.id', $teacher->id));
        }

        return $query->get();
    }

    protected function authorizeEkskul(User $user, Ekstrakurikuler $ekskul): bool
    {
        if ($this->isAdminUser($user)) {
            return true;
        }
        $teacher = $user->teacher ?: Guru::where('user_id', $user->id)->first();
        if (!$teacher) {
            return false;
        }

        return $ekskul->pembinas()->where('teachers.id', $teacher->id)->exists();
    }

    /**
     * GET /api/v1/guru/ekstrakurikuler/dashboard
     * Daftar ekstrakurikuler binaan pembina + daftar pertemuan dan statistik ringkas.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $sekolah = PengaturanSekolah::current();
        if (!(bool) ($sekolah?->enable_ekstrakurikuler ?? true)) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur Presensi Ekstrakurikuler sedang dinonaktifkan oleh sekolah.',
            ], 403);
        }

        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $activeYear = $this->getActiveAcademicYear();
        $ekskuls = $this->getAccessibleEkskuls($user, $activeYear?->id);

        if ($ekskuls->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Anda belum ditugaskan sebagai pembina ekstrakurikuler aktif.',
                'data'    => [
                    'academic_year'      => $activeYear ? ['id' => $activeYear->id, 'name' => $activeYear->name] : null,
                    'ekskuls'            => [],
                    'selected_ekskul_id' => null,
                    'pertemuans'         => [],
                ],
            ]);
        }

        $requestedEkskulId = $request->query('ekskul_id');
        $selectedEkskul = $ekskuls->firstWhere('id', $requestedEkskulId) ?? $ekskuls->first();
        $totalAnggota = (int) ($selectedEkskul->anggota_aktif_count ?? 0);

        $pertemuans = EkstrakurikulerPertemuan::where('ekstrakurikuler_id', $selectedEkskul->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('pertemuan_ke')
            ->limit(40)
            ->get();

        $pertemuanIds = $pertemuans->pluck('id')->all();
        $presensiGrouped = !empty($pertemuanIds)
            ? EkstrakurikulerPresensi::whereIn('pertemuan_id', $pertemuanIds)
                ->get()
                ->groupBy('pertemuan_id')
            : collect();

        $pertemuanRows = $pertemuans->map(function (EkstrakurikulerPertemuan $pt) use ($presensiGrouped, $totalAnggota) {
            $recs = $presensiGrouped->get($pt->id, collect());
            $hadir = $recs->where('status', 'hadir')->count();
            $izin = $recs->where('status', 'izin')->count();
            $sakit = $recs->where('status', 'sakit')->count();
            $alpa = $recs->where('status', 'alpa')->count();
            $belum = max(0, $totalAnggota - ($hadir + $izin + $sakit + $alpa));

            return [
                'id'              => (string) $pt->id,
                'ekskul_id'       => (string) $pt->ekstrakurikuler_id,
                'pertemuan_ke'    => (int) $pt->pertemuan_ke,
                'tanggal'         => $pt->tanggal?->format('Y-m-d'),
                'tanggal_label'   => $pt->tanggal ? $pt->tanggal->locale('id')->translatedFormat('l, d M Y') : '-',
                'judul_kegiatan'  => $pt->judul_kegiatan,
                'catatan_pembina' => $pt->catatan_pembina,
                'status_sesi'     => $pt->status_sesi ?? 'aktif',
                'stats'           => [
                    'hadir' => $hadir,
                    'izin'  => $izin,
                    'sakit' => $sakit,
                    'alpa'  => $alpa,
                    'belum' => $belum,
                    'total' => $totalAnggota,
                ],
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'academic_year'      => $activeYear ? ['id' => $activeYear->id, 'name' => $activeYear->name] : null,
                'selected_ekskul_id' => (string) $selectedEkskul->id,
                'ekskuls'            => $ekskuls->map(fn (Ekstrakurikuler $e) => [
                    'id'              => (string) $e->id,
                    'nama_ekskul'     => $e->nama_ekskul,
                    'keterangan'      => $e->keterangan,
                    'anggota_count'   => (int) ($e->anggota_aktif_count ?? 0),
                    'pertemuan_count' => (int) ($e->pertemuans_count ?? 0),
                    'pembina_names'   => $e->pembinas->pluck('name')->values()->all(),
                ])->values(),
                'pertemuans'         => $pertemuanRows,
            ],
        ]);
    }

    /**
     * POST /api/v1/guru/ekstrakurikuler/pertemuan
     * Buat sesi pertemuan baru (atau buka sesi pada tanggal yang sama jika sudah ada).
     */
    public function createPertemuan(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $validated = $request->validate([
            'ekskul_id'       => 'required|string|exists:ekstrakurikulers,id',
            'tanggal'         => 'nullable|date',
            'judul_kegiatan'  => 'nullable|string|max:200',
            'catatan_pembina' => 'nullable|string|max:1000',
        ]);

        $ekskul = Ekstrakurikuler::findOrFail($validated['ekskul_id']);
        if (!$this->authorizeEkskul($user, $ekskul)) {
            return response()->json(['success' => false, 'message' => 'Anda bukan pembina ekstrakurikuler ini.'], 403);
        }

        $tanggal = $validated['tanggal'] ?? Carbon::now('Asia/Jakarta')->toDateString();
        $pertemuan = EkstrakurikulerPertemuan::findOrCreateForDate(
            $ekskul,
            $tanggal,
            $user,
            $validated['judul_kegiatan'] ?? null
        );

        if (!empty($validated['catatan_pembina'])) {
            $pertemuan->update(['catatan_pembina' => trim((string) $validated['catatan_pembina'])]);
        }

        return response()->json([
            'success' => true,
            'message' => "Sesi Pertemuan ke-{$pertemuan->pertemuan_ke} siap diisi.",
            'data'    => [
                'id'              => (string) $pertemuan->id,
                'ekskul_id'       => (string) $pertemuan->ekstrakurikuler_id,
                'pertemuan_ke'    => (int) $pertemuan->pertemuan_ke,
                'tanggal'         => $pertemuan->tanggal?->format('Y-m-d'),
                'tanggal_label'   => $pertemuan->tanggal ? $pertemuan->tanggal->locale('id')->translatedFormat('l, d M Y') : '-',
                'judul_kegiatan'  => $pertemuan->judul_kegiatan,
                'catatan_pembina' => $pertemuan->catatan_pembina,
                'status_sesi'     => $pertemuan->status_sesi ?? 'aktif',
            ],
        ]);
    }

    /**
     * GET /api/v1/guru/ekstrakurikuler/pertemuan/{pertemuanId}
     * Detail pertemuan + daftar anggota aktif beserta status presensinya.
     */
    public function showPertemuan(Request $request, string $pertemuanId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $pertemuan = EkstrakurikulerPertemuan::with('ekstrakurikuler')->find($pertemuanId);
        if (!$pertemuan || !$pertemuan->ekstrakurikuler) {
            return response()->json(['success' => false, 'message' => 'Pertemuan tidak ditemukan.'], 404);
        }

        $ekskul = $pertemuan->ekstrakurikuler;
        if (!$this->authorizeEkskul($user, $ekskul)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak mengakses ekstrakurikuler ini.'], 403);
        }

        $members = $ekskul->anggotaAktif()
            ->with(['siswa.enrollmentAktif.kelas'])
            ->get()
            ->sortBy(fn ($m) => $m->siswa?->name ?? '')
            ->values();

        $existing = EkstrakurikulerPresensi::where('pertemuan_id', $pertemuan->id)
            ->get()
            ->keyBy('student_id');

        $students = $members->map(function ($m) use ($existing) {
            $st = $m->siswa;
            if (!$st) {
                return null;
            }
            $rec = $existing->get($st->id);
            return [
                'student_id'      => (string) $st->id,
                'name'            => $st->name,
                'nisn'            => $st->nisn ?? '-',
                'class_name'      => $st->enrollmentAktif?->kelas?->name ?? '-',
                'status'          => $rec?->status ?? '',
                'scan_time'       => $rec?->scan_time ? substr((string) $rec->scan_time, 0, 5) : null,
                'is_manual_input' => $rec ? (bool) $rec->is_manual_input : true,
                'keterangan'      => $rec?->keterangan ?? '',
            ];
        })->filter()->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'pertemuan' => [
                    'id'              => (string) $pertemuan->id,
                    'ekskul_id'       => (string) $ekskul->id,
                    'nama_ekskul'     => $ekskul->nama_ekskul,
                    'pertemuan_ke'    => (int) $pertemuan->pertemuan_ke,
                    'tanggal'         => $pertemuan->tanggal?->format('Y-m-d'),
                    'tanggal_label'   => $pertemuan->tanggal ? $pertemuan->tanggal->locale('id')->translatedFormat('l, d M Y') : '-',
                    'judul_kegiatan'  => $pertemuan->judul_kegiatan,
                    'catatan_pembina' => $pertemuan->catatan_pembina,
                    'status_sesi'     => $pertemuan->status_sesi ?? 'aktif',
                ],
                'students'  => $students,
            ],
        ]);
    }

    /**
     * POST /api/v1/guru/ekstrakurikuler/pertemuan/{pertemuanId}/presensi
     * Simpan jurnal kegiatan + status presensi seluruh anggota pada pertemuan ini.
     */
    public function savePresensi(Request $request, string $pertemuanId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $pertemuan = EkstrakurikulerPertemuan::with('ekstrakurikuler')->find($pertemuanId);
        if (!$pertemuan || !$pertemuan->ekstrakurikuler) {
            return response()->json(['success' => false, 'message' => 'Pertemuan tidak ditemukan.'], 404);
        }

        $ekskul = $pertemuan->ekstrakurikuler;
        if (!$this->authorizeEkskul($user, $ekskul)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak menyimpan presensi ekstrakurikuler ini.'], 403);
        }

        $validated = $request->validate([
            'judul_kegiatan'        => 'nullable|string|max:200',
            'catatan_pembina'       => 'nullable|string|max:1000',
            'status_sesi'           => 'nullable|in:aktif,selesai',
            'students'              => 'required|array',
            'students.*.student_id' => 'required|string',
            'students.*.status'     => 'nullable|string',
            'students.*.keterangan' => 'nullable|string|max:255',
        ]);

        $teacher = $user->teacher ?: Guru::where('user_id', $user->id)->first();
        $isGuru = $teacher !== null;
        $actor = $isGuru ? $teacher : $user;
        $now = Carbon::now('Asia/Jakarta');
        $savedCount = 0;

        DB::transaction(function () use ($pertemuan, $ekskul, $validated, $user, $isGuru, $actor, $now, &$savedCount) {
            $pertemuan->update([
                'judul_kegiatan'  => isset($validated['judul_kegiatan']) ? (trim((string) $validated['judul_kegiatan']) ?: null) : $pertemuan->judul_kegiatan,
                'catatan_pembina' => isset($validated['catatan_pembina']) ? (trim((string) $validated['catatan_pembina']) ?: null) : $pertemuan->catatan_pembina,
                'status_sesi'     => $validated['status_sesi'] ?? ($pertemuan->status_sesi ?? 'aktif'),
            ]);

            foreach ($validated['students'] as $row) {
                $status = strtolower(trim((string) ($row['status'] ?? '')));
                if (!in_array($status, ['hadir', 'izin', 'sakit', 'alpa'], true)) {
                    continue;
                }

                $studentId = (string) $row['student_id'];
                $ket = trim((string) ($row['keterangan'] ?? ''));

                $existing = EkstrakurikulerPresensi::where('pertemuan_id', $pertemuan->id)
                    ->where('student_id', $studentId)
                    ->first();

                $isKioskKeep = $existing
                    && $existing->is_manual_input === false
                    && $existing->status === $status
                    && ($existing->keterangan ?? '') === $ket;

                if ($isKioskKeep) {
                    $savedCount++;
                    continue;
                }

                EkstrakurikulerPresensi::updateOrCreate(
                    [
                        'pertemuan_id' => $pertemuan->id,
                        'student_id'   => $studentId,
                    ],
                    [
                        'ekstrakurikuler_id'   => $ekskul->id,
                        'status'               => $status,
                        'scan_time'            => ($status === 'hadir')
                            ? ($existing?->scan_time ?: $now->format('H:i:s'))
                            : null,
                        'is_manual_input'      => true,
                        'manual_input_by_id'   => $actor?->id,
                        'manual_input_by_type' => $isGuru ? Guru::class : User::class,
                        'manual_input_at'      => $now,
                        'manual_input_user_id' => $user->id,
                        'keterangan'           => $ket !== '' ? $ket : 'Input Manual Pembina',
                    ]
                );
                $savedCount++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Presensi & jurnal Pertemuan ke-{$pertemuan->pertemuan_ke} ({$savedCount} siswa) berhasil disimpan.",
            'data'    => [
                'saved_count' => $savedCount,
            ],
        ]);
    }

    /**
     * DELETE /api/v1/guru/ekstrakurikuler/pertemuan/{pertemuanId}
     */
    public function deletePertemuan(Request $request, string $pertemuanId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $pertemuan = EkstrakurikulerPertemuan::with('ekstrakurikuler')->find($pertemuanId);
        if (!$pertemuan || !$pertemuan->ekstrakurikuler) {
            return response()->json(['success' => false, 'message' => 'Pertemuan tidak ditemukan.'], 404);
        }

        if (!$this->authorizeEkskul($user, $pertemuan->ekstrakurikuler)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak menghapus pertemuan ini.'], 403);
        }

        $pertemuan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sesi pertemuan berhasil dihapus.',
        ]);
    }
}
