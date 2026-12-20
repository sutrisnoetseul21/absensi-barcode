<?php

namespace App\Console\Commands;

use App\Models\PresensiNotificationSetting;
use App\Services\PresensiSholatDhuhaService;
use App\Services\UnattendedSholatDhuhaNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendUnattendedSholatDhuhaNotificationCommand extends Command
{
    protected $signature = 'presensi:send-sholat-dhuha-notification {--force : Abaikan jam cutoff untuk testing}';
    protected $description = 'Kirim notifikasi otomatis ke orang tua siswa yang belum presensi Sholat Dhuha pada hari jadwal aktif.';

    public function handle(UnattendedSholatDhuhaNotificationService $service): int
    {
        $setting = PresensiNotificationSetting::where('status_presensi', 'sholat_dhuha')->first();

        if (! $setting || ! $setting->is_active || ! $setting->is_auto_send) {
            $this->info('Notifikasi otomatis Sholat Dhuha tidak aktif.');
            return self::SUCCESS;
        }

        $now = Carbon::now('Asia/Jakarta');
        $currentTime = $now->format('H:i');
        $cutoffTime = substr((string) ($setting->auto_send_time ?? '09:30:00'), 0, 5);

        if (! $this->option('force')) {
            $cutoffToday = Carbon::today('Asia/Jakarta')->setTimeFromTimeString($cutoffTime);
            $windowEndToday = $cutoffToday->copy()->addHour();

            if ($now->lt($cutoffToday) || $now->gt($windowEndToday)) {
                $this->info("Bukan waktunya kirim notifikasi Sholat Dhuha. Waktu saat ini: {$currentTime}, Window Cutoff: {$cutoffTime}–{$windowEndToday->format('H:i')}");
                return self::SUCCESS;
            }

            $todayStr = $now->toDateString();
            if ($setting->last_auto_send_date && $setting->last_auto_send_date->toDateString() === $todayStr) {
                $this->info("Notifikasi otomatis Sholat Dhuha sudah dijalankan hari ini ({$todayStr}).");
                return self::SUCCESS;
            }

            $dhuhaService = app(PresensiSholatDhuhaService::class);
            if (! $dhuhaService->isHariSholatDhuha($now)) {
                $desc = $dhuhaService->getHolidayDescription($now) ?? 'Bukan jadwal rutin / Hari Libur';
                $this->info("Hari ini bukan hari pelaksanaan Sholat Dhuha ({$desc}). Notifikasi otomatis dibatalkan.");
                return self::SUCCESS;
            }
        }

        $this->info("Memulai pengiriman notifikasi otomatis Sholat Dhuha (Cutoff: {$cutoffTime})");

        $result = $service->dispatch('cron');

        $this->info("Selesai. Dispatched: {$result['dispatched']}, Skipped: {$result['skipped']}, Total Unattended: {$result['total_unattended']}");
        foreach ($result['errors'] as $err) {
            $this->warn($err);
        }

        return self::SUCCESS;
    }
}
