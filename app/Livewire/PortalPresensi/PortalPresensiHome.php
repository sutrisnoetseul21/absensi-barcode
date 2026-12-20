<?php

namespace App\Livewire\PortalPresensi;

use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerPertemuan;
use App\Models\EkstrakurikulerPresensi;
use App\Models\EkstrakurikulerSiswa;
use App\Models\EnrollmentSiswa;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Presensi;
use App\Models\PresensiSholatDhuha;
use App\Models\PresensiSholatDhuhur;
use App\Models\TahunAjaran;
use App\Services\KalenderSekolahService;
use App\Services\PresensiSholatDhuhaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.portal')]
class PortalPresensiHome extends Component
{
    public function render()
    {
        $user = Auth::user();
        $today = Carbon::today('Asia/Jakarta');
        $todayStr = $today->toDateString();
        $todayFormatted = $today->copy()->locale('id')->translatedFormat('l, d F Y');

        $settings = PengaturanSekolah::current();
        $activeYear = TahunAjaran::where('status', 'aktif')->first()
            ?? ($settings?->academic_year_id_active ? TahunAjaran::find($settings->academic_year_id_active) : null)
            ?? TahunAjaran::orderBy('start_year', 'desc')->first();

        $academicYearId = $activeYear?->id;

        $kalenderService = app(KalenderSekolahService::class);
        $isHariSekolah = $kalenderService->isHariSekolah($today, null);
        $isHoliday = !$isHariSekolah;
        $holidayDesc = null;
        if ($isHoliday) {
            $holidayDesc = HariLibur::hariIni($todayStr, null)->first()?->description ?? 'Hari Libur Rutin';
        }

        // Ringkasan kecil Presensi Kehadiran Hari Ini (fokus absen datang)
        $totalSiswa = 0;
        $kehadiranStats = [
            'total'          => 0,
            'sudah_presensi' => 0,
            'hadir'          => 0,
            'telat'          => 0,
            'izin_sakit_alpa'=> 0,
            'belum_hadir'    => 0,
            'persentase'     => 0,
        ];

        $enableSholatDhuhur = (bool) ($settings?->enable_sholat_dhuhur ?? true);
        $enableSholatDhuha = (bool) ($settings?->enable_sholat_dhuha ?? false);
        $enableEkstrakurikuler = (bool) ($settings?->enable_ekstrakurikuler ?? true);
        $dhuhurStats = [
            'wajib'          => 0,
            'hadir'          => 0,
            'izin_halangan'  => 0,
            'tidak_hadir'    => 0,
            'belum'          => 0,
            'persentase'     => 0,
        ];
        $dhuhaStats = [
            'wajib'          => 0,
            'hadir'          => 0,
            'izin_halangan'  => 0,
            'tidak_hadir'    => 0,
            'belum'          => 0,
            'persentase'     => 0,
            'is_scheduled'   => false,
        ];
        $dhuhaScheduleLabels = [];
        $ekskulStats = [
            'ekskul_aktif'   => 0,
            'total_anggota'  => 0,
            'sesi_hari_ini'  => 0,
            'hadir_hari_ini' => 0,
        ];
        $activeEkskuls = collect();

        if ($academicYearId) {
            $totalSiswa = EnrollmentSiswa::where('academic_year_id', $academicYearId)
                ->where('status', 'aktif')
                ->count();

            $attCounts = Presensi::where('academic_year_id', $academicYearId)
                ->whereDate('date', $todayStr)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $hadir = (int) ($attCounts['hadir'] ?? 0);
            $telat = (int) ($attCounts['telat'] ?? 0);
            $izin = (int) ($attCounts['izin'] ?? 0);
            $sakit = (int) ($attCounts['sakit'] ?? 0);
            $alpa = (int) ($attCounts['alpa'] ?? 0);

            $sudahPresensi = $hadir + $telat;
            $izinSakitAlpa = $izin + $sakit + $alpa;
            $belumHadir = max(0, $totalSiswa - ($sudahPresensi + $izinSakitAlpa));

            $kehadiranStats = [
                'total'           => $totalSiswa,
                'sudah_presensi'  => $sudahPresensi,
                'hadir'           => $hadir,
                'telat'           => $telat,
                'izin_sakit_alpa' => $izinSakitAlpa,
                'belum_hadir'     => $belumHadir,
                'persentase'      => $totalSiswa > 0 ? round(($sudahPresensi / $totalSiswa) * 100) : 0,
            ];

            if ($enableSholatDhuhur) {
                $totalWajibSholat = EnrollmentSiswa::where('academic_year_id', $academicYearId)
                    ->where('status', 'aktif')
                    ->whereHas('siswa', function ($q) {
                        $q->whereNull('religion')
                            ->orWhere('religion', '')
                            ->orWhereRaw("LOWER(TRIM(religion)) = 'islam'");
                    })
                    ->count();

                $dhuhurCounts = PresensiSholatDhuhur::where('academic_year_id', $academicYearId)
                    ->whereDate('date', $todayStr)
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status');

                $dHadir = (int) ($dhuhurCounts['hadir'] ?? 0);
                $dIzinHalangan = (int) ($dhuhurCounts['ijin'] ?? 0);
                $dTidakHadir = (int) ($dhuhurCounts['tidak_hadir'] ?? 0);
                $dBelum = max(0, $totalWajibSholat - ($dHadir + $dIzinHalangan + $dTidakHadir));

                $dhuhurStats = [
                    'wajib'         => $totalWajibSholat,
                    'hadir'         => $dHadir,
                    'izin_halangan' => $dIzinHalangan,
                    'tidak_hadir'   => $dTidakHadir,
                    'belum'         => $dBelum,
                    'persentase'    => $totalWajibSholat > 0 ? round(($dHadir / $totalWajibSholat) * 100) : 0,
                ];
            }

            if ($enableSholatDhuha) {
                $dhuhaService = app(PresensiSholatDhuhaService::class);
                $dhuhaScheduleLabels = $dhuhaService->getScheduledDayLabels();
                $isDhuhaScheduledToday = $dhuhaService->isHariSholatDhuha($today);

                $totalWajibDhuha = EnrollmentSiswa::where('academic_year_id', $academicYearId)
                    ->where('status', 'aktif')
                    ->whereHas('siswa', function ($q) {
                        $q->whereNull('religion')
                            ->orWhere('religion', '')
                            ->orWhereRaw("LOWER(TRIM(religion)) = 'islam'");
                    })
                    ->count();

                $dhuhaCounts = PresensiSholatDhuha::where('academic_year_id', $academicYearId)
                    ->whereDate('date', $todayStr)
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status');

                $dhHadir = (int) ($dhuhaCounts['hadir'] ?? 0);
                $dhIzinHalangan = (int) ($dhuhaCounts['ijin'] ?? 0);
                $dhTidakHadir = (int) ($dhuhaCounts['tidak_hadir'] ?? 0);
                $dhBelum = $isDhuhaScheduledToday
                    ? max(0, $totalWajibDhuha - ($dhHadir + $dhIzinHalangan + $dhTidakHadir))
                    : 0;

                $dhuhaStats = [
                    'wajib'         => $totalWajibDhuha,
                    'hadir'         => $dhHadir,
                    'izin_halangan' => $dhIzinHalangan,
                    'tidak_hadir'   => $dhTidakHadir,
                    'belum'         => $dhBelum,
                    'persentase'    => $totalWajibDhuha > 0 ? round(($dhHadir / $totalWajibDhuha) * 100) : 0,
                    'is_scheduled'  => $isDhuhaScheduledToday,
                ];
            }

            if ($enableEkstrakurikuler) {
                $activeEkskuls = Ekstrakurikuler::where('academic_year_id', $academicYearId)
                    ->where('status_aktif', true)
                    ->orderBy('nama_ekskul')
                    ->get(['id', 'nama_ekskul', 'slug']);

                $ekskulIds = $activeEkskuls->pluck('id');
                $totalAnggotaEkskul = $ekskulIds->isNotEmpty()
                    ? EkstrakurikulerSiswa::whereIn('ekstrakurikuler_id', $ekskulIds)->where('status_aktif', true)->count()
                    : 0;
                $todayPertemuanIds = $ekskulIds->isNotEmpty()
                    ? EkstrakurikulerPertemuan::whereIn('ekstrakurikuler_id', $ekskulIds)->whereDate('tanggal', $todayStr)->pluck('id')
                    : collect();
                $hadirEkskulToday = $todayPertemuanIds->isNotEmpty()
                    ? EkstrakurikulerPresensi::whereIn('pertemuan_id', $todayPertemuanIds)->where('status', 'hadir')->count()
                    : 0;

                $ekskulStats = [
                    'ekskul_aktif'   => $activeEkskuls->count(),
                    'total_anggota'  => $totalAnggotaEkskul,
                    'sesi_hari_ini'  => $todayPertemuanIds->count(),
                    'hadir_hari_ini' => $hadirEkskulToday,
                ];
            }
        }

        $totalKelas = Kelas::count();
        $kioskKehadiranUrl = ($settings?->barcode_scan_mode ?? 'nisn') === 'nis'
            ? route('kiosk.scan-nis')
            : route('kiosk.scan');

        return view('livewire.portal-presensi.portal-presensi-home', [
            'userName'              => $user?->name ?? 'Admin Presensi',
            'todayFormatted'        => $todayFormatted,
            'activeYearName'        => $activeYear?->name ?? '-',
            'isHoliday'             => $isHoliday,
            'holidayDesc'           => $holidayDesc,
            'kehadiranStats'        => $kehadiranStats,
            'dhuhurStats'           => $dhuhurStats,
            'dhuhaStats'            => $dhuhaStats,
            'dhuhaScheduleLabels'   => $dhuhaScheduleLabels,
            'enableSholatDhuhur'    => $enableSholatDhuhur,
            'enableSholatDhuha'     => $enableSholatDhuha,
            'enableEkstrakurikuler' => $enableEkstrakurikuler,
            'ekskulStats'           => $ekskulStats,
            'activeEkskuls'         => $activeEkskuls,
            'enableCheckout'        => (bool) ($settings?->enable_checkout ?? true),
            'checkinTime'           => substr((string) ($settings?->checkin_time ?? '07:00'), 0, 5),
            'workDaysLabel'         => ($settings?->work_days_type ?? '5_hari') === '6_hari' ? '6 Hari Kerja' : '5 Hari Kerja',
            'totalKelas'            => $totalKelas,
            'kioskKehadiranUrl'     => $kioskKehadiranUrl,
        ])->title('Dashboard Utama - Portal Presensi');
    }
}
