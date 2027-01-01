<?php

namespace App\Livewire;

use App\Models\EkstrakurikulerPertemuan;
use App\Models\EkstrakurikulerPresensi;
use App\Models\EkstrakurikulerSiswa;
use App\Models\EraporNilai;
use App\Models\JurnalGuruWali;
use App\Models\JurnalPembelajaran;
use App\Models\KelasAjaran;
use App\Models\KelompokGuruWaliSiswa;
use App\Models\KonselingBk;
use App\Models\Peminjaman;
use App\Models\PengaturanSekolah;
use App\Models\Presensi;
use App\Models\PresensiSholatDhuha;
use App\Models\PresensiSholatDhuhur;
use App\Models\Siswa;
use App\Models\TeacherClassAccess;
use App\Services\KalenderSekolahService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.portal')]
class WaliKelasStudentDetail extends Component
{
    private const VALID_TABS = [
        'presensi',
        'biodata',
        'jurnal_kbm',
        'rapor',
        'sholat_ekskul',
        'pendampingan',
    ];

    public $student;
    public $enrollment;
    public $selectedMonthYear;
    public $availableMonths = [];

    #[Url(as: 'tab')]
    public string $activeTab = 'presensi';

    #[Url(as: 'from')]
    public string $from = '';

    // Filter periode tab Jurnal KBM: 'all' (seluruh TA aktif) | 'month' (bulan terpilih)
    public string $jurnalPeriod = 'all';

    // Feature & access flags
    public bool $enablePresensiKbm = true;
    public bool $enableSholatDhuhur = true;
    public bool $enableSholatDhuha = false;
    public bool $enableEkstrakurikuler = true;
    public bool $isGuruWaliOfStudent = false;
    public bool $canViewFullBk = false;

    // Presensi harian data
    public $daysInMonth = 0;
    public $startOfMonthOffset = 0;
    public $todayDate;
    public $monthlyStats = [];
    public $attendanceData = [];
    public $attendancePercentage = 0;
    public $recentActivity = [];
    public $holidays = [];

    // Tab counts (ringan untuk badge tab)
    public int $jurnalKbmCount = 0;
    public int $raporCount = 0;
    public int $jurnalWaliCount = 0;
    public int $ekskulCount = 0;

    // Lazy-loaded tab payloads
    public array $enrollmentHistory = [];
    public array $jurnalKbmSummary = [];
    public array $jurnalKbmByMapel = [];
    public array $jurnalKbmList = [];
    public array $raporMatrixRows = [];
    public array $raporSemesterMeta = [];
    public array $raporSemesterAverages = [];
    public ?float $raporOverallAvg = null;
    public array $sholatDhuhurData = [];
    public array $sholatDhuhaData = [];
    public array $ekskulData = [];
    public array $jurnalWaliList = [];
    public array $konselingBkList = [];
    public array $peminjamanList = [];

    public function mount($id): void
    {
        $this->student = Siswa::findOrFail($id);

        if (!in_array($this->activeTab, self::VALID_TABS, true)) {
            $this->activeTab = 'presensi';
        }

        $actor = Auth::user()->teacher;

        // Find the active enrollment for this student
        $this->enrollment = $this->student->enrollmentAktif()->with(['kelas', 'tahunAjaran'])->first();

        if (!$this->enrollment) {
            abort(404, 'Siswa ini tidak memiliki riwayat pendaftaran aktif.');
        }

        $user = Auth::user();

        if (!$user->hasAnyRole(['super_admin', 'admin_presensi'])) {
            if ($user->hasRole('wali_kelas') && $user->teacher === null) {
                abort(403, 'Akses Ditolak: Data profil guru Anda belum ditautkan oleh Admin.');
            }
        }

        $isAdminMode = $user->hasAnyRole(['super_admin', 'admin_presensi']);
        $hasBypass   = $user->can('portal_guru:akses_semua_kelas');

        $isGuruWali = $actor
            ? KelompokGuruWaliSiswa::where('student_id', $this->student->id)
                ->where('status_aktif', true)
                ->whereHas('kelompok', function ($q) use ($actor) {
                    $q->where('teacher_id', $actor->id)
                      ->where('status_aktif', true);
                })
                ->exists()
            : false;

        $this->isGuruWaliOfStudent = $isGuruWali;
        $this->canViewFullBk = $user->isSuperAdmin() || $user->isGuruBk() || $user->hasRole('guru_bk');

        if (!$isAdminMode && !$hasBypass && $actor) {
            $isWaliKelas = KelasAjaran::where('class_id', $this->enrollment->class_id)
                ->where('academic_year_id', $this->enrollment->academic_year_id)
                ->where('teacher_id', $actor->id)
                ->exists();

            $isKelasPantau = TeacherClassAccess::where('class_id', $this->enrollment->class_id)
                ->where('academic_year_id', $this->enrollment->academic_year_id)
                ->where('teacher_id', $actor->id)
                ->exists();

            if (!$isWaliKelas && !$isKelasPantau && !$isGuruWali) {
                abort(403, 'Akses Ditolak. Siswa ini bukan anggota dari kelas binaan maupun kelompok perwalian Anda saat ini.');
            }
        }

        $settings = PengaturanSekolah::current();
        $this->enablePresensiKbm     = (bool) ($settings?->enable_presensi_kbm ?? true);
        $this->enableSholatDhuhur    = (bool) ($settings?->enable_sholat_dhuhur ?? true);
        $this->enableSholatDhuha     = (bool) ($settings?->enable_sholat_dhuha ?? false);
        $this->enableEkstrakurikuler = (bool) ($settings?->enable_ekstrakurikuler ?? true);

        $this->generateAvailableMonths();

        $currentMonthYear = date('m-Y');
        if (array_key_exists($currentMonthYear, $this->availableMonths)) {
            $this->selectedMonthYear = $currentMonthYear;
        } else {
            $this->selectedMonthYear = array_key_first($this->availableMonths) ?? date('m-Y');
        }

        $this->loadTabBadges();
        $this->loadData();
        $this->loadActiveTabData();
    }

    public function setTab(string $tab): void
    {
        if (!in_array($tab, self::VALID_TABS, true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->loadActiveTabData();
    }

    public function updatedJurnalPeriod(): void
    {
        if ($this->activeTab === 'jurnal_kbm') {
            $this->loadJurnalKbmData();
        }
    }

    public function updatedSelectedMonthYear(): void
    {
        $this->loadData();

        if ($this->activeTab === 'jurnal_kbm' && $this->jurnalPeriod === 'month') {
            $this->loadJurnalKbmData();
        } elseif ($this->activeTab === 'sholat_ekskul') {
            $this->loadSholatAndEkskulData();
        }
    }

    private function loadTabBadges(): void
    {
        if (!$this->enrollment) {
            return;
        }

        $this->jurnalKbmCount = $this->enablePresensiKbm
            ? JurnalPembelajaran::where('class_id', $this->enrollment->class_id)
                ->where('academic_year_id', $this->enrollment->academic_year_id)
                ->count()
            : 0;

        $this->raporCount = EraporNilai::where('student_id', $this->student->id)->count();

        $this->jurnalWaliCount = JurnalGuruWali::where('student_id', $this->student->id)
            ->when(!$this->isGuruWaliOfStudent && !$this->canViewFullBk && !Auth::user()->isSuperAdmin(), function ($q) {
                $actorId = Auth::user()->teacher?->id;
                $q->where(function ($sub) use ($actorId) {
                    $sub->where('is_public_note', true);
                    if ($actorId) {
                        $sub->orWhere('teacher_id', $actorId);
                    }
                });
            })
            ->count();

        $this->ekskulCount = $this->enableEkstrakurikuler
            ? EkstrakurikulerSiswa::where('student_id', $this->student->id)
                ->where('status_aktif', true)
                ->count()
            : 0;
    }

    private function loadActiveTabData(): void
    {
        match ($this->activeTab) {
            'biodata'       => $this->loadBiodataData(),
            'jurnal_kbm'    => $this->loadJurnalKbmData(),
            'rapor'         => $this->loadRaporData(),
            'sholat_ekskul' => $this->loadSholatAndEkskulData(),
            'pendampingan'  => $this->loadPendampinganData(),
            default         => null,
        };
    }

    private function generateAvailableMonths(): void
    {
        $this->availableMonths = [];
        if ($this->enrollment && $this->enrollment->tahunAjaran) {
            $sy = $this->enrollment->tahunAjaran->start_year;
            $ey = $this->enrollment->tahunAjaran->end_year;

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
    }

    private function parseSelectedMonthYear(): array
    {
        $parts = explode('-', (string) $this->selectedMonthYear);
        if (count($parts) === 2) {
            return [(int) $parts[0], (int) $parts[1]];
        }

        return [(int) date('n'), (int) date('Y')];
    }

    public function loadData(): void
    {
        if (!$this->enrollment || !$this->selectedMonthYear) {
            return;
        }

        [$month, $year] = $this->parseSelectedMonthYear();

        $startOfMonth = Carbon::createFromDate($year, $month, 1);
        $this->daysInMonth = $startOfMonth->daysInMonth;
        $this->startOfMonthOffset = $startOfMonth->dayOfWeekIso - 1;
        $this->todayDate = date('Y-m-d');

        $records = Presensi::where('student_id', $this->student->id)
            ->where('enrollment_id', $this->enrollment->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('date', 'desc')
            ->get();

        $this->attendanceData = [];
        $this->recentActivity = [];

        $totalH = 0;
        $totalT = 0;
        $totalS = 0;
        $totalI = 0;
        $totalA = 0;
        $totalLateMinutes = 0;

        foreach ($records as $p) {
            $day = (int) date('j', strtotime($p->date));
            $status = strtolower($p->status);
            $this->attendanceData[$day] = [
                'status'          => $status,
                'late_minutes'    => $p->late_minutes,
                'scan_time'       => $p->scan_time ? substr($p->scan_time, 0, 5) : null,
                'scan_out_time'   => $p->scan_out_time ? substr($p->scan_out_time, 0, 5) : null,
                'date'            => $p->date->format('Y-m-d'),
                'is_manual_input' => $p->is_manual_input,
            ];

            if (count($this->recentActivity) < 5) {
                $this->recentActivity[] = $p;
            }

            if ($status === 'hadir') {
                $totalH++;
            } elseif ($status === 'telat') {
                $totalT++;
                $totalLateMinutes += $p->late_minutes;
            } elseif ($status === 'sakit') {
                $totalS++;
            } elseif ($status === 'izin') {
                $totalI++;
            } elseif ($status === 'alpa') {
                $totalA++;
            }
        }

        $this->monthlyStats = [
            'H'            => $totalH,
            'T'            => $totalT,
            'S'            => $totalS,
            'I'            => $totalI,
            'A'            => $totalA,
            'late_minutes' => $totalLateMinutes,
        ];

        $endCalcDate = $startOfMonth->copy()->endOfMonth();
        if ($year == date('Y') && $month == date('m')) {
            $endCalcDate = Carbon::today('Asia/Jakarta');
        }

        $kalenderService = app(KalenderSekolahService::class);
        $this->holidays = [];
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $dateObj = Carbon::create($year, $month, $day);
            $this->holidays[$day] = !$kalenderService->isHariSekolah($dateObj, $this->enrollment->class_id);
        }

        $effectiveDays = max(1, $kalenderService->getEffectiveDays($startOfMonth, $endCalcDate, $this->enrollment->class_id));
        $presentCount = $totalH + $totalT;
        $this->attendancePercentage = min(100, round(($presentCount / $effectiveDays) * 100, 1));
    }

    private function loadBiodataData(): void
    {
        $this->enrollmentHistory = $this->student->enrollments()
            ->with(['kelas:id,name,grade_level', 'tahunAjaran:id,name,start_year,status'])
            ->get()
            ->sortByDesc(fn ($e) => $e->tahunAjaran?->start_year ?? 0)
            ->map(fn ($e): array => [
                'tahun_ajaran' => $e->tahunAjaran?->name ?? '-',
                'kelas'        => $e->kelas?->name ?? '-',
                'status'       => $e->status ?? 'aktif',
            ])
            ->values()
            ->all();
    }

    private function loadJurnalKbmData(): void
    {
        $this->jurnalKbmSummary = [
            'total'            => 0,
            'hadir'            => 0,
            'sakit'            => 0,
            'izin'             => 0,
            'alpa'             => 0,
            'tidak_mengikuti'  => 0,
            'persentase_hadir' => 0.0,
        ];
        $this->jurnalKbmByMapel = [];
        $this->jurnalKbmList = [];

        if (!$this->enablePresensiKbm || !$this->enrollment) {
            return;
        }

        $query = JurnalPembelajaran::with([
            'mataPelajaran:id,nama_mapel,kode_mapel',
            'guru:id,name',
            'presensis' => fn ($q) => $q->where('student_id', $this->student->id),
        ])
            ->where('class_id', $this->enrollment->class_id)
            ->where('academic_year_id', $this->enrollment->academic_year_id);

        if ($this->jurnalPeriod === 'month') {
            [$month, $year] = $this->parseSelectedMonthYear();
            $query->whereMonth('tanggal', $month)->whereYear('tanggal', $year);
        }

        $jurnals = $query->orderByDesc('tanggal')->orderByDesc('jam_mulai')->get();

        $byMapel = [];
        $totals = ['total' => 0, 'hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'tidak_mengikuti' => 0];
        $list = [];

        foreach ($jurnals as $jurnal) {
            $presensi = $jurnal->presensis->first();
            $statusJurnal = strtolower((string) ($presensi?->status_jurnal ?? 'hadir'));
            $statusGerbang = strtolower((string) ($presensi?->status_gerbang_snapshot ?? ''));
            $keterangan = trim((string) ($presensi?->keterangan ?? ''));

            $normalized = 'hadir';
            $statusLabel = 'Hadir';

            if ($statusJurnal === 'tidak_mengikuti') {
                if (in_array($statusGerbang, ['sakit', 'izin', 'alpa'], true)) {
                    $normalized = $statusGerbang;
                    $statusLabel = ucfirst($statusGerbang);
                } else {
                    $normalized = 'tidak_mengikuti';
                    $statusLabel = 'Tidak Mengikuti';
                }
            }

            $totals['total']++;
            $totals[$normalized]++;

            $mapelKey = (string) ($jurnal->mata_pelajaran_id ?? '0');
            $mapelName = $jurnal->mataPelajaran?->nama_mapel ?? 'Mata Pelajaran';
            if (!isset($byMapel[$mapelKey])) {
                $byMapel[$mapelKey] = [
                    'mapel'           => $mapelName,
                    'guru'            => $jurnal->guru?->name ?? '-',
                    'total'           => 0,
                    'hadir'           => 0,
                    'sakit'           => 0,
                    'izin'            => 0,
                    'alpa'            => 0,
                    'tidak_mengikuti' => 0,
                ];
            }
            $byMapel[$mapelKey]['total']++;
            $byMapel[$mapelKey][$normalized]++;

            if (count($list) < 50) {
                $jamMulai = (int) ($jurnal->jam_mulai ?? 1);
                $durasi = max(1, (int) ($jurnal->durasi_jp ?? 1));
                $jamSelesai = $jamMulai + $durasi - 1;
                $jamLabel = $durasi > 1 ? "Jam {$jamMulai}-{$jamSelesai}" : "Jam {$jamMulai}";

                $list[] = [
                    'id'           => $jurnal->id,
                    'tanggal'      => $jurnal->tanggal?->translatedFormat('d M Y') ?? '-',
                    'hari'         => $jurnal->tanggal?->translatedFormat('l') ?? '',
                    'jam_label'    => $jurnal->jam_ke_label ?: $jamLabel,
                    'mapel'        => $mapelName,
                    'guru'         => $jurnal->guru?->name ?? '-',
                    'materi'       => $jurnal->materi ?: ($jurnal->uraian_materi ?: '—'),
                    'refleksi'     => $jurnal->refleksi ?: null,
                    'status'       => $normalized,
                    'status_label' => $statusLabel,
                    'keterangan'   => $keterangan !== '' ? $keterangan : null,
                ];
            }
        }

        $totals['persentase_hadir'] = $totals['total'] > 0
            ? round(($totals['hadir'] / $totals['total']) * 100, 1)
            : 0.0;

        $mapelRows = array_values(array_map(function (array $row): array {
            $row['persentase_hadir'] = $row['total'] > 0
                ? round(($row['hadir'] / $row['total']) * 100, 1)
                : 0.0;
            return $row;
        }, $byMapel));
        usort($mapelRows, fn (array $a, array $b): int => strnatcasecmp($a['mapel'], $b['mapel']));

        $this->jurnalKbmSummary = $totals;
        $this->jurnalKbmByMapel = $mapelRows;
        $this->jurnalKbmList = $list;
    }

    private function loadRaporData(): void
    {
        $allNilais = EraporNilai::with(['mataPelajaran:id,nama_mapel,kode_mapel,urutan_rapor'])
            ->where('student_id', $this->student->id)
            ->orderBy('semester_id')
            ->orderBy('mata_pelajaran_id')
            ->get();

        $semesterIds = $allNilais->pluck('semester_id')->map(fn ($s) => (string) $s)->unique()->sort()->values();

        $meta = [];
        foreach ($semesterIds as $sidStr) {
            if (preg_match('/^(\d{4})(\d)$/', $sidStr, $m)) {
                $start = (int) $m[1];
                $end = $start + 1;
                $term = $m[2] === '2' ? 'Genap' : 'Ganjil';
                $meta[$sidStr] = ['year' => "{$start}/{$end}", 'term' => $term, 'full' => "{$start}/{$end} {$term}"];
            } else {
                $meta[$sidStr] = ['year' => $sidStr, 'term' => '', 'full' => $sidStr];
            }
        }

        $rows = [];
        foreach ($allNilais->groupBy('mata_pelajaran_id') as $items) {
            $first = $items->first();
            $scoresBySmt = [];
            $numeric = [];
            foreach ($items as $item) {
                $sid = (string) $item->semester_id;
                $scoresBySmt[$sid] = [
                    'nilai_akhir'         => $item->nilai_akhir !== null ? (float) $item->nilai_akhir : null,
                    'predikat'            => $item->predikat,
                    'deskripsi_tertinggi' => $item->deskripsi_tertinggi,
                    'deskripsi_bimbingan' => $item->deskripsi_bimbingan,
                ];
                if ($item->nilai_akhir !== null) {
                    $numeric[] = (float) $item->nilai_akhir;
                }
            }

            $rows[] = [
                'mapel'  => $first?->mataPelajaran?->nama_mapel ?? '-',
                'order'  => $first?->mataPelajaran?->urutan_rapor ?? 9999,
                'scores' => $scoresBySmt,
                'avg'    => !empty($numeric) ? round(array_sum($numeric) / count($numeric), 2) : null,
            ];
        }

        usort($rows, fn ($a, $b) => $a['order'] !== $b['order']
            ? $a['order'] <=> $b['order']
            : strnatcasecmp($a['mapel'], $b['mapel']));

        $averages = [];
        foreach ($semesterIds as $sidStr) {
            $smtItems = $allNilais->where('semester_id', $sidStr)->whereNotNull('nilai_akhir');
            $averages[$sidStr] = $smtItems->isNotEmpty()
                ? round((float) $smtItems->avg('nilai_akhir'), 2)
                : null;
        }

        $this->raporSemesterMeta = $meta;
        $this->raporMatrixRows = $rows;
        $this->raporSemesterAverages = $averages;
        $this->raporOverallAvg = $allNilais->whereNotNull('nilai_akhir')->isNotEmpty()
            ? round((float) $allNilais->whereNotNull('nilai_akhir')->avg('nilai_akhir'), 2)
            : null;
    }

    private function loadSholatAndEkskulData(): void
    {
        [$month, $year] = $this->parseSelectedMonthYear();

        $this->sholatDhuhurData = $this->enableSholatDhuhur
            ? $this->buildSholatSummary(PresensiSholatDhuhur::class, $month, $year)
            : [];

        $this->sholatDhuhaData = $this->enableSholatDhuha
            ? $this->buildSholatSummary(PresensiSholatDhuha::class, $month, $year)
            : [];

        $this->ekskulData = [];
        if ($this->enableEkstrakurikuler && $this->enrollment) {
            $memberships = EkstrakurikulerSiswa::with(['ekstrakurikuler:id,nama_ekskul,academic_year_id'])
                ->where('student_id', $this->student->id)
                ->where('status_aktif', true)
                ->whereHas('ekstrakurikuler', fn ($q) => $q->where('academic_year_id', $this->enrollment->academic_year_id))
                ->get();

            foreach ($memberships as $m) {
                $ekskul = $m->ekstrakurikuler;
                if (!$ekskul) {
                    continue;
                }

                $pertemuanIds = EkstrakurikulerPertemuan::where('ekstrakurikuler_id', $ekskul->id)->pluck('id');
                $presensis = EkstrakurikulerPresensi::whereIn('pertemuan_id', $pertemuanIds)
                    ->where('student_id', $this->student->id)
                    ->get();

                $h = $presensis->where('status', 'hadir')->count();
                $s = $presensis->where('status', 'sakit')->count();
                $i = $presensis->where('status', 'izin')->count();
                $a = $presensis->where('status', 'alpa')->count();
                $total = $presensis->count();

                $this->ekskulData[] = [
                    'nama'             => $ekskul->nama_ekskul,
                    'total'            => $total,
                    'hadir'            => $h,
                    'sakit'            => $s,
                    'izin'             => $i,
                    'alpa'             => $a,
                    'persentase_hadir' => $total > 0 ? round(($h / $total) * 100, 1) : 0.0,
                ];
            }
        }
    }

    private function buildSholatSummary(string $modelClass, int $month, int $year): array
    {
        $records = $modelClass::where('student_id', $this->student->id)
            ->where('academic_year_id', $this->enrollment->academic_year_id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderByDesc('date')
            ->get();

        $hadir = $records->where('status', 'hadir')->count();
        $ijin = $records->where('status', 'ijin')->count();
        $tidakHadir = $records->where('status', 'tidak_hadir')->count();
        $total = $records->count();

        return [
            'hadir'            => $hadir,
            'ijin'             => $ijin,
            'tidak_hadir'      => $tidakHadir,
            'total'            => $total,
            'persentase_hadir' => $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0,
            'recent'           => $records->take(10)->map(fn ($r): array => [
                'tanggal'    => $r->date?->translatedFormat('d M Y') ?? '-',
                'hari'       => $r->date?->translatedFormat('l') ?? '',
                'status'     => $r->status,
                'keterangan' => $r->keterangan,
            ])->values()->all(),
        ];
    }

    private function loadPendampinganData(): void
    {
        $user = Auth::user();
        $actorId = $user->teacher?->id;

        // 1. Jurnal Guru Wali (filter privasi untuk catatan non-publik milik guru lain)
        $jurnals = JurnalGuruWali::with('guru:id,name')
            ->where('student_id', $this->student->id)
            ->when(!$this->isGuruWaliOfStudent && !$this->canViewFullBk && !$user->isSuperAdmin(), function ($q) use ($actorId) {
                $q->where(function ($sub) use ($actorId) {
                    $sub->where('is_public_note', true);
                    if ($actorId) {
                        $sub->orWhere('teacher_id', $actorId);
                    }
                });
            })
            ->latest('tanggal_waktu')
            ->limit(25)
            ->get();

        $this->jurnalWaliList = $jurnals->map(fn ($j): array => [
            'tanggal'               => $j->tanggal_waktu?->translatedFormat('d M Y, H:i') ?? '-',
            'guru'                  => $j->guru?->name ?? '-',
            'jenis'                 => $j->jenis_pendampingan ?? '-',
            'kategori'              => $j->kategori_pendampingan ?? '-',
            'status'                => $j->status_sesi ?? '-',
            'uraian'                => $j->uraian_pembahasan ?? '',
            'rencana_tindak_lanjut' => $j->rencana_tindak_lanjut,
            'rujukan_kolaborasi'    => $j->rujukan_kolaborasi,
        ])->values()->all();

        // 2. Konseling BK (menjaga kerahasiaan sesi is_rahasia bagi non-BK)
        $konselings = KonselingBk::with('teacher:id,name')
            ->where('student_id', $this->student->id)
            ->latest('tanggal_waktu')
            ->limit(15)
            ->get();

        $this->konselingBkList = $konselings->map(function ($k): array {
            $hideDetail = (bool) $k->is_rahasia && !$this->canViewFullBk;
            $statusLabel = '-';
            try {
                $statusVal = $k->status_kasus;
                $statusLabel = $statusVal instanceof \BackedEnum ? (string) $statusVal->value : ((string) ($statusVal ?? '-'));
            } catch (\ValueError) {
                $statusLabel = (string) ($k->getRawOriginal('status_kasus') ?? '-');
            }

            return [
                'tanggal'                     => $k->tanggal_waktu?->translatedFormat('d M Y') ?? '-',
                'guru'                        => $k->teacher?->name ?? 'Guru BK',
                'status'                      => $statusLabel,
                'is_rahasia'                  => (bool) $k->is_rahasia,
                'hide_detail'                 => $hideDetail,
                'topik'                       => $hideDetail ? 'Sesi konseling bersifat rahasia' : ($k->topik_masalah ?? '-'),
                'rekomendasi_untuk_guru_wali' => $k->rekomendasi_untuk_guru_wali,
            ];
        })->values()->all();

        // 3. Riwayat Pinjaman Perpustakaan
        $pinjams = Peminjaman::with(['eksemplarBuku.buku:id,judul'])
            ->where('peminjam_type', 'siswa')
            ->where('peminjam_id', $this->student->id)
            ->latest('tanggal_pinjam')
            ->limit(15)
            ->get();

        $this->peminjamanList = $pinjams->map(fn ($p): array => [
            'judul'       => $p->eksemplarBuku?->buku?->judul ?? 'Buku Perpustakaan',
            'pinjam'      => $p->tanggal_pinjam?->translatedFormat('d M Y') ?? '-',
            'jatuh_tempo' => $p->tanggal_jatuh_tempo?->translatedFormat('d M Y') ?? '-',
            'kembali'     => $p->tanggal_kembali?->translatedFormat('d M Y'),
            'status'      => $p->status ?? '-',
        ])->values()->all();
    }

    public function render()
    {
        return view('livewire.wali-kelas-student-detail');
    }
}
