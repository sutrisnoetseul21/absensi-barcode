<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Exports\RekapSholatDhuhaHarianExport;
use App\Http\Controllers\Controller;
use App\Models\EnrollmentSiswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PengaturanSekolah;
use App\Models\Presensi;
use App\Models\PresensiNotificationSetting;
use App\Models\PresensiSholatDhuha;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\PresensiSholatDhuhaService;
use App\Services\WhatsAppGatewayService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class GuruSholatDhuhaController extends Controller
{
    protected function resolveUser(Request $request): ?User
    {
        try {
            $sanctumUser = auth('sanctum')->user();
            if ($sanctumUser instanceof User) {
                return $sanctumUser;
            }
        } catch (\Throwable) {
            // Abaikan jika sanctum token tidak tersedia
        }

        $bearer = $request->bearerToken();
        if (! empty($bearer) && ! str_contains($bearer, '|')) {
            $decoded = base64_decode($bearer, true);
            if ($decoded && str_contains($decoded, '|')) {
                $parts = explode('|', $decoded);
                if (! empty($parts[0])) {
                    $user = User::find($parts[0]);
                    if ($user) {
                        return $user;
                    }
                }
            }
        }

        $identifier = trim((string) ($request->header('X-User-Identifier') ?: $request->input('identifier', '')));
        if ($identifier !== '') {
            $guru = Guru::where('nip', $identifier)->orWhere('name', $identifier)->first();
            if ($guru) {
                $user = $guru->user_id ? User::find($guru->user_id) : User::where('teacher_id', $guru->id)->first();
                if ($user) {
                    return $user;
                }
            }

            $user = User::where('email', $identifier)
                ->orWhere('name', $identifier)
                ->orWhere('email', 'like', $identifier . '@%')
                ->first();
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    protected function isSholatDhuhaEnabled(): bool
    {
        return (bool) (PengaturanSekolah::current()?->enable_sholat_dhuha ?? false);
    }

    protected function getActiveAcademicYear(): ?TahunAjaran
    {
        $settings = PengaturanSekolah::current();

        return TahunAjaran::where('status', 'aktif')->first()
            ?? ($settings?->academic_year_id_active ? TahunAjaran::find($settings->academic_year_id_active) : null)
            ?? TahunAjaran::orderBy('start_year', 'desc')->first();
    }

    protected function resolveClassesForUser(User $user, string $academicYearId)
    {
        $isAdmin = $user->isSuperAdmin() || $user->hasAnyRole(['super_admin', 'admin_presensi']) || $user->can('portal_guru:akses_semua_kelas');
        if ($isAdmin) {
            return Kelas::whereHas('kelasAjarans', fn ($q) => $q->where('academic_year_id', $academicYearId))
                ->orderBy('name')
                ->get();
        }

        $teacher = $user->teacher;
        return Kelas::where(function ($q) use ($teacher, $academicYearId) {
            $q->whereHas('kelasAjarans', fn ($sub) => $sub->where('academic_year_id', $academicYearId)->where('teacher_id', $teacher?->id))
              ->orWhereHas('guruKelasPantau', fn ($sub) => $sub->where('academic_year_id', $academicYearId)->where('teacher_id', $teacher?->id));
        })->orderBy('name')->get();
    }

    protected function getDefaultKoordinator(): ?Guru
    {
        $mapelPaiIds = MataPelajaran::where('nama_mapel', 'like', '%Agama Islam%')
            ->orWhere('kode_mapel', 'PAIBP')
            ->pluck('id');

        $paiTeacherId = Pengajaran::whereIn('mata_pelajaran_id', $mapelPaiIds)->value('teacher_id');

        return $paiTeacherId ? Guru::find($paiTeacherId) : Guru::orderBy('name')->first();
    }

    public function dashboard(Request $request): JsonResponse
    {
        if (! $this->isSholatDhuhaEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur Presensi Sholat Dhuha sedang dinonaktifkan.',
            ], 403);
        }

        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $activeYear = $this->getActiveAcademicYear();
        if (! $activeYear) {
            return response()->json(['success' => false, 'message' => 'Tahun ajaran aktif tidak ditemukan.'], 404);
        }

        $classes = $this->resolveClassesForUser($user, $activeYear->id);
        $selectedClassId = $request->input('class_id') ?: $classes->first()?->id;
        $monthYear = $request->input('month_year') ?: Carbon::now('Asia/Jakarta')->format('m-Y');
        $parts = explode('-', $monthYear);
        $month = str_pad($parts[0] ?? date('m'), 2, '0', STR_PAD_LEFT);
        $year = (int) ($parts[1] ?? date('Y'));
        $dailyDate = $request->input('date') ?: Carbon::today('Asia/Jakarta')->toDateString();

        $service = app(PresensiSholatDhuhaService::class);
        $matrix = $selectedClassId
            ? $service->getMonthlyMatrixData($activeYear->id, $selectedClassId, $month, $year)
            : ['students' => collect(), 'monthlyStats' => [], 'classMonthlyStats' => [], 'todayStats' => [], 'todayAttendances' => [], 'daysInMonth' => 0];

        $isNotifActive = (bool) (PresensiNotificationSetting::where('status_presensi', 'sholat_dhuha')->value('is_active') ?? false);
        $settings = PengaturanSekolah::current();

        return response()->json([
            'success' => true,
            'message' => 'Dashboard Sholat Dhuha berhasil dimuat.',
            'data'    => [
                'enable_sholat_dhuha'     => true,
                'sholat_dhuha_days'       => $settings?->getSholatDhuhaDaysNormalized() ?? [],
                'sholat_dhuha_day_labels' => $settings?->getSholatDhuhaDayLabels() ?? [],
                'sholat_dhuha_sync_time'  => substr((string) ($settings?->sholat_dhuha_sync_time ?? '09:00:00'), 0, 5),
                'is_notif_dhuha_active'   => $isNotifActive,
                'academic_year'           => ['id' => $activeYear->id, 'name' => $activeYear->name],
                'selected_class_id'       => $selectedClassId,
                'selected_month_year'     => "{$month}-{$year}",
                'daily_date'              => $dailyDate,
                'is_hari_sholat_dhuha'    => $service->isHariSholatDhuha(Carbon::parse($dailyDate, 'Asia/Jakarta'), $selectedClassId),
                'classes'                 => $classes->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
                'days_in_month'           => $matrix['daysInMonth'] ?? 0,
                'class_monthly_stats'     => $matrix['classMonthlyStats'] ?? [],
                'today_stats'             => $matrix['todayStats'] ?? [],
                'students'                => collect($matrix['students'] ?? [])->map(function ($st) use ($matrix) {
                    $mStat = $matrix['monthlyStats'][$st->id] ?? [];
                    $tAtt = $matrix['todayAttendances'][$st->id] ?? ['status' => 'belum', 'keterangan' => null];
                    return [
                        'id'            => $st->id,
                        'name'          => $st->name,
                        'nisn'          => $st->nisn,
                        'gender'        => $st->gender,
                        'religion'      => $st->religion,
                        'is_non_muslim' => (bool) ($mStat['is_non_muslim'] ?? false),
                        'today_status'  => $tAtt['status'] ?? 'belum',
                        'keterangan'    => $tAtt['keterangan'] ?? null,
                        'monthly'       => [
                            'hadir'       => $mStat['hadir'] ?? 0,
                            'ijin'        => $mStat['ijin'] ?? 0,
                            'tidak_hadir' => $mStat['tidak_hadir'] ?? 0,
                            'persentase'  => $mStat['persentase'] ?? null,
                            'daily'       => (object) ($mStat['daily'] ?? []),
                        ],
                    ];
                })->values(),
            ],
        ]);
    }

    public function getManualInput(Request $request): JsonResponse
    {
        if (! $this->isSholatDhuhaEnabled()) {
            return response()->json(['success' => false, 'message' => 'Fitur Presensi Sholat Dhuha sedang dinonaktifkan.'], 403);
        }

        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $activeYear = $this->getActiveAcademicYear();
        $classId = $request->input('class_id');
        $date = $request->input('date') ?: Carbon::today('Asia/Jakarta')->toDateString();

        if (! $activeYear || ! $classId) {
            return response()->json(['success' => false, 'message' => 'Parameter class_id wajib diisi.'], 422);
        }

        $service = app(PresensiSholatDhuhaService::class);
        $dateObj = Carbon::parse($date, 'Asia/Jakarta');
        $isNonScheduled = ! $service->isHariSholatDhuha($dateObj, $classId);
        $notice = $service->getHolidayDescription($dateObj, $classId);

        $enrollments = EnrollmentSiswa::where('academic_year_id', $activeYear->id)
            ->where('class_id', $classId)
            ->where('status', 'aktif')
            ->with('siswa')
            ->get()
            ->sortBy(fn ($e) => $e->siswa?->name ?? '');

        $existing = PresensiSholatDhuha::where('academic_year_id', $activeYear->id)
            ->where('class_id', $classId)
            ->whereDate('date', $date)
            ->get()
            ->keyBy('student_id');

        $students = [];
        foreach ($enrollments as $enr) {
            $st = $enr->siswa;
            if (! $st) {
                continue;
            }
            $isNonMuslim = ! empty($st->religion) && strtolower(trim($st->religion)) !== 'islam';
            $rec = $existing->get($st->id);

            $status = $isNonMuslim ? 'non_muslim' : ($rec?->status ?? '');
            $ket = $isNonMuslim ? 'Non-Muslim' : ($rec?->keterangan ?? '');
            if ($rec && (str_contains((string) $ket, 'Halangan') || str_contains((string) $ket, 'Haid'))) {
                $status = 'haid';
            }

            $students[] = [
                'id'            => $st->id,
                'name'          => $st->name,
                'nisn'          => $st->nisn,
                'gender'        => $st->gender,
                'religion'      => $st->religion,
                'is_non_muslim' => $isNonMuslim,
                'status'        => $status,
                'keterangan'    => $ket,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'date'             => $date,
                'class_id'         => $classId,
                'is_non_scheduled' => $isNonScheduled,
                'notice'           => $notice,
                'scheduled_days'   => $service->getScheduledDayLabels(),
                'students'         => $students,
            ],
        ]);
    }

    public function saveManualInput(Request $request): JsonResponse
    {
        if (! $this->isSholatDhuhaEnabled()) {
            return response()->json(['success' => false, 'message' => 'Fitur Presensi Sholat Dhuha sedang dinonaktifkan.'], 403);
        }

        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $activeYear = $this->getActiveAcademicYear();
        $classId = $request->input('class_id');
        $date = $request->input('date') ?: Carbon::today('Asia/Jakarta')->toDateString();
        $items = $request->input('students', []);

        if (! $activeYear || ! $classId || ! is_array($items)) {
            return response()->json(['success' => false, 'message' => 'Data input tidak lengkap.'], 422);
        }

        $service = app(PresensiSholatDhuhaService::class);
        $dateObj = Carbon::parse($date, 'Asia/Jakarta');
        $isNonScheduled = ! $service->isHariSholatDhuha($dateObj, $classId);
        $notice = $service->getHolidayDescription($dateObj, $classId);

        $enrollmentMap = EnrollmentSiswa::where('class_id', $classId)
            ->where('academic_year_id', $activeYear->id)
            ->where('status', 'aktif')
            ->pluck('id', 'student_id')
            ->toArray();

        $teacherId = $user->teacher?->id;
        $savedCount = 0;

        foreach ($items as $row) {
            $studentId = $row['id'] ?? $row['student_id'] ?? null;
            $rawStatus = $row['status'] ?? '';
            if (! $studentId || empty($rawStatus) || $rawStatus === 'non_muslim') {
                continue;
            }

            $isHalangan = ($rawStatus === 'haid') || ! empty($row['is_halangan']);
            $dbStatus = $rawStatus === 'haid' ? 'ijin' : $rawStatus;
            if (! in_array($dbStatus, ['hadir', 'ijin', 'tidak_hadir', 'libur'], true)) {
                continue;
            }

            PresensiSholatDhuha::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'date'       => $date,
                ],
                [
                    'academic_year_id'    => $activeYear->id,
                    'class_id'            => $classId,
                    'enrollment_id'       => $enrollmentMap[$studentId] ?? null,
                    'status'              => $dbStatus,
                    'keterangan'          => trim((string) ($row['keterangan'] ?? '')) ?: ($isHalangan ? 'Halangan / Haid' : null),
                    'input_by_teacher_id' => $teacherId,
                ]
            );
            $savedCount++;
        }

        return response()->json([
            'success' => true,
            'message' => $isNonScheduled
                ? "{$savedCount} data Sholat Dhuha berhasil disimpan di luar jadwal rutin ({$notice})."
                : "{$savedCount} data Sholat Dhuha berhasil disimpan.",
            'data'    => [
                'saved_count'      => $savedCount,
                'date'             => $date,
                'is_non_scheduled' => $isNonScheduled,
                'notice'           => $notice,
            ],
        ]);
    }

    public function syncFromMorning(Request $request): JsonResponse
    {
        if (! $this->isSholatDhuhaEnabled()) {
            return response()->json(['success' => false, 'message' => 'Fitur Presensi Sholat Dhuha sedang dinonaktifkan.'], 403);
        }

        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $date = $request->input('date') ?: Carbon::today('Asia/Jakarta')->toDateString();
        $result = app(PresensiSholatDhuhaService::class)->syncAllClassesFromMorning($date, $user->teacher?->id);

        return response()->json([
            'success' => ($result['status'] ?? '') === 'success',
            'message' => $result['message'] ?? 'Sinkronisasi selesai.',
            'data'    => $result,
        ]);
    }

    public function sendWaDirect(Request $request): JsonResponse
    {
        if (! $this->isSholatDhuhaEnabled()) {
            return response()->json(['success' => false, 'message' => 'Fitur Presensi Sholat Dhuha sedang dinonaktifkan.'], 403);
        }

        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $notifSetting = PresensiNotificationSetting::where('status_presensi', 'sholat_dhuha')->first();
        if (! $notifSetting || ! $notifSetting->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Notifikasi WA Gateway Sholat Dhuha sedang dinonaktifkan.',
            ], 422);
        }

        $studentId = (string) $request->input('student_id', '');
        $phone = preg_replace('/[^0-9]/', '', (string) $request->input('phone', ''));
        $message = trim((string) $request->input('message', ''));

        if ($phone === '' || $message === '') {
            return response()->json(['success' => false, 'message' => 'Nomor telepon dan pesan wajib diisi.'], 422);
        }

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        }

        $sent = app(WhatsAppGatewayService::class)->sendMessage(
            toNumber: $phone,
            message: $message,
            relatedType: 'presensi_sholat_dhuha',
            relatedId: $studentId,
            recipientType: 'ortu',
            logId: null,
            ignoreDelay: true
        );

        return response()->json([
            'success' => $sent,
            'message' => $sent ? "Pesan WhatsApp berhasil dikirim ke {$phone}." : 'Gagal mengirim pesan via gateway WhatsApp.',
        ], $sent ? 200 : 500);
    }

    public function exportReport(Request $request)
    {
        if (! $this->isSholatDhuhaEnabled()) {
            return response()->json(['success' => false, 'message' => 'Fitur Presensi Sholat Dhuha sedang dinonaktifkan.'], 403);
        }

        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $activeYear = $this->getActiveAcademicYear();
        if (! $activeYear) {
            return response()->json(['success' => false, 'message' => 'Tahun ajaran aktif tidak ditemukan.'], 404);
        }

        $type = $request->input('type', 'rekap_harian_pdf');
        $date = $request->input('date') ?: Carbon::today('Asia/Jakarta')->toDateString();
        $safeDate = str_replace('-', '_', $date);
        $service = app(PresensiSholatDhuhaService::class);
        $sekolah = PengaturanSekolah::current();
        $koordinator = $this->getDefaultKoordinator();

        if ($type === 'excel') {
            $summary = $service->getDailySchoolSummaryData($activeYear->id, $date);
            return Excel::download(
                new RekapSholatDhuhaHarianExport(
                    $date,
                    $activeYear->id,
                    $summary['stats'],
                    $summary['classesSummary'],
                    $summary['unattendedStudents'],
                    $summary['allStudents'],
                    $koordinator
                ),
                "Rekap_Sholat_Dhuha_Harian_{$safeDate}.xlsx"
            );
        }

        $summary = $service->getDailySchoolSummaryData($activeYear->id, $date);
        $view = $type === 'rekap_kelas_pdf'
            ? 'pdf.laporan-sholat-dhuha-rekap-per-kelas'
            : 'pdf.laporan-sholat-dhuha-rekap-harian';

        $pdf = Pdf::loadView($view, [
            'stats'                 => $summary['stats'],
            'classesSummary'        => $summary['classesSummary'],
            'gradeGroups'           => $summary['gradeGroups'] ?? [],
            'sekolah'               => $sekolah,
            'koordinator'           => $koordinator,
            'tahunAjaran'           => $summary['academic_year'],
            'selectedDateFormatted' => $summary['date_formatted'],
            'date'                  => $date,
            'isHoliday'             => $summary['is_holiday'],
            'holidayDesc'           => $summary['holiday_desc'],
            'scheduledDays'         => $summary['scheduled_days'] ?? [],
            'unattendedStudents'    => $summary['unattendedStudents'],
            'allStudents'           => $summary['allStudents'],
            'generatedAt'           => now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y H:i') . ' WIB',
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(fn () => print($pdf->output()), "Rekap_Sholat_Dhuha_{$safeDate}.pdf");
    }
}
