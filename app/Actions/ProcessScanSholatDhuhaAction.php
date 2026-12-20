<?php

namespace App\Actions;

use App\Models\LogScan;
use App\Models\PresensiSholatDhuha;
use App\Models\Siswa;
use App\Services\PresensiSholatDhuhaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ProcessScanSholatDhuhaAction
{
    public function execute(string $barcode, ?string $ipAddress = null): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $date = $now->toDateString();

        // 1. Debounce atomik (Mencegah double-request di level server)
        if (! Cache::add('scan_lock_dhuha:' . $barcode, true, 3)) {
            return ['status' => 'duplicate_request', 'message' => 'Sedang memproses barcode, mohon tunggu...'];
        }

        // 2. Pencarian Siswa (ID, NISN, NIS, atau barcode_code)
        $siswa = Siswa::with(['enrollmentAktif.kelas', 'enrollmentAktif.tahunAjaran', 'presensiProfile'])
            ->where(function ($query) use ($barcode) {
                $query->where('id', $barcode)
                      ->orWhere('nisn', $barcode)
                      ->orWhere('nis', $barcode)
                      ->orWhereHas('presensiProfile', function ($subQuery) use ($barcode) {
                          $subQuery->where('barcode_code', $barcode);
                      });
            })->first();

        if (! $siswa) {
            $this->logAttempt($barcode, null, 'not_found', $now, $ipAddress);
            return [
                'status'  => 'not_found',
                'message' => 'Kartu atau nomor NIS/NISN tidak dikenali di sistem.',
            ];
        }

        $enrollment = $siswa->enrollmentAktif;
        if (! $enrollment) {
            $this->logAttempt($barcode, $siswa->id, 'not_found', $now, $ipAddress);
            return [
                'status'  => 'not_found',
                'message' => 'Siswa ' . $siswa->name . ' tidak memiliki pendaftaran kelas aktif.',
            ];
        }

        $classId = $enrollment->class_id;
        $academicYearId = $enrollment->academic_year_id;
        $className = $enrollment->kelas?->name ?? 'Kelas';

        // 3. Pengecekan Agama — hanya siswa Islam yang wajib sholat dhuha
        $religion = strtolower(trim($siswa->religion ?? ''));
        $isMuslim = empty($siswa->religion) || $religion === 'islam';

        if (! $isMuslim) {
            $this->logAttempt($barcode, $siswa->id, 'non_muslim', $now, $ipAddress);
            return [
                'status'  => 'non_muslim',
                'message' => 'Siswa ' . $siswa->name . ' beragama ' . $siswa->religion . '. Presensi sholat dhuha hanya untuk siswa Muslim.',
                'student' => [
                    'id'         => $siswa->id,
                    'name'       => $siswa->name,
                    'nisn'       => $siswa->nisn,
                    'nis'        => $siswa->nis,
                    'class'      => $className,
                    'gender'     => $siswa->gender,
                    'religion'   => $siswa->religion,
                    'avatar_url' => $siswa->photo_path ? asset('storage/' . $siswa->photo_path) : null,
                ],
                'time' => $now->format('H:i:s'),
                'date' => $now->translatedFormat('l, d F Y'),
            ];
        }

        $dhuhaService = app(PresensiSholatDhuhaService::class);

        // 4. Pengecekan Jadwal Mingguan & Hari Libur
        if (! $dhuhaService->isHariSholatDhuha($now, $classId)) {
            $holidayDesc = $dhuhaService->getHolidayDescription($now, $classId);
            $msg = $holidayDesc
                ? 'Hari ini tidak dijadwalkan Sholat Dhuha: ' . $holidayDesc
                : 'Hari ini bukan jadwal pelaksanaan Sholat Dhuha.';

            $this->logAttempt($barcode, $siswa->id, 'holiday', $now, $ipAddress);

            return [
                'status'  => 'holiday',
                'message' => $msg,
                'student' => [
                    'id'         => $siswa->id,
                    'name'       => $siswa->name,
                    'nisn'       => $siswa->nisn,
                    'nis'        => $siswa->nis,
                    'class'      => $className,
                    'gender'     => $siswa->gender,
                    'avatar_url' => $siswa->photo_path ? asset('storage/' . $siswa->photo_path) : null,
                ],
                'time' => $now->format('H:i:s'),
                'date' => $now->translatedFormat('l, d F Y'),
            ];
        }

        // 5. Pengecekan Rentang Jam Scan Sholat Dhuha (opsional/nullable)
        $settings = \App\Models\PengaturanSekolah::current();
        if ($settings) {
            $windowCheck = $settings->checkSholatScanWindow('dhuha', $now);
            if (! $windowCheck['allowed']) {
                $this->logAttempt($barcode, $siswa->id, 'outside_window', $now, $ipAddress);

                return [
                    'status'  => 'outside_window',
                    'message' => $windowCheck['message'],
                    'student' => [
                        'id'         => $siswa->id,
                        'name'       => $siswa->name,
                        'nisn'       => $siswa->nisn,
                        'nis'        => $siswa->nis,
                        'class'      => $className,
                        'gender'     => $siswa->gender,
                        'avatar_url' => $siswa->photo_path ? asset('storage/' . $siswa->photo_path) : null,
                    ],
                    'time' => $now->format('H:i:s'),
                    'date' => $now->translatedFormat('l, d F Y'),
                ];
            }
        }

        // 6. Pengecekan apakah sudah scan sholat dhuha hari ini
        $existing = PresensiSholatDhuha::where('student_id', $siswa->id)
            ->whereDate('date', $date)
            ->first();

        if ($existing && $existing->status === 'hadir') {
            $this->logAttempt($barcode, $siswa->id, 'already_scanned', $now, $ipAddress);

            return [
                'status'  => 'already_scanned',
                'message' => 'Siswa sudah tercatat Hadir Sholat Dhuha hari ini.',
                'student' => [
                    'id'         => $siswa->id,
                    'name'       => $siswa->name,
                    'nisn'       => $siswa->nisn,
                    'nis'        => $siswa->nis,
                    'class'      => $className,
                    'gender'     => $siswa->gender,
                    'avatar_url' => $siswa->photo_path ? asset('storage/' . $siswa->photo_path) : null,
                ],
                'time' => Carbon::parse($existing->updated_at)->format('H:i:s'),
                'date' => $now->translatedFormat('l, d F Y'),
            ];
        }

        // 6. Simpan / Perbarui Presensi Sholat Dhuha
        $teacherId = Auth::user()?->teacher?->id;

        PresensiSholatDhuha::updateOrCreate(
            [
                'student_id' => $siswa->id,
                'date'       => $date,
            ],
            [
                'academic_year_id'    => $academicYearId,
                'class_id'            => $classId,
                'enrollment_id'       => $enrollment->id,
                'status'              => 'hadir',
                'keterangan'          => 'Scan Kiosk',
                'input_by_teacher_id' => $teacherId,
            ]
        );

        $this->logAttempt($barcode, $siswa->id, 'success', $now, $ipAddress);

        return [
            'status'  => 'success',
            'message' => 'Presensi Sholat Dhuha Berhasil Dicatat!',
            'student' => [
                'id'         => $siswa->id,
                'name'       => $siswa->name,
                'nisn'       => $siswa->nisn,
                'nis'        => $siswa->nis,
                'class'      => $className,
                'gender'     => $siswa->gender,
                'avatar_url' => $siswa->photo_path ? asset('storage/' . $siswa->photo_path) : null,
            ],
            'time' => $now->format('H:i:s'),
            'date' => $now->translatedFormat('l, d F Y'),
        ];
    }

    private function logAttempt(string $barcode, ?string $studentId, string $status, Carbon $timestamp, ?string $ipAddress): void
    {
        try {
            LogScan::create([
                'barcode_code' => $barcode,
                'student_id'   => $studentId,
                'status'       => 'dhuha_' . $status,
                'ip_address'   => $ipAddress,
                'scan_time'    => $timestamp,
            ]);
        } catch (\Throwable $e) {
            // Log silently
        }
    }
}
