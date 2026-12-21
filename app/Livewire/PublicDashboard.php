<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\TahunAjaran;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\EnrollmentSiswa;
use App\Models\PengaturanSekolah;
use App\Models\HariLibur;
use App\Models\PresensiSholatDhuhur;
use App\Models\PresensiSholatDhuha;
use App\Services\PresensiSholatDhuhurService;
use App\Services\PresensiSholatDhuhaService;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Carbon\Carbon;
use App\Actions\GetPublicDashboardDataAction;

class PublicDashboard extends Component
{
    public string $mode = 'public';

    // Filters
    public ?string $selectedAcademicYearId = null;
    public ?int $selectedMonth = null;
    public ?int $selectedYear = null;

    public function mount()
    {
        $this->mode = request()->routeIs('public.display') ? 'display' : 'public';

        $activeYear = TahunAjaran::where('status', 'aktif')->first();
        if ($activeYear) {
            $this->selectedAcademicYearId = $activeYear->id;
        }

        $this->selectedMonth = (int) now()->format('m');
        $this->selectedYear = (int) now()->format('Y');
    }

    public function updatedSelectedAcademicYearId()
    {
        $this->emitChartUpdate();
    }

    public function updatedSelectedMonth()
    {
        $this->emitChartUpdate();
    }

    public function updatedSelectedYear()
    {
        $this->emitChartUpdate();
    }

    public function emitChartUpdate()
    {
        $data = $this->getDashboardData();
        
        $this->dispatch('update-charts', [
            'donut' => $data['donutData'],
            'bar' => [
                'grade7' => $data['barData7'],
                'grade8' => $data['barData8'],
                'grade9' => $data['barData9']
            ],
            'line' => $data['lineData']
        ]);
    }

    public function getDashboardData()
    {
        $action = app(GetPublicDashboardDataAction::class);
        return $action->execute($this->selectedAcademicYearId, $this->selectedMonth, $this->selectedYear);
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $data = $this->getDashboardData();
        $academicYears = TahunAjaran::orderBy('name', 'desc')->get();
        
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        // Fetch data for the new redesign
        $pengaturanSekolah = Cache::remember('public_pengaturan_sekolah', 300, function () {
            return PengaturanSekolah::current();
        });

        $hariLiburs = Cache::remember('public_hari_liburs', 300, function () {
            return HariLibur::whereNull('class_id')
                ->where('start_date', '>=', today())
                ->orderBy('start_date')
                ->take(5)
                ->get();
        });

        $pengumuman = Cache::remember('public_pengumuman', 300, function () {
            return \App\Models\Pengumuman::aktifSekarang()
                ->orderBy('urutan')
                ->orderBy('updated_at', 'desc')
                ->get();
        });

        $today = now('Asia/Jakarta');
        $kalenderService = app(\App\Services\KalenderSekolahService::class);
        $isTodayHoliday = !$kalenderService->isHariSekolah($today);
        
        $holiday = HariLibur::hariIni($today->toDateString())->first();
        $todayHolidayName = $holiday ? $holiday->description : ($today->isWeekend() ? 'Akhir Pekan' : 'Hari Libur');

        $todayStr = $today->toDateString();
        $statusCounts = Presensi::where('academic_year_id', $this->selectedAcademicYearId)
            ->where('date', $todayStr)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalStudentsCount = EnrollmentSiswa::where('academic_year_id', $this->selectedAcademicYearId)
            ->where('status', 'aktif')
            ->count();

        $realStats = [
            'total_siswa' => $totalStudentsCount,
            'hadir_telat' => $statusCounts->get('hadir', 0) + $statusCounts->get('telat', 0),
            'sakit' => $statusCounts->get('sakit', 0),
            'izin' => $statusCounts->get('izin', 0),
            'alpa_db' => $statusCounts->get('alpa', 0),
            'belum_absen' => max(0, $totalStudentsCount - $statusCounts->sum()),
        ];

        [$sholatDhuhurStats, $sholatDhuhaStats] = $this->buildPrayerStats(
            $pengaturanSekolah,
            $today
        );

        return view('livewire.public-dashboard', array_merge($data, [
            'academicYears' => $academicYears,
            'months' => $months,
            'pengaturanSekolah' => $pengaturanSekolah,
            'hariLiburs' => $hariLiburs,
            'pengumuman' => $pengumuman,
            'isTodayHoliday' => $isTodayHoliday,
            'todayHolidayName' => $todayHolidayName,
            'realStats' => $realStats,
            'sholatDhuhurStats' => $sholatDhuhurStats,
            'sholatDhuhaStats' => $sholatDhuhaStats,
        ]));
    }

    /**
     * Hitung ringkasan Presensi Sholat Dhuhur (hanya saat hari jadwal aktif)
     * dan Sholat Dhuha (menampilkan pelaksanaan terakhir sampai siklus jadwal berikutnya).
     *
     * @return array{0: ?array, 1: ?array}
     */
    protected function buildPrayerStats(?PengaturanSekolah $settings, Carbon $today): array
    {
        if (! $settings || ! $this->selectedAcademicYearId) {
            return [null, null];
        }

        $enableDhuhur = (bool) ($settings->enable_sholat_dhuhur ?? true);
        $enableDhuha  = (bool) ($settings->enable_sholat_dhuha ?? false)
            && ! empty($settings->getSholatDhuhaDaysNormalized());

        $dhuhurService = $enableDhuhur ? app(PresensiSholatDhuhurService::class) : null;
        $dhuhaService  = $enableDhuha ? app(PresensiSholatDhuhaService::class) : null;

        $showDhuhur = $enableDhuhur && $dhuhurService->isHariSholatDhuhur($today);

        $latestDhuhaDate = null;
        if ($enableDhuha) {
            for ($offset = 0; $offset <= 14; $offset++) {
                $candidate = $today->copy()->subDays($offset);
                if ($dhuhaService->isHariSholatDhuha($candidate)) {
                    $latestDhuhaDate = $candidate;
                    break;
                }
            }
        }

        if (! $showDhuhur && ! $latestDhuhaDate) {
            return [null, null];
        }

        // Hitung total siswa Muslim aktif pada tahun ajaran terpilih
        $totalMuslim = EnrollmentSiswa::where('academic_year_id', $this->selectedAcademicYearId)
            ->where('status', 'aktif')
            ->whereHas('student', function ($q) {
                $q->where('status', 'aktif')
                    ->where(function ($r) {
                        $r->whereNull('religion')
                            ->orWhere('religion', '')
                            ->orWhereRaw("LOWER(TRIM(religion)) = 'islam'");
                    });
            })
            ->count();

        $dhuhurStats = null;
        if ($showDhuhur) {
            $counts = PresensiSholatDhuhur::where('academic_year_id', $this->selectedAcademicYearId)
                ->whereDate('date', $today->toDateString())
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $hadir      = (int) $counts->get('hadir', 0);
            $ijin       = (int) $counts->get('ijin', 0);
            $tidakHadir = (int) $counts->get('tidak_hadir', 0);
            $belumAbsen = max(0, $totalMuslim - ($hadir + $ijin + $tidakHadir));

            $dhuhurStats = [
                'total_wajib'  => $totalMuslim,
                'hadir'        => $hadir,
                'ijin'         => $ijin,
                'tidak_hadir'  => $tidakHadir,
                'belum_absen'  => $belumAbsen,
                'persentase'   => $totalMuslim > 0 ? round(($hadir / $totalMuslim) * 100, 1) : 0,
                'date_label'   => $today->copy()->locale('id')->translatedFormat('l, d F Y'),
                'window_label' => $settings->getSholatScanWindowLabel('dhuhur'),
            ];
        }

        $dhuhaStats = null;
        if ($latestDhuhaDate) {
            $counts = PresensiSholatDhuha::where('academic_year_id', $this->selectedAcademicYearId)
                ->whereDate('date', $latestDhuhaDate->toDateString())
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $hadir      = (int) $counts->get('hadir', 0);
            $ijin       = (int) $counts->get('ijin', 0);
            $tidakHadir = (int) $counts->get('tidak_hadir', 0);
            $belumAbsen = max(0, $totalMuslim - ($hadir + $ijin + $tidakHadir));

            $dhuhaStats = [
                'total_wajib'    => $totalMuslim,
                'hadir'          => $hadir,
                'ijin'           => $ijin,
                'tidak_hadir'    => $tidakHadir,
                'belum_absen'    => $belumAbsen,
                'persentase'     => $totalMuslim > 0 ? round(($hadir / $totalMuslim) * 100, 1) : 0,
                'date_label'     => $latestDhuhaDate->copy()->locale('id')->translatedFormat('l, d F Y'),
                'is_today'       => $latestDhuhaDate->isSameDay($today),
                'schedule_label' => implode(', ', $settings->getSholatDhuhaDayLabels()),
                'window_label'   => $settings->getSholatScanWindowLabel('dhuha'),
            ];
        }

        return [$dhuhurStats, $dhuhaStats];
    }
}
