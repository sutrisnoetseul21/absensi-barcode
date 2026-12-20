<?php

namespace App\Livewire\PortalPresensi\SholatDhuha;

use App\Exports\RekapSholatDhuhaHarianExport;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use App\Services\PresensiSholatDhuhaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.portal')]
class DashboardSholatDhuha extends Component
{
    use WithPagination;

    public $selectedDate;
    public $selectedAcademicYearId;
    public $selectedClassFilter = 'all';
    public $searchQuery = '';
    public $activeTab = 'per_kelas'; // 'per_kelas' | 'belum_sholat' | 'semua_siswa'
    public $filterStatus = 'all';
    public int $perPage = 25;

    protected ?array $cachedSummary = null;

    public function mount(): void
    {
        abort_if(!(PengaturanSekolah::current()?->enable_sholat_dhuha ?? false), 403, 'Fitur Sholat Dhuha sedang dinonaktifkan.');

        $this->selectedDate = Carbon::today('Asia/Jakarta')->toDateString();

        $activeYear = TahunAjaran::where('status', 'aktif')->first()
            ?? TahunAjaran::orderBy('start_year', 'desc')->first();

        if ($activeYear) {
            $this->selectedAcademicYearId = $activeYear->id;
        }
    }

    public function updatedSelectedDate(): void
    {
        $this->cachedSummary = null;
        $this->resetPage();
    }

    public function updatedSelectedAcademicYearId(): void
    {
        $this->cachedSummary = null;
        $this->resetPage();
    }

    public function updatedSelectedClassFilter(): void { $this->resetPage(); }
    public function updatedSearchQuery(): void { $this->resetPage(); }
    public function updatedFilterStatus(): void { $this->resetPage(); }
    public function updatedPerPage(): void { $this->resetPage(); }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function sinkronPresensiPagiSemuaKelas(): void
    {
        $date = $this->selectedDate ?: Carbon::today('Asia/Jakarta')->toDateString();
        $result = app(PresensiSholatDhuhaService::class)->syncAllClassesFromMorning($date, auth()->user()?->teacher?->id);
        $this->cachedSummary = null;

        $status = $result['status'] ?? 'error';
        $type = match ($status) {
            'success' => 'success',
            'holiday' => 'warning',
            default   => 'error',
        };

        session()->flash($type === 'error' ? 'error' : ($type === 'warning' ? 'warning' : 'success'), $result['message'] ?? 'Proses sinkronisasi selesai.');

        $this->dispatch('notify', [
            'type'    => $type,
            'message' => $result['message'] ?? 'Proses sinkronisasi selesai.',
        ]);
    }

    protected function getDefaultKoordinator(): ?Guru
    {
        $mapelPaiIds = MataPelajaran::where('nama_mapel', 'like', '%Agama Islam%')
            ->orWhere('kode_mapel', 'PAIBP')
            ->pluck('id');

        $paiTeacherId = Pengajaran::whereIn('mata_pelajaran_id', $mapelPaiIds)
            ->value('teacher_id');

        return $paiTeacherId ? Guru::find($paiTeacherId) : Guru::orderBy('name')->first();
    }

    protected function getSummary(): array
    {
        if ($this->cachedSummary !== null) {
            return $this->cachedSummary;
        }

        $date = $this->selectedDate ?: Carbon::today('Asia/Jakarta')->toDateString();
        $academicYears = TahunAjaran::orderBy('start_year', 'desc')->get();
        $classes = Kelas::orderBy('name', 'asc')->get();

        if (!$this->selectedAcademicYearId) {
            return $this->cachedSummary = [
                'academicYears'      => $academicYears,
                'classes'            => $classes,
                'academic_year'      => null,
                'date'               => $date,
                'date_formatted'     => Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y'),
                'is_holiday'         => false,
                'holiday_desc'       => null,
                'scheduled_days'     => app(PresensiSholatDhuhaService::class)->getScheduledDayLabels(),
                'stats'              => [],
                'classesSummary'     => [],
                'unattendedStudents' => [],
                'allStudents'        => [],
                'gradeGroups'        => [],
            ];
        }

        $summary = app(PresensiSholatDhuhaService::class)
            ->getDailySchoolSummaryData($this->selectedAcademicYearId, $date);

        $summary['academicYears'] = $academicYears;
        $summary['classes'] = $classes;

        return $this->cachedSummary = $summary;
    }

    protected function filterStudents(array $students, bool $withStatusFilter = false): array
    {
        $classFilter = $this->selectedClassFilter;
        $search = mb_strtolower(trim((string) $this->searchQuery));
        $statusFilter = $this->filterStatus;

        $filtered = [];
        foreach ($students as $st) {
            if ($classFilter !== 'all' && $st['class_id'] !== $classFilter) {
                continue;
            }
            if ($withStatusFilter && $statusFilter !== 'all' && $st['status'] !== $statusFilter) {
                continue;
            }
            if ($search !== '') {
                $haystack = mb_strtolower($st['name'] . ' ' . ($st['nisn'] ?? '') . ' ' . $st['class_name']);
                if (!str_contains($haystack, $search)) {
                    continue;
                }
            }
            $filtered[] = $st;
        }

        return $filtered;
    }

    protected function paginateStudents(array $items): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage() ?: 1;
        $perPage = max(10, min(100, (int) $this->perPage));
        $total = count($items);
        $slice = array_slice($items, ($page - 1) * $perPage, $perPage);

        return new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        );
    }

    public function exportExcel()
    {
        $summary = $this->getSummary();
        $date = $summary['date'];
        $safeDate = str_replace('-', '_', $date);

        return Excel::download(
            new RekapSholatDhuhaHarianExport(
                $date,
                $this->selectedAcademicYearId,
                $summary['stats'],
                $summary['classesSummary'],
                $summary['unattendedStudents'],
                $summary['allStudents'],
                $this->getDefaultKoordinator()
            ),
            "Rekap_Sholat_Dhuha_Harian_{$safeDate}.xlsx"
        );
    }

    public function downloadRekapKelasPdf()
    {
        $summary = $this->getSummary();
        $date = $summary['date'];
        $safeDate = str_replace('-', '_', $date);

        $pdf = Pdf::loadView('pdf.laporan-sholat-dhuha-rekap-per-kelas', [
            'stats'                 => $summary['stats'],
            'classesSummary'        => $summary['classesSummary'],
            'sekolah'               => PengaturanSekolah::current(),
            'koordinator'           => $this->getDefaultKoordinator(),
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

        return response()->streamDownload(
            fn () => print($pdf->output()),
            "Rekap_Sholat_Dhuha_Per_Kelas_{$safeDate}.pdf"
        );
    }

    public function downloadRekapHarianPdf()
    {
        $summary = $this->getSummary();
        $date = $summary['date'];
        $safeDate = str_replace('-', '_', $date);

        $pdf = Pdf::loadView('pdf.laporan-sholat-dhuha-rekap-harian', [
            'stats'                 => $summary['stats'],
            'classesSummary'        => $summary['classesSummary'],
            'gradeGroups'           => $summary['gradeGroups'],
            'sekolah'               => PengaturanSekolah::current(),
            'koordinator'           => $this->getDefaultKoordinator(),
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

        return response()->streamDownload(
            fn () => print($pdf->output()),
            "Rekap_Presensi_Sholat_Dhuha_Harian_{$safeDate}.pdf"
        );
    }

    public function render()
    {
        $summary = $this->getSummary();

        $paginatedStudents = match ($this->activeTab) {
            'belum_sholat' => $this->paginateStudents($this->filterStudents($summary['unattendedStudents'])),
            'semua_siswa'  => $this->paginateStudents($this->filterStudents($summary['allStudents'], withStatusFilter: true)),
            default        => null,
        };

        return view('livewire.portal-presensi.sholat-dhuha.dashboard-sholat-dhuha', [
            'academicYears'     => $summary['academicYears'],
            'classes'           => $summary['classes'],
            'dateFormatted'     => $summary['date_formatted'],
            'isHoliday'         => $summary['is_holiday'],
            'holidayDesc'       => $summary['holiday_desc'],
            'scheduledDays'     => $summary['scheduled_days'] ?? [],
            'stats'             => $summary['stats'],
            'classesSummary'    => $summary['classesSummary'],
            'unattendedCount'   => count($summary['unattendedStudents']),
            'paginatedStudents' => $paginatedStudents,
        ])->title('Dashboard Presensi Sholat Dhuha - Portal Presensi');
    }
}
