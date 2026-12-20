<?php

namespace App\Services;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\EnrollmentSiswa;
use App\Models\PengaturanSekolah;
use App\Models\PresensiNotificationSetting;
use App\Models\PresensiSholatDhuha;
use App\Models\TahunAjaran;
use App\Models\WhatsAppNotificationLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UnattendedSholatDhuhaNotificationService
{
    /**
     * Dispatch notification for Muslim students who haven't attended Sholat Dhuha today.
     *
     * @param string $source 'cron' | 'manual'
     */
    public function dispatch(string $source = 'cron'): array
    {
        $setting = PresensiNotificationSetting::where('status_presensi', 'sholat_dhuha')->first();

        if (! $setting) {
            return [
                'success'          => false,
                'message'          => 'Pengaturan notifikasi presensi Sholat Dhuha tidak ditemukan.',
                'dispatched'       => 0,
                'skipped'          => 0,
                'total_unattended' => 0,
                'errors'           => ['Setting sholat_dhuha not found'],
            ];
        }

        $sekolah = PengaturanSekolah::current();
        if (! $sekolah || ! (bool) ($sekolah->enable_sholat_dhuha ?? false)) {
            return [
                'success'          => false,
                'message'          => 'Fitur Presensi Sholat Dhuha sedang dinonaktifkan di Pengaturan Sekolah.',
                'dispatched'       => 0,
                'skipped'          => 0,
                'total_unattended' => 0,
                'errors'           => ['Feature disabled in school settings'],
            ];
        }

        if ($source === 'cron') {
            if (! $setting->is_active || ! $setting->is_auto_send) {
                return [
                    'success'          => false,
                    'message'          => 'Fitur notifikasi otomatis Sholat Dhuha tidak aktif.',
                    'dispatched'       => 0,
                    'skipped'          => 0,
                    'total_unattended' => 0,
                    'errors'           => [],
                ];
            }
        } else {
            if (! $setting->is_active) {
                return [
                    'success'          => false,
                    'message'          => 'Fitur notifikasi Sholat Dhuha sedang dinonaktifkan. Silakan aktifkan terlebih dahulu.',
                    'dispatched'       => 0,
                    'skipped'          => 0,
                    'total_unattended' => 0,
                    'errors'           => [],
                ];
            }
        }

        $now = Carbon::now('Asia/Jakarta');
        $todayDate = $now->toDateString();
        $dateLabel = $now->locale('id')->translatedFormat('l, d F Y');

        $dhuhaService = app(PresensiSholatDhuhaService::class);
        if (! $dhuhaService->isHariSholatDhuha($now)) {
            $holidayDesc = $dhuhaService->getHolidayDescription($now) ?? 'Bukan jadwal rutin / Hari Libur';
            return [
                'success'          => false,
                'message'          => "Hari ini bukan hari pelaksanaan Sholat Dhuha ({$holidayDesc}). Pengiriman notifikasi dibatalkan.",
                'dispatched'       => 0,
                'skipped'          => 0,
                'total_unattended' => 0,
                'errors'           => ["Bukan hari pelaksanaan Sholat Dhuha: {$holidayDesc}"],
            ];
        }

        $activeYear = TahunAjaran::where('status', 'aktif')->first()
            ?? ($sekolah->academic_year_id_active ? TahunAjaran::find($sekolah->academic_year_id_active) : null);

        if (! $activeYear) {
            return [
                'success'          => false,
                'message'          => 'Tahun ajaran aktif tidak ditemukan.',
                'dispatched'       => 0,
                'skipped'          => 0,
                'total_unattended' => 0,
                'errors'           => ['No active academic year'],
            ];
        }

        $enrollments = EnrollmentSiswa::where('academic_year_id', $activeYear->id)
            ->where('status', 'aktif')
            ->with(['siswa', 'kelas'])
            ->get();

        $alreadyAttendedStudentIds = PresensiSholatDhuha::whereDate('date', $todayDate)
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('status', ['hadir', 'ijin'])
            ->pluck('student_id')
            ->toArray();

        $dispatched = 0;
        $skipped = 0;
        $totalUnattended = 0;
        $errors = [];

        foreach ($enrollments as $enr) {
            $student = $enr->siswa;
            $kelas = $enr->kelas;

            if (! $student) {
                $skipped++;
                continue;
            }

            if (! empty($student->religion) && strtolower(trim($student->religion)) !== 'islam') {
                $skipped++;
                continue;
            }

            if (! $dhuhaService->isHariSholatDhuha($now, $enr->class_id)) {
                $skipped++;
                continue;
            }

            if (in_array($student->id, $alreadyAttendedStudentIds, true)) {
                $skipped++;
                continue;
            }

            $totalUnattended++;

            $rawPhone = $student->no_hp_orang_tua ?: $student->no_hp;
            $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone ?? '');
            if (empty($cleanPhone)) {
                $skipped++;
                continue;
            }

            if (str_starts_with($cleanPhone, '0')) {
                $cleanPhone = '62' . substr($cleanPhone, 1);
            } elseif (str_starts_with($cleanPhone, '8')) {
                $cleanPhone = '62' . $cleanPhone;
            }

            $alreadySentToday = WhatsAppNotificationLog::where('related_type', 'presensi_sholat_dhuha')
                ->where('related_id', $student->id)
                ->whereDate('created_at', $todayDate)
                ->whereIn('status', ['sent', 'pending'])
                ->exists();

            if ($alreadySentToday) {
                $skipped++;
                continue;
            }

            $waliKelas = $kelas ? $kelas->waliKelas($activeYear->id) : null;
            $namaWaliKelas = $waliKelas ? $waliKelas->name : '-';

            $message = PresensiNotificationSetting::renderTemplate('sholat_dhuha', [
                'nama_siswa'       => $student->name,
                'kelas'            => $kelas?->name ?? '-',
                'tanggal'          => $dateLabel,
                'status_kehadiran' => 'Belum Presensi Sholat Dhuha',
                'nama_wali_kelas'  => $namaWaliKelas,
            ]);

            $log = WhatsAppNotificationLog::create([
                'module'           => 'presensi',
                'recipient_type'   => 'ortu',
                'recipient_number' => $cleanPhone,
                'message'          => $message,
                'status'           => 'pending',
                'response_payload' => json_encode(['source' => $source, 'student_id' => $student->id]),
                'related_type'     => 'presensi_sholat_dhuha',
                'related_id'       => $student->id,
            ]);

            SendWhatsAppNotificationJob::dispatch(
                $cleanPhone,
                $message,
                'presensi_sholat_dhuha',
                $student->id,
                'ortu',
                $log->id
            );

            $dispatched++;
        }

        if ($source === 'cron') {
            $setting->update([
                'last_auto_send_date' => $todayDate,
            ]);
        }

        Log::info("UnattendedSholatDhuhaNotificationService [{$source}]: Dispatched {$dispatched} notifikasi (Total belum sholat: {$totalUnattended}, Dilewati: {$skipped}).");

        return [
            'success'          => true,
            'message'          => "Berhasil mendispatch {$dispatched} pesan WhatsApp ke orang tua siswa yang belum presensi Sholat Dhuha.",
            'dispatched'       => $dispatched,
            'skipped'          => $skipped,
            'total_unattended' => $totalUnattended,
            'errors'           => $errors,
        ];
    }
}
