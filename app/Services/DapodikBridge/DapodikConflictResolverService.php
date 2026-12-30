<?php

namespace App\Services\DapodikBridge;

use App\Models\DapodikNisnConflict;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DapodikConflictResolverService
{
    /**
     * Gabungkan konflik NISN VervalPD: update students.nisn, students.dapodik_id,
     * student_presensi_profiles.barcode_code (jika masih sama dengan NISN lama),
     * dan users.email (jika masih format sintetis lama).
     */
    public function merge(DapodikNisnConflict $conflict, ?string $resolvedByUserId = null): Siswa
    {
        if ($conflict->status !== DapodikNisnConflict::STATUS_PENDING) {
            throw new RuntimeException('Konflik NISN ini sudah diselesaikan sebelumnya.');
        }

        return DB::transaction(function () use ($conflict, $resolvedByUserId): Siswa {
            $siswa = Siswa::withTrashed()->findOrFail($conflict->student_id);
            $oldNisn = $siswa->nisn;
            $newNisn = $conflict->incoming_nisn;

            $nisnTaken = Siswa::withTrashed()
                ->where('nisn', $newNisn)
                ->where('id', '!=', $siswa->id)
                ->exists();

            if ($nisnTaken) {
                throw new RuntimeException("NISN baru ({$newNisn}) sudah dipakai oleh siswa lain.");
            }

            if (! empty($conflict->dapodik_id)) {
                $dapodikTaken = Siswa::withTrashed()
                    ->where('dapodik_id', $conflict->dapodik_id)
                    ->where('id', '!=', $siswa->id)
                    ->exists();
                if ($dapodikTaken) {
                    throw new RuntimeException("dapodik_id ({$conflict->dapodik_id}) sudah terikat ke siswa lain.");
                }
                $siswa->dapodik_id = $conflict->dapodik_id;
            }

            $siswa->nisn = $newNisn;
            $siswa->save();

            // Update barcode presensi jika sebelumnya mengikuti NISN lama
            $profile = $siswa->presensiProfile;
            if ($profile && $profile->barcode_code === $oldNisn) {
                $profile->update(['barcode_code' => $newNisn]);
            }

            // Update email sintetis user jika sebelumnya memakai NISN lama
            $user = $siswa->user;
            if ($user && $user->email === "{$oldNisn}@siswa.sekolah.local") {
                $newEmail = "{$newNisn}@siswa.sekolah.local";
                if (! User::where('email', $newEmail)->where('id', '!=', $user->id)->exists()) {
                    $user->update(['email' => $newEmail]);
                }
            }

            $conflict->update([
                'status'      => DapodikNisnConflict::STATUS_MERGED,
                'resolved_by' => $resolvedByUserId,
                'resolved_at' => now(),
            ]);

            return $siswa->fresh();
        });
    }

    public function ignore(DapodikNisnConflict $conflict, ?string $resolvedByUserId = null): DapodikNisnConflict
    {
        $conflict->update([
            'status'      => DapodikNisnConflict::STATUS_IGNORED,
            'resolved_by' => $resolvedByUserId,
            'resolved_at' => now(),
        ]);

        return $conflict;
    }
}
