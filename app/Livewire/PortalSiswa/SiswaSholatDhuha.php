<?php

namespace App\Livewire\PortalSiswa;

use App\Models\PengaturanSekolah;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\PresensiSholatDhuha;
use App\Services\PresensiSholatDhuhaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.portal')]
class SiswaSholatDhuha extends Component
{
    public $student;
    public $enrollment;
    public $selectedMonthYear;
    public $availableMonths = [];
    public array $scheduledDays = [];
    public bool $isNonMuslim = false;

    public $daysInMonth = 0;
    public $startOfMonthOffset = 0;
    public $todayDate;

    public $monthlyStats = [
        'hadir'       => 0,
        'ijin'        => 0,
        'tidak_hadir' => 0,
        'libur'       => 0,
    ];
    public $attendanceData = [];
    public $attendancePercentage = 0;
    public $effectiveDays = 0;
    public $recentActivity = [];

    public function mount(): void
    {
        abort_if(!(PengaturanSekolah::current()?->enable_sholat_dhuha ?? false), 403, 'Fitur Sholat Dhuha sedang dinonaktifkan.');

        $this->student = Auth::user()?->student;
        if (! $this->student) {
            abort(403, 'Akses ditolak: Data siswa tidak ditemukan.');
        }

        $religion = strtolower(trim($this->student->religion ?? ''));
        $this->isNonMuslim = ! empty($this->student->religion) && $religion !== 'islam';

        $this->scheduledDays = app(PresensiSholatDhuhaService::class)->getScheduledDayLabels();
        $this->enrollment = $this->student->enrollmentAktif()->with(['kelas', 'tahunAjaran'])->first();
        $this->generateAvailableMonths();

        $currentMonthYear = date('m-Y');
        if (array_key_exists($currentMonthYear, $this->availableMonths)) {
            $this->selectedMonthYear = $currentMonthYear;
        } else {
            $this->selectedMonthYear = array_key_first($this->availableMonths) ?? date('m-Y');
        }

        $this->loadData();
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

    public function updatedSelectedMonthYear(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        if (! $this->enrollment || ! $this->selectedMonthYear) {
            return;
        }

        $parts = explode('-', $this->selectedMonthYear);
        if (count($parts) !== 2) {
            return;
        }

        $month = (int) $parts[0];
        $year = (int) $parts[1];

        $startOfMonth = Carbon::createFromDate($year, $month, 1);
        $this->daysInMonth = $startOfMonth->daysInMonth;
        $this->startOfMonthOffset = $startOfMonth->dayOfWeekIso - 1;
        $this->todayDate = Carbon::now('Asia/Jakarta')->toDateString();

        $academicYearId = $this->enrollment->academic_year_id;
        $classId = $this->enrollment->class_id;

        $dhuhaService = app(PresensiSholatDhuhaService::class);
        $this->scheduledDays = $dhuhaService->getScheduledDayLabels();

        $recordsList = PresensiSholatDhuha::where('student_id', $this->student->id)
            ->where('academic_year_id', $academicYearId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date', 'desc')
            ->get();

        $records = $recordsList->keyBy(fn ($item) => Carbon::parse($item->date)->day);

        $morningRecords = Presensi::where('student_id', $this->student->id)
            ->where('academic_year_id', $academicYearId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->date)->day);

        $this->attendanceData = [];
        $this->recentActivity = $this->isNonMuslim ? [] : $recordsList->take(5)->values()->all();
        $stats = [
            'hadir'       => 0,
            'ijin'        => 0,
            'tidak_hadir' => 0,
            'libur'       => 0,
        ];
        $effectiveDays = 0;

        for ($d = 1; $d <= $this->daysInMonth; $d++) {
            $dateObj = Carbon::createFromDate($year, $month, $d);
            $dateStr = $dateObj->toDateString();
            $isEffective = $dhuhaService->isHariSholatDhuha($dateObj, $classId);
            $rec = $records->get($d);

            if ($this->isNonMuslim) {
                $status = $isEffective ? 'non_muslim' : 'libur';
                $keterangan = $isEffective
                    ? 'Non-Muslim — tidak wajib Sholat Dhuha'
                    : ($dhuhaService->getHolidayDescription($dateObj, $classId) ?: 'Bukan Jadwal');
                if (! $isEffective) {
                    $stats['libur']++;
                }
            } elseif (! $isEffective && ! $rec) {
                $desc = $dhuhaService->getHolidayDescription($dateObj, $classId);
                $status = 'libur';
                $keterangan = $desc ?: 'Bukan Jadwal Sholat Dhuha';
                $stats['libur']++;
            } else {
                $effectiveDays++;

                if ($rec) {
                    $status = $rec->status;
                    $keterangan = $rec->keterangan;
                } else {
                    $morning = $morningRecords->get($d);
                    if ($morning && $morning->status === 'alpa') {
                        $status = 'tidak_hadir';
                        $keterangan = 'Alpa (Sinkron Presensi Pagi)';
                    } elseif ($morning && in_array($morning->status, ['izin', 'sakit'], true)) {
                        $status = 'ijin';
                        $keterangan = ucfirst($morning->status) . ' (Sinkron Presensi Pagi)';
                    } elseif ($dateStr <= $this->todayDate) {
                        $status = 'tidak_hadir';
                        $keterangan = 'Belum Ada Presensi';
                    } else {
                        $status = 'belum';
                        $keterangan = 'Mendatang';
                    }
                }

                if (in_array($status, ['hadir', 'ijin', 'tidak_hadir'], true)) {
                    $stats[$status]++;
                }
            }

            $this->attendanceData[$d] = [
                'day'        => $d,
                'date'       => $dateStr,
                'status'     => $status,
                'keterangan' => $keterangan ?? '',
                'day_name'   => $dateObj->locale('id')->translatedFormat('l'),
            ];
        }

        $this->monthlyStats = $stats;
        $this->effectiveDays = $effectiveDays;
        $this->attendancePercentage = (! $this->isNonMuslim && $effectiveDays > 0)
            ? round(($stats['hadir'] / $effectiveDays) * 100, 1)
            : 0;
    }

    public function render()
    {
        $pengumuman = Pengumuman::aktifSekarang()
            ->orderBy('urutan')
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('livewire.portal-siswa.siswa-sholat-dhuha', [
            'pengumuman' => $pengumuman,
        ])->title('Presensi Sholat Dhuha - Portal Siswa');
    }
}
