<?php

namespace App\Console\Commands;

use App\Models\PengaturanSekolah;
use App\Services\PresensiSholatDhuhaService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyncSholatDhuhaCommand extends Command
{
    protected $signature = 'presensi:sync-sholat-dhuha
                            {--force : Jalankan paksa tanpa mengecek jam sinkronisasi atau guard cache}
                            {--date= : Tanggal spesifik yang ingin disinkronkan (format Y-m-d)}';

    protected $description = 'Sinkronisasi otomatis presensi pagi (Alpa, Izin, Sakit) ke presensi sholat dhuha sesuai jam yang diatur di Pengaturan Presensi dan hari jadwal mingguan.';

    public function handle(PresensiSholatDhuhaService $dhuhaService): int
    {
        $settings = PengaturanSekolah::current();
        if (! $settings || ! (bool) ($settings->enable_sholat_dhuha ?? false)) {
            $this->info('Fitur Sholat Dhuha sedang dinonaktifkan di pengaturan sekolah.');
            return self::SUCCESS;
        }

        $now = now('Asia/Jakarta');
        $dateParam = $this->option('date');
        $targetDate = $dateParam ? Carbon::parse($dateParam, 'Asia/Jakarta') : $now;
        $todayStr = $targetDate->toDateString();
        $isForce = (bool) $this->option('force');

        // 1. Cek apakah tanggal masuk checklist jadwal mingguan & bukan hari libur
        if (! $dhuhaService->isHariSholatDhuha($targetDate)) {
            $desc = $dhuhaService->getHolidayDescription($targetDate) ?? 'Bukan jadwal rutin / Hari Libur';
            $this->info("Tanggal {$todayStr} bukan hari pelaksanaan Sholat Dhuha ({$desc}). Proses dibatalkan.");
            return self::SUCCESS;
        }

        // 2. Jika bukan mode force, cek jam sinkronisasi dari pengaturan sekolah & guard idempotency
        $syncTime = substr((string) ($settings->sholat_dhuha_sync_time ?: '09:00:00'), 0, 5);
        if (! $isForce) {
            $currentTimeStr = $now->format('H:i');
            if ($currentTimeStr < $syncTime) {
                return self::SUCCESS;
            }

            $cacheKey = 'sholat_dhuha_auto_sync_' . $todayStr;
            if (Cache::has($cacheKey)) {
                return self::SUCCESS;
            }
        }

        Log::info("SyncSholatDhuhaCommand: Memulai sinkronisasi presensi pagi ke Sholat Dhuha untuk {$todayStr} (Jam setting: {$syncTime}, Force: " . ($isForce ? 'YES' : 'NO') . ')');

        $result = $dhuhaService->syncAllClassesFromMorning($todayStr);

        $cacheKey = 'sholat_dhuha_auto_sync_' . $todayStr;
        Cache::put($cacheKey, true, now('Asia/Jakarta')->endOfDay());

        Log::info('SyncSholatDhuhaCommand: Selesai. ' . ($result['message'] ?? ''));

        $this->info($result['message'] ?? 'Sinkronisasi Sholat Dhuha selesai.');
        return self::SUCCESS;
    }
}
