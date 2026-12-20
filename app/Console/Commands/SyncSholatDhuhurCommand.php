<?php

namespace App\Console\Commands;

use App\Models\PengaturanSekolah;
use App\Services\KalenderSekolahService;
use App\Services\PresensiSholatDhuhurService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyncSholatDhuhurCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'presensi:sync-sholat-dhuhur
                            {--force : Jalankan paksa tanpa mengecek jam sinkronisasi atau guard cache}
                            {--date= : Tanggal spesifik yang ingin disinkronkan (format Y-m-d)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi otomatis presensi pagi (Alpa, Izin, Sakit) ke presensi sholat dhuhur sesuai jam yang diatur di Pengaturan Presensi.';

    /**
     * Execute the console command.
     */
    public function handle(PresensiSholatDhuhurService $sholatService, KalenderSekolahService $kalenderService): int
    {
        $settings = PengaturanSekolah::current();
        if ($settings && !($settings->enable_sholat_dhuhur ?? true)) {
            $this->info('Fitur Sholat Dhuhur sedang dinonaktifkan di pengaturan sekolah.');
            return self::SUCCESS;
        }

        $now = now('Asia/Jakarta');
        $dateParam = $this->option('date');
        $targetDate = $dateParam ? Carbon::parse($dateParam, 'Asia/Jakarta') : $now;
        $todayStr = $targetDate->toDateString();
        $isForce = (bool) $this->option('force');

        // 1. Cek apakah hari ini adalah hari kerja dan hari pelaksanaan sholat dhuhur
        if (!$sholatService->isHariSholatDhuhur($targetDate)) {
            $desc = $sholatService->getHolidayDescription($targetDate) ?? 'Hari Libur';
            $this->info("Tanggal {$todayStr} bukan hari pelaksanaan sholat dhuhur ({$desc}). Proses dibatalkan.");
            return self::SUCCESS;
        }

        // 2. Jika bukan mode force, cek jam sinkronisasi dari pengaturan sekolah & guard idempotency
        $syncTime = substr((string) ($settings?->sholat_dhuhur_sync_time ?: '11:00:00'), 0, 5);
        if (!$isForce) {
            $currentTimeStr = $now->format('H:i');
            if ($currentTimeStr < $syncTime) {
                // Belum waktunya sinkronisasi, diam saja agar log scheduler tidak berisik
                return self::SUCCESS;
            }

            $cacheKey = 'sholat_dhuhur_auto_sync_' . $todayStr;
            if (Cache::has($cacheKey)) {
                // Sudah disinkronkan otomatis hari ini
                return self::SUCCESS;
            }
        }

        Log::info("SyncSholatDhuhurCommand: Memulai sinkronisasi presensi pagi ke sholat dhuhur untuk tanggal {$todayStr} (Jam setting: {$syncTime}, Force: " . ($isForce ? 'YES' : 'NO') . ")");

        $result = $sholatService->syncAllClassesFromMorning($todayStr);

        // Tandai cache agar tidak dijalankan ganda hari ini
        $cacheKey = 'sholat_dhuhur_auto_sync_' . $todayStr;
        Cache::put($cacheKey, true, now('Asia/Jakarta')->endOfDay());

        Log::info("SyncSholatDhuhurCommand: Selesai. " . ($result['message'] ?? ''));

        $this->info($result['message'] ?? 'Sinkronisasi selesai.');
        return self::SUCCESS;
    }
}
