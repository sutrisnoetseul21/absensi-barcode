<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Pengumuman;
use App\Models\Peminjaman;
use App\Models\TahunAjaran;
use App\Models\LeaveRequest;
use App\Models\EnrollmentSiswa;
use App\Models\StudentProfileChangeRequest;
use App\Services\PresensiSholatDhuhaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class GuruMainDashboard extends Component
{
    public $teacher;
    public $activeAnnouncements;
    public $activeBooksCount = 0;
    public $kelasAmpuCount = 0;
    public $totalStudentsCount = 0;
    public $pendingLeaveRequestsCount = 0;
    public $approvedLeaveRequestsCount = 0;
    public $rejectedLeaveRequestsCount = 0;
    public $pendingProfileChangeCount = 0;

    // Guru Role & Assignment Flags
    public $isWaliKelasAktif = false;
    public $isWaliKelasMurni = false;
    public $canAccessIjin = false;
    public $isGuruWaliAktif = false;
    public $pendingKonsultasiCount = 0;
    public $latestPendingKonsultasi = null;
    public $canAccessBk = false;
    public $pendingBkRujukanCount = 0;

    // SPIKAP Status Flags & Metrics
    public $hasSpikapAccess = false;
    public $canViewSpikapAnalytics = false;
    public $spikapCount = 0;
    public $spikapAktifCount = 0;
    public $spikapDaruratCount = 0;

    // Multi-Portal Access Flags
    public $hasPresensiAccess = false;
    public $hasPerpusAccess = false;
    public $hasWebAccess = false;
    public $isSuperAdmin = false;

    // Jurnal Mengajar Metrics
    public $jurnalHariIniCount = 0;
    public $totalJurnalCount = 0;

    // Ekstrakurikuler & SI-WALI Analitik
    public $ekskulItems = [];
    public $canAccessEkskulCard = false;
    public $canAccessAnalitik = false;

    // Presensi Sholat Flags
    public bool $enableSholatDhuhur = true;
    public bool $enableSholatDhuha = false;
    public bool $isHariSholatDhuha = false;

    public function mount()
    {
        $user = Auth::user();
        $this->teacher = $user->teacher;

        // Check Guru Assignment Flags
        $this->isWaliKelasAktif = $user->isWaliKelasAktif();
        $this->isWaliKelasMurni = $user->isWaliKelasMurni();
        $this->canAccessIjin = $this->isWaliKelasMurni || ($user->isGuruBk() && $this->teacher?->kelasPantau()->exists());
        $this->isGuruWaliAktif = (bool) ($this->teacher?->kelompokGuruWali && $this->teacher->kelompokGuruWali->status_aktif);

        if ($this->isGuruWaliAktif && $this->teacher) {
            $pendingQuery = \App\Models\KonsultasiGuruWali::with(['siswa', 'kelompok'])
                ->where('teacher_id', $this->teacher->id)
                ->where('status_pengajuan', 'Menunggu Konfirmasi');

            $this->pendingKonsultasiCount = $pendingQuery->count();
            if ($this->pendingKonsultasiCount > 0) {
                $this->latestPendingKonsultasi = $pendingQuery->latest('created_at')->first();
            }
        }

        $this->canAccessBk = $user->canAccessPortalBk();

        if ($this->canAccessBk) {
            $bkQuery = \App\Models\JurnalGuruWali::where('rujukan_kolaborasi', 'like', '%Guru BK%')
                ->whereDoesntHave('konselingBk');
            if ($this->teacher) {
                $pantauKelasIds = $this->teacher->kelasPantau()->pluck('class_id')->toArray();
                if (!empty($pantauKelasIds)) {
                    $bkQuery->whereHas('student.enrollments', function ($q) use ($pantauKelasIds) {
                        $q->whereIn('class_id', $pantauKelasIds)->where('status', 'aktif');
                    });
                }
            }
            $this->pendingBkRujukanCount = $bkQuery->count();
        }

        // Check Multi-Portal Permissions
        $this->isSuperAdmin = $user->isSuperAdmin();
        $this->hasPresensiAccess = $this->isSuperAdmin || $user->hasRole(['admin_portal_presensi', 'petugas_presensi']);
        $this->hasPerpusAccess = $this->isSuperAdmin || $user->hasRole(['petugas_perpustakaan', 'admin_perpustakaan']);
        $this->hasWebAccess = $this->isSuperAdmin || $user->hasRole('admin_portal_web');

        // Check SPIKAP Access & Metrics
        $this->hasSpikapAccess = $user->canAccessSpikapGuru();
        $this->canViewSpikapAnalytics = $user->canViewSpikapAnalytics();

        if ($this->hasSpikapAccess) {
            $this->spikapCount = \App\Models\SpikapLaporan::forUser($user)->count();
            $this->spikapAktifCount = \App\Models\SpikapLaporan::forUser($user)->aktif()->count();
            $this->spikapDaruratCount = \App\Models\SpikapLaporan::forUser($user)->darurat()->aktif()->count();
        }

        // Fetch announcements
        $this->activeAnnouncements = Pengumuman::aktifSekarang()->latest()->get();

        $activeYear = TahunAjaran::where('status', 'aktif')->first();

        if ($this->teacher && $activeYear) {
            // Pinjaman buku pribadi guru
            $this->activeBooksCount = Peminjaman::where('peminjam_type', 'guru')
                ->where('peminjam_id', $this->teacher->id)
                ->where('status', 'dipinjam')
                ->count();

            // Dapatkan seluruh class_id binaan (Wali Kelas + Kelas Pantau BK + Pengajaran)
            $kelasWali = $this->teacher->kelasAjarans()->where('academic_year_id', $activeYear->id)->pluck('class_id')->toArray();
            $kelasPantau = $this->teacher->kelasPantau()->where('academic_year_id', $activeYear->id)->pluck('class_id')->toArray();

            $kelasAjar = [];
            foreach ($this->teacher->pengajarans()->whereHas('kelasAjaran', function($q) use ($activeYear) {
                $q->where('academic_year_id', $activeYear->id);
            })->get() as $p) {
                $kelasAjar[] = $p->kelasAjaran->class_id;
            }

            $allClassIds = array_unique(array_merge($kelasWali, $kelasPantau, $kelasAjar));
            $this->kelasAmpuCount = count($allClassIds);

            // Total siswa di kelas binaan
            $this->totalStudentsCount = EnrollmentSiswa::whereIn('class_id', $allClassIds)
                ->where('academic_year_id', $activeYear->id)
                ->where('status', 'aktif')
                ->count();

            // Hitung permohonan ijin pending hanya dari kelas Wali Kelas atau kelas Binaan BK (bukan kelas tambahan non-BK)
            $accessibleClassIds = $user->isGuruBk()
                ? array_unique(array_merge($kelasWali, $kelasPantau))
                : $kelasWali;
            if (!empty($accessibleClassIds)) {
                $this->pendingLeaveRequestsCount = LeaveRequest::where('status', 'pending')
                    ->where('academic_year_id', $activeYear->id)
                    ->whereHas('student.enrollments', function ($q) use ($accessibleClassIds, $activeYear) {
                        $q->whereIn('class_id', $accessibleClassIds)
                          ->where('academic_year_id', $activeYear->id)
                          ->where('status', 'aktif');
                    })
                    ->count();

                $this->approvedLeaveRequestsCount = LeaveRequest::where('status', 'approved')
                    ->where('academic_year_id', $activeYear->id)
                    ->whereHas('student.enrollments', function ($q) use ($accessibleClassIds, $activeYear) {
                        $q->whereIn('class_id', $accessibleClassIds)
                          ->where('academic_year_id', $activeYear->id)
                          ->where('status', 'aktif');
                    })
                    ->count();

                $this->rejectedLeaveRequestsCount = LeaveRequest::where('status', 'rejected')
                    ->where('academic_year_id', $activeYear->id)
                    ->whereHas('student.enrollments', function ($q) use ($accessibleClassIds, $activeYear) {
                        $q->whereIn('class_id', $accessibleClassIds)
                          ->where('academic_year_id', $activeYear->id)
                          ->where('status', 'aktif');
                    })
                    ->count();
            } else {
                $this->pendingLeaveRequestsCount = 0;
                $this->approvedLeaveRequestsCount = 0;
                $this->rejectedLeaveRequestsCount = 0;
            }
        }

        // Hitung ajuan perubahan profil siswa (Alamat / No. HP) yang menunggu review Wali Kelas
        if ($this->isWaliKelasAktif && $activeYear) {
            $isAdminOrBypass = $this->isSuperAdmin
                || $user->hasAnyRole(['super_admin', 'admin_presensi'])
                || $user->can('portal_guru:akses_semua_kelas');

            $profileReqQuery = StudentProfileChangeRequest::where('status', 'pending');
            if (!$isAdminOrBypass && $this->teacher) {
                $waliClassIds = array_unique(array_merge(
                    $this->teacher->kelasAjarans()->where('academic_year_id', $activeYear->id)->pluck('class_id')->toArray(),
                    $this->teacher->kelasPantau()->where('academic_year_id', $activeYear->id)->pluck('class_id')->toArray()
                ));
                if (!empty($waliClassIds)) {
                    $profileReqQuery->whereHas('student.enrollments', function ($q) use ($waliClassIds, $activeYear) {
                        $q->whereIn('class_id', $waliClassIds)
                          ->where('academic_year_id', $activeYear->id)
                          ->where('status', 'aktif');
                    });
                    $this->pendingProfileChangeCount = $profileReqQuery->count();
                } else {
                    $this->pendingProfileChangeCount = 0;
                }
            } elseif ($isAdminOrBypass) {
                $this->pendingProfileChangeCount = $profileReqQuery->count();
            }
        }

        if ($this->teacher) {
            $this->jurnalHariIniCount = \App\Models\JurnalPembelajaran::where('teacher_id', $this->teacher->id)
                ->whereDate('tanggal', today())
                ->count();
            $this->totalJurnalCount = \App\Models\JurnalPembelajaran::where('teacher_id', $this->teacher->id)
                ->count();
        }

        // Ekstrakurikuler Binaan
        $schoolSetting = \App\Models\PengaturanSekolah::current();
        $this->enableSholatDhuhur = (bool) ($schoolSetting?->enable_sholat_dhuhur ?? true);
        $this->enableSholatDhuha = (bool) ($schoolSetting?->enable_sholat_dhuha ?? false);
        $this->isHariSholatDhuha = $this->enableSholatDhuha
            && app(PresensiSholatDhuhaService::class)->isHariSholatDhuha(Carbon::today('Asia/Jakarta'));
        $enableEkskulGlobal = (bool) ($schoolSetting?->enable_ekstrakurikuler ?? true);
        $activeYearId = $schoolSetting?->academic_year_id_active ?? $activeYear?->id;
        $ekskulCollection = collect();

        if ($enableEkskulGlobal && $activeYearId) {
            $isAllEkskul = $this->isSuperAdmin || ($this->teacher && $this->teacher->canAccessAllClasses());
            if ($isAllEkskul || $this->teacher) {
                $qEkskul = \App\Models\Ekstrakurikuler::where('academic_year_id', $activeYearId)
                    ->where('status_aktif', true)
                    ->orderBy('nama_ekskul');
                if (!$isAllEkskul && $this->teacher) {
                    $qEkskul->whereHas('pembinas', fn ($q) => $q->where('teachers.id', $this->teacher->id));
                }
                $ekskulCollection = $qEkskul->get(['id', 'nama_ekskul', 'slug']);
            }
        }

        $this->ekskulItems = $ekskulCollection->map(fn ($item) => [
            'id'          => $item->id,
            'nama_ekskul' => $item->nama_ekskul,
            'slug'        => $item->slug,
        ])->values()->toArray();

        $this->canAccessEkskulCard = $enableEkskulGlobal && ($ekskulCollection->isNotEmpty() || $this->isSuperAdmin);
        $this->canAccessAnalitik = $user->hasRole(['guru_bk', 'Guru BK'])
            || ($this->teacher !== null && $this->teacher->hasJabatan(['Kepala Sekolah', 'Waka Kesiswaan', 'Wakil Kepala Sekolah Bidang Kesiswaan']));
    }

    #[Layout('components.layouts.portal')]
    public function render()
    {
        return view('livewire.guru-main-dashboard', [
            'teacher'                    => $this->teacher,
            'activeAnnouncements'        => $this->activeAnnouncements,
            'activeBooksCount'           => $this->activeBooksCount,
            'kelasAmpuCount'             => $this->kelasAmpuCount,
            'totalStudentsCount'         => $this->totalStudentsCount,
            'pendingLeaveRequestsCount'  => $this->pendingLeaveRequestsCount,
            'approvedLeaveRequestsCount' => $this->approvedLeaveRequestsCount,
            'rejectedLeaveRequestsCount' => $this->rejectedLeaveRequestsCount,
            'pendingProfileChangeCount'  => $this->pendingProfileChangeCount,
            'isWaliKelasAktif'           => $this->isWaliKelasAktif,
            'isWaliKelasMurni'           => $this->isWaliKelasMurni,
            'canAccessIjin'              => $this->canAccessIjin,
            'isGuruWaliAktif'            => $this->isGuruWaliAktif,
            'pendingKonsultasiCount'     => $this->pendingKonsultasiCount,
            'latestPendingKonsultasi'    => $this->latestPendingKonsultasi,
            'canAccessBk'                => $this->canAccessBk,
            'pendingBkRujukanCount'      => $this->pendingBkRujukanCount,
            'hasSpikapAccess'            => $this->hasSpikapAccess,
            'canViewSpikapAnalytics'     => $this->canViewSpikapAnalytics,
            'spikapCount'                => $this->spikapCount,
            'spikapAktifCount'           => $this->spikapAktifCount,
            'spikapDaruratCount'         => $this->spikapDaruratCount,
            'hasPresensiAccess'          => $this->hasPresensiAccess,
            'hasPerpusAccess'            => $this->hasPerpusAccess,
            'hasWebAccess'               => $this->hasWebAccess,
            'isSuperAdmin'               => $this->isSuperAdmin,
            'enableSholatDhuhur'         => $this->enableSholatDhuhur,
            'enableSholatDhuha'          => $this->enableSholatDhuha,
            'isHariSholatDhuha'          => $this->isHariSholatDhuha,
        ]);
    }
}
