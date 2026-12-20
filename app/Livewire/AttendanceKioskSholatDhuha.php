<?php

namespace App\Livewire;

use App\Models\PengaturanSekolah;
use App\Models\PresensiSholatDhuha;
use App\Services\PresensiSholatDhuhaService;
use Carbon\Carbon;
use Livewire\Component;

class AttendanceKioskSholatDhuha extends Component
{
    public function mount(): void
    {
        abort_if(!(PengaturanSekolah::current()?->enable_sholat_dhuha ?? false), 403, 'Fitur Sholat Dhuha sedang dinonaktifkan.');
    }

    public function render()
    {
        $settings = PengaturanSekolah::current();
        $now = Carbon::now('Asia/Jakarta');
        $service = app(PresensiSholatDhuhaService::class);

        $isHariSholat = $service->isHariSholatDhuha($now);
        $holidayDesc = $service->getHolidayDescription($now);
        $scheduledDayLabels = $service->getScheduledDayLabels();

        $todayScannedCount = PresensiSholatDhuha::whereDate('date', $now->toDateString())
            ->where('status', 'hadir')
            ->count();

        $recentScans = PresensiSholatDhuha::with(['siswa', 'kelas'])
            ->whereDate('date', $now->toDateString())
            ->where('status', 'hadir')
            ->orderBy('updated_at', 'desc')
            ->take(10)
            ->get();

        return view('livewire.attendance-kiosk-sholat-dhuha', [
            'settings'           => $settings,
            'isHariSholat'       => $isHariSholat,
            'holidayDesc'        => $holidayDesc,
            'scheduledDayLabels' => $scheduledDayLabels,
            'todayScannedCount'  => $todayScannedCount,
            'recentScans'        => $recentScans,
            'now'                => $now,
        ])->title('Kiosk Presensi Sholat Dhuha - ' . ($settings->school_name ?? 'Sekolah'));
    }
}
