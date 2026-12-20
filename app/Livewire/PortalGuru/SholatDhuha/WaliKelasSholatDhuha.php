<?php

namespace App\Livewire\PortalGuru\SholatDhuha;

use App\Exports\RekapSholatDhuhaHarianExport;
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
use App\Services\PresensiSholatDhuhaService;
use App\Services\WhatsAppGatewayService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.portal')]
class WaliKelasSholatDhuha extends Component
{
    public $classes = [];
    public $selectedClassId;
    public $selectedMonthYear;
    public $availableMonths = [];
    public $academicYears = [];
    public $selectedAcademicYearId;

    // Koordinator Sholat Dhuha
    public $selectedKoordinatorId;
    public $koordinators = [];

    public array $scheduledDays = [];
    public $students = [];
    public $monthlyStats = [];
    public $classMonthlyStats = [];
    public $todayStats = [];
    public $todayAttendances = [];
    public $daysInMonth = 0;
    public $todayDate;
    public $selectedDailyDate;

    // Modal Input Harian
    public bool $showInputModal = false;
    public $inputDate;
    public bool $isInputDateNonScheduled = false;
    public string $inputDateNotice = '';
    public array $inputStudents = [];
    public string $bulkStatus = '';

    // Modal Cetak Laporan
    public bool $showCetakModal = false;
    public string $cetakJenis = 'bulanan'; // 'bulanan' | 'semester'
    public string $cetakBulanYear = '';
    public string $cetakSemester = 'ganjil';

    public function mount(): void
    {
        abort_if(!(PengaturanSekolah::current()?->enable_sholat_dhuha ?? false), 403, 'Fitur Sholat Dhuha sedang dinonaktifkan.');

        $user = Auth::user();
        if (! $user || (! $user->isSuperAdmin() && ! $user->isWaliKelasAktif() && ! $user->hasAnyRole(['super_admin', 'admin_presensi']))) {
            abort(403, 'Akses ditolak: Menu ini khusus Wali Kelas dan Administrator.');
        }

        $this->academicYears = TahunAjaran::where('status', 'aktif')->orderBy('start_year', 'desc')->get();
        $activeYear = TahunAjaran::where('status', 'aktif')->first() ?? $this->academicYears->first();
        if ($activeYear) {
            $this->selectedAcademicYearId = $activeYear->id;
        }

        $this->selectedDailyDate = Carbon::today('Asia/Jakarta')->toDateString();
        $this->scheduledDays = app(PresensiSholatDhuhaService::class)->getScheduledDayLabels();

        $this->loadKoordinators();
        $this->loadClasses();
    }

    public function loadKoordinators(): void
    {
        $mapelPaiIds = MataPelajaran::where('nama_mapel', 'like', '%Agama Islam%')
            ->orWhere('kode_mapel', 'PAIBP')
            ->pluck('id');

        $paiTeacherIds = Pengajaran::whereIn('mata_pelajaran_id', $mapelPaiIds)
            ->distinct()
            ->pluck('teacher_id')
            ->filter()
            ->toArray();

        $pai = Guru::whereIn('id', $paiTeacherIds)->orderBy('name')->get(['id', 'name', 'nip']);
        $others = Guru::whereNotIn('id', $paiTeacherIds)->orderBy('name')->get(['id', 'name', 'nip']);

        $this->koordinators = [
            'pai'    => $pai->toArray(),
            'others' => $others->toArray(),
        ];

        if (! $this->selectedKoordinatorId) {
            $this->selectedKoordinatorId = $pai->first()?->id ?? $others->first()?->id ?? null;
        }
    }

    public function getSelectedKoordinator(): ?Guru
    {
        if ($this->selectedKoordinatorId) {
            $found = Guru::find($this->selectedKoordinatorId);
            if ($found) {
                return $found;
            }
        }

        $mapelPaiIds = MataPelajaran::where('nama_mapel', 'like', '%Agama Islam%')
            ->orWhere('kode_mapel', 'PAIBP')
            ->pluck('id');

        $paiTeacherId = Pengajaran::whereIn('mata_pelajaran_id', $mapelPaiIds)->value('teacher_id');

        return $paiTeacherId ? Guru::find($paiTeacherId) : Guru::orderBy('name')->first();
    }

    private function generateAvailableMonths(): void
    {
        $this->availableMonths = [];
        if (! $this->selectedAcademicYearId) {
            return;
        }

        $ay = TahunAjaran::find($this->selectedAcademicYearId);
        if ($ay) {
            $sy = $ay->start_year;
            $ey = $ay->end_year;

            $monthNames = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];

            for ($m = 7; $m <= 12; $m++) {
                $key = sprintf('%02d-%d', $m, $sy);
                $this->availableMonths[$key] = $monthNames[$m] . ' ' . $sy;
            }
            for ($m = 1; $m <= 6; $m++) {
                $key = sprintf('%02d-%d', $m, $ey);
                $this->availableMonths[$key] = $monthNames[$m] . ' ' . $ey;
            }
        }

        $currentMonthYear = date('m-Y');
        if (array_key_exists($currentMonthYear, $this->availableMonths)) {
            $this->selectedMonthYear = $currentMonthYear;
        } else {
            $this->selectedMonthYear = array_key_first($this->availableMonths);
        }
    }

    public function loadClasses(): void
    {
        $this->generateAvailableMonths();

        if (! $this->selectedAcademicYearId) {
            $this->classes = [];
            $this->selectedClassId = null;
            return;
        }

        $user = Auth::user();
        $isAdminMode = $user->isSuperAdmin() || $user->hasAnyRole(['super_admin', 'admin_presensi']);
        $hasBypass = $user->can('portal_guru:akses_semua_kelas');

        if (! $isAdminMode && ! $hasBypass) {
            $actor = $user->teacher;
            $this->classes = Kelas::where(function ($q) use ($actor) {
                $q->whereHas('kelasAjarans', function ($query) use ($actor) {
                    $query->where('academic_year_id', $this->selectedAcademicYearId)
                          ->where('teacher_id', $actor?->id);
                })->orWhereHas('guruKelasPantau', function ($query) use ($actor) {
                    $query->where('academic_year_id', $this->selectedAcademicYearId)
                          ->where('teacher_id', $actor?->id);
                });
            })->orderBy('name', 'asc')->get();
        } else {
            $this->classes = Kelas::whereHas('kelasAjarans', function ($query) {
                $query->where('academic_year_id', $this->selectedAcademicYearId);
            })->orderBy('name', 'asc')->get();
        }

        if ($this->classes->isNotEmpty()) {
            if (! collect($this->classes)->contains('id', $this->selectedClassId)) {
                $this->selectedClassId = collect($this->classes)->first()->id;
            }
        } else {
            $this->selectedClassId = null;
            $this->todayStats = [];
            $this->todayAttendances = [];
        }

        $this->loadDashboardData();
    }

    public function updatedSelectedAcademicYearId(): void { $this->loadClasses(); }
    public function updatedSelectedClassId(): void { $this->loadDashboardData(); }
    public function updatedSelectedMonthYear(): void { $this->loadDashboardData(); }

    public function loadDashboardData(): void
    {
        if (! $this->selectedClassId || ! $this->selectedAcademicYearId || ! $this->selectedMonthYear) {
            $this->students = collect();
            $this->monthlyStats = [];
            $this->classMonthlyStats = [];
            $this->todayStats = [];
            $this->todayAttendances = [];
            return;
        }

        $parts = explode('-', $this->selectedMonthYear);
        if (count($parts) !== 2) {
            return;
        }

        $service = app(PresensiSholatDhuhaService::class);
        $this->scheduledDays = $service->getScheduledDayLabels();
        $result = $service->getMonthlyMatrixData(
            $this->selectedAcademicYearId,
            $this->selectedClassId,
            $parts[0],
            (int) $parts[1]
        );

        $this->students = $result['students'];
        $this->monthlyStats = $result['monthlyStats'];
        $this->classMonthlyStats = $result['classMonthlyStats'];
        $this->todayStats = $result['todayStats'];
        $this->todayAttendances = $result['todayAttendances'] ?? [];
        $this->daysInMonth = $result['daysInMonth'];
        $this->todayDate = $result['todayDate'];
    }

    public function openInputModal(): void
    {
        $this->inputDate = $this->todayDate ?? Carbon::now('Asia/Jakarta')->toDateString();
        $this->loadStudentsForInput();
        $this->showInputModal = true;
    }

    public function updatedInputDate(): void
    {
        $this->loadStudentsForInput();
    }

    public function loadStudentsForInput(): void
    {
        if (! $this->selectedClassId || ! $this->selectedAcademicYearId || ! $this->inputDate) {
            return;
        }

        $dhuhaService = app(PresensiSholatDhuhaService::class);
        $dateObj = Carbon::parse($this->inputDate);
        $this->scheduledDays = $dhuhaService->getScheduledDayLabels();
        $this->isInputDateNonScheduled = ! $dhuhaService->isHariSholatDhuha($dateObj, $this->selectedClassId);
        $this->inputDateNotice = $dhuhaService->getHolidayDescription($dateObj, $this->selectedClassId) ?? '';

        $existingSholat = PresensiSholatDhuha::where('academic_year_id', $this->selectedAcademicYearId)
            ->where('class_id', $this->selectedClassId)
            ->whereDate('date', $this->inputDate)
            ->get()
            ->keyBy('student_id');

        $list = [];
        foreach ($this->students as $student) {
            $religion = strtolower(trim($student->religion ?? ''));
            $isNonMuslim = ! empty($student->religion) && $religion !== 'islam';

            if ($isNonMuslim) {
                $list[] = [
                    'id'             => $student->id,
                    'name'           => $student->name,
                    'nisn'           => $student->nisn,
                    'gender'         => $student->gender,
                    'religion'       => $student->religion,
                    'status'         => 'non_muslim',
                    'keterangan'     => 'Non-Muslim (' . $student->religion . ') — tidak wajib sholat dhuha',
                    'is_halangan'    => false,
                    'is_pagi_absent' => false,
                    'is_non_muslim'  => true,
                ];
                continue;
            }

            $sholat = $existingSholat->get($student->id);
            $status = '';
            $ket = '';
            $isHalangan = false;

            if ($sholat) {
                $status = $sholat->status;
                $ket = (string) ($sholat->keterangan ?? '');
                $isHalangan = str_contains($ket, 'Halangan') || str_contains($ket, 'Haid');
                if ($isHalangan) {
                    $status = 'haid';
                }
            }

            $list[] = [
                'id'             => $student->id,
                'name'           => $student->name,
                'nisn'           => $student->nisn,
                'gender'         => $student->gender,
                'religion'       => $student->religion ?? 'Islam',
                'status'         => $status,
                'keterangan'     => $ket,
                'is_halangan'    => $isHalangan,
                'is_pagi_absent' => false,
                'is_non_muslim'  => false,
            ];
        }

        $this->inputStudents = $list;
        $this->bulkStatus = '';
    }

    public function applyBulkStatus(string $status): void
    {
        if (empty($status)) {
            return;
        }

        foreach ($this->inputStudents as $idx => $student) {
            if (! empty($student['is_non_muslim'])) {
                continue;
            }

            if ($status === 'haid') {
                if (($student['gender'] ?? '') === 'P') {
                    $this->inputStudents[$idx]['status'] = 'haid';
                    $this->inputStudents[$idx]['is_halangan'] = true;
                    $this->inputStudents[$idx]['keterangan'] = 'Halangan / Haid';
                }
            } else {
                $this->inputStudents[$idx]['status'] = $status;
                $this->inputStudents[$idx]['is_halangan'] = false;
                if (($this->inputStudents[$idx]['keterangan'] ?? '') === 'Halangan / Haid') {
                    $this->inputStudents[$idx]['keterangan'] = '';
                }
            }
        }
    }

    public function updatedInputStudents($value, $key): void
    {
        $parts = explode('.', (string) $key);
        if (count($parts) === 2 && $parts[1] === 'status') {
            $index = (int) $parts[0];
            if (! isset($this->inputStudents[$index])) {
                return;
            }
            if ($value === 'haid') {
                $this->inputStudents[$index]['is_halangan'] = true;
                $this->inputStudents[$index]['keterangan'] = 'Halangan / Haid';
            } else {
                $this->inputStudents[$index]['is_halangan'] = false;
                if (($this->inputStudents[$index]['keterangan'] ?? '') === 'Halangan / Haid') {
                    $this->inputStudents[$index]['keterangan'] = '';
                }
            }
        }
    }

    public function setAllStatus(string $status): void
    {
        $this->bulkStatus = $status;
        $this->applyBulkStatus($status);
    }

    public function tarikDariPresensiPagi(): void
    {
        if (! $this->selectedClassId || ! $this->selectedAcademicYearId || ! $this->inputDate) {
            return;
        }

        $morningAtts = Presensi::where('academic_year_id', $this->selectedAcademicYearId)
            ->where('class_id', $this->selectedClassId)
            ->whereDate('date', $this->inputDate)
            ->whereIn('status', ['alpa', 'izin', 'sakit'])
            ->get()
            ->keyBy('student_id');

        if ($morningAtts->isEmpty()) {
            $this->dispatch('notify', [
                'type'    => 'info',
                'message' => 'Tidak ditemukan data Alpa, Izin, atau Sakit di presensi pagi untuk tanggal ini.',
            ]);
            return;
        }

        $syncCount = 0;
        foreach ($this->inputStudents as $idx => $st) {
            if (! empty($st['is_non_muslim'])) {
                continue;
            }

            $morning = $morningAtts->get($st['id']);
            if (! $morning) {
                continue;
            }

            if ($morning->status === 'alpa') {
                $this->inputStudents[$idx]['status'] = 'tidak_hadir';
                $this->inputStudents[$idx]['keterangan'] = 'Alpa di presensi pagi';
                $this->inputStudents[$idx]['is_halangan'] = false;
                $this->inputStudents[$idx]['is_pagi_absent'] = true;
                $syncCount++;
            } elseif (in_array($morning->status, ['izin', 'sakit'], true)) {
                $this->inputStudents[$idx]['status'] = 'ijin';
                $this->inputStudents[$idx]['keterangan'] = ucfirst($morning->status) . ' di presensi pagi';
                $this->inputStudents[$idx]['is_halangan'] = false;
                $this->inputStudents[$idx]['is_pagi_absent'] = true;
                $syncCount++;
            }
        }

        $this->dispatch('notify', [
            'type'    => 'success',
            'message' => "Berhasil menyelaraskan {$syncCount} data ketidakhadiran dari presensi pagi.",
        ]);
    }

    public function saveInput(): void
    {
        if (! $this->selectedClassId || ! $this->selectedAcademicYearId || ! $this->inputDate) {
            return;
        }

        // Input manual tetap diizinkan di luar jadwal rutin (dengan peringatan kuning)
        $dhuhaService = app(PresensiSholatDhuhaService::class);
        $dateObj = Carbon::parse($this->inputDate);
        $isNonScheduled = ! $dhuhaService->isHariSholatDhuha($dateObj, $this->selectedClassId);
        $notice = $dhuhaService->getHolidayDescription($dateObj, $this->selectedClassId) ?? '';

        $teacherId = Auth::user()?->teacher?->id;
        $enrollmentMap = EnrollmentSiswa::where('class_id', $this->selectedClassId)
            ->where('academic_year_id', $this->selectedAcademicYearId)
            ->where('status', 'aktif')
            ->pluck('id', 'student_id')
            ->toArray();

        $savedCount = 0;
        foreach ($this->inputStudents as $stData) {
            if (! empty($stData['is_non_muslim']) || empty($stData['status']) || empty($stData['id'])) {
                continue;
            }

            $rawStatus = $stData['status'];
            $isHalangan = ($rawStatus === 'haid') || ! empty($stData['is_halangan']);
            $dbStatus = ($rawStatus === 'haid') ? 'ijin' : $rawStatus;

            PresensiSholatDhuha::updateOrCreate(
                [
                    'student_id' => $stData['id'],
                    'date'       => $this->inputDate,
                ],
                [
                    'academic_year_id'    => $this->selectedAcademicYearId,
                    'class_id'            => $this->selectedClassId,
                    'enrollment_id'       => $enrollmentMap[$stData['id']] ?? null,
                    'status'              => $dbStatus,
                    'keterangan'          => trim((string) ($stData['keterangan'] ?? '')) ?: ($isHalangan ? 'Halangan / Haid' : null),
                    'input_by_teacher_id' => $teacherId,
                ]
            );
            $savedCount++;
        }

        if ($savedCount === 0) {
            $this->dispatch('notify', [
                'type'    => 'warning',
                'message' => 'Pilih status kehadiran siswa terlebih dahulu atau gunakan Set Massal.',
            ]);
            return;
        }

        $this->showInputModal = false;
        $this->loadDashboardData();

        $formattedDate = Carbon::parse($this->inputDate)->locale('id')->translatedFormat('l, d F Y');
        if ($isNonScheduled) {
            session()->flash('warning', "{$savedCount} data presensi Sholat Dhuha berhasil disimpan untuk {$formattedDate} (di luar jadwal rutin: {$notice}).");
            $this->dispatch('notify', [
                'type'    => 'warning',
                'message' => "Tersimpan {$savedCount} data di luar jadwal rutin ({$notice}).",
            ]);
            return;
        }

        session()->flash('success', "{$savedCount} data presensi Sholat Dhuha berhasil disimpan untuk {$formattedDate}.");
        $this->dispatch('notify', [
            'type'    => 'success',
            'message' => "Presensi Sholat Dhuha tanggal {$formattedDate} berhasil disimpan!",
        ]);
    }

    public function openCetakModal(): void
    {
        $this->cetakBulanYear = $this->selectedMonthYear ?? date('m-Y');
        $this->cetakSemester = (int) date('m') >= 7 ? 'ganjil' : 'genap';
        $this->cetakJenis = 'bulanan';
        $this->showCetakModal = true;
    }

    private function getCetakDateRange(): array
    {
        $ay = TahunAjaran::find($this->selectedAcademicYearId);
        $sy = $ay ? $ay->start_year : (int) date('Y');
        $ey = $ay ? $ay->end_year : ((int) date('Y') + 1);

        if ($this->cetakJenis === 'bulanan') {
            $parts = explode('-', $this->cetakBulanYear);
            $month = $parts[0] ?? date('m');
            $year = $parts[1] ?? date('Y');
            $start = Carbon::createFromDate($year, $month, 1)->startOfMonth()->toDateString();
            $end = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();
            $label = Carbon::createFromDate($year, $month, 1)->locale('id')->translatedFormat('F Y');
            return ['start' => $start, 'end' => $end, 'label' => $label];
        }

        if ($this->cetakSemester === 'ganjil') {
            return [
                'start' => Carbon::createFromDate($sy, 7, 1)->startOfMonth()->toDateString(),
                'end'   => Carbon::createFromDate($sy, 12, 31)->endOfMonth()->toDateString(),
                'label' => "Semester Ganjil {$sy}/{$ey}",
            ];
        }

        return [
            'start' => Carbon::createFromDate($ey, 1, 1)->startOfMonth()->toDateString(),
            'end'   => Carbon::createFromDate($ey, 6, 30)->endOfMonth()->toDateString(),
            'label' => "Semester Genap {$sy}/{$ey}",
        ];
    }

    public function downloadCetakPdf()
    {
        if (! $this->selectedClassId || ! $this->selectedAcademicYearId) {
            return;
        }

        $range = $this->getCetakDateRange();
        $kelas = Kelas::find($this->selectedClassId);
        $sekolah = PengaturanSekolah::current();
        $tahunAjaran = TahunAjaran::find($this->selectedAcademicYearId);
        $koordinator = $this->getSelectedKoordinator();
        $service = app(PresensiSholatDhuhaService::class);

        $safeClassName = str_replace([' ', '/', '\\'], '-', strtolower($kelas?->name ?? 'kelas'));
        $safeLabel = str_replace([' ', '/', '\\'], ['_', '-', '-'], strtolower($range['label']));
        $fileName = "laporan-sholat-dhuha-{$safeClassName}-{$safeLabel}.pdf";

        if ($this->cetakJenis === 'bulanan') {
            $parts = explode('-', $this->cetakBulanYear);
            $month = $parts[0] ?? date('m');
            $year = (int) ($parts[1] ?? date('Y'));

            $result = $service->getMonthlyMatrixData(
                $this->selectedAcademicYearId,
                $this->selectedClassId,
                $month,
                $year
            );

            $pdf = Pdf::loadView('pdf.laporan-sholat-dhuha-matrix', [
                'students'          => $result['students'],
                'monthlyStats'      => $result['monthlyStats'],
                'classMonthlyStats' => $result['classMonthlyStats'],
                'daysInMonth'       => $result['daysInMonth'],
                'periodeLabel'      => $range['label'],
                'kelas'             => $kelas,
                'sekolah'           => $sekolah,
                'tahunAjaran'       => $tahunAjaran,
                'waliKelas'         => Auth::user()?->teacher ?? $kelas?->waliKelas($this->selectedAcademicYearId),
                'koordinator'       => $koordinator,
                'scheduledDays'     => $this->scheduledDays,
                'generatedAt'       => now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y H:i') . ' WIB',
            ])->setPaper('a4', 'landscape');

            return response()->streamDownload(fn () => print($pdf->output()), $fileName);
        }

        $result = $service->getSemesterYearlyData(
            $this->selectedAcademicYearId,
            $this->selectedClassId,
            $range['start'],
            $range['end']
        );

        $pdf = Pdf::loadView('pdf.laporan-sholat-dhuha-range', [
            'studentsData'  => $result['studentsData'],
            'monthsList'    => $result['monthsList'],
            'periodeLabel'  => $range['label'],
            'kelas'         => $kelas,
            'sekolah'       => $sekolah,
            'tahunAjaran'   => $tahunAjaran,
            'waliKelas'     => Auth::user()?->teacher ?? $kelas?->waliKelas($this->selectedAcademicYearId),
            'koordinator'   => $koordinator,
            'scheduledDays' => $this->scheduledDays,
            'generatedAt'   => now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y H:i') . ' WIB',
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(fn () => print($pdf->output()), $fileName);
    }

    public function exportExcel()
    {
        $targetDate = $this->selectedDailyDate ?: ($this->todayDate ?? Carbon::today('Asia/Jakarta')->toDateString());
        $ayId = $this->selectedAcademicYearId;
        $summary = app(PresensiSholatDhuhaService::class)->getDailySchoolSummaryData($ayId, $targetDate);
        $koordinator = $this->getSelectedKoordinator();

        $safeDate = str_replace('-', '_', $targetDate);

        return Excel::download(
            new RekapSholatDhuhaHarianExport(
                $targetDate,
                $ayId,
                $summary['stats'],
                $summary['classesSummary'],
                $summary['unattendedStudents'],
                $summary['allStudents'],
                $koordinator
            ),
            "Rekap_Sholat_Dhuha_Harian_{$safeDate}.xlsx"
        );
    }

    public function sendWaDirect(string $studentId, string $targetPhone, string $messageText, string $type = 'sholat_dhuha'): void
    {
        $notifSetting = PresensiNotificationSetting::where('status_presensi', 'sholat_dhuha')->first();
        if (! $notifSetting || ! $notifSetting->is_active) {
            $this->dispatch('notify', [
                'type'    => 'warning',
                'message' => 'Fitur notifikasi WhatsApp Sholat Dhuha sedang dinonaktifkan oleh Administrator.',
            ]);
            return;
        }

        $cleanPhone = preg_replace('/[^0-9]/', '', $targetPhone);
        if (empty($cleanPhone)) {
            $this->dispatch('notify', [
                'type'    => 'error',
                'message' => 'Nomor WhatsApp orang tua tidak valid atau masih kosong.',
            ]);
            return;
        }

        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        } elseif (str_starts_with($cleanPhone, '8')) {
            $cleanPhone = '62' . $cleanPhone;
        }

        $sent = app(WhatsAppGatewayService::class)->sendMessage(
            toNumber: $cleanPhone,
            message: $messageText,
            relatedType: 'presensi_' . $type,
            relatedId: $studentId,
            recipientType: 'ortu',
            logId: null,
            ignoreDelay: true
        );

        if ($sent) {
            $this->dispatch('notify', [
                'type'    => 'success',
                'message' => "Pesan WhatsApp berhasil dikirim ke nomor {$cleanPhone}!",
            ]);
            $this->dispatch('wa-modal-close');
        } else {
            $this->dispatch('notify', [
                'type'    => 'error',
                'message' => 'Gagal mengirim via gateway WhatsApp. Gunakan tombol "Buka di WhatsApp (Web / HP)" sebagai alternatif.',
            ]);
        }
    }

    public function render()
    {
        $isNotifDhuhaActive = (bool) (PresensiNotificationSetting::where('status_presensi', 'sholat_dhuha')->value('is_active') ?? false);

        return view('livewire.portal-guru.sholat-dhuha.wali-kelas-sholat-dhuha', [
            'isNotifDhuhaActive' => $isNotifDhuhaActive,
        ])->title('Presensi Sholat Dhuha - Portal Guru');
    }
}
