<?php

namespace App\Services\DapodikBridge;

use App\Models\Siswa;

class DapodikAlamatSyncService
{
    /**
     * Lengkapi kolom students.address (RT/RW/Dusun/Desa/Kecamatan/Kode Pos) dari Excel daftar_pd-*.xlsx.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function sync(array $items): array
    {
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($items as $idx => $raw) {
            $pdId = DapodikNormalizer::cleanString($raw['peserta_didik_id'] ?? $raw['dapodik_id'] ?? null);
            $nisn = DapodikNormalizer::cleanDigits($raw['nisn'] ?? null);

            if ($pdId === null && $nisn === null) {
                $skipped++;
                $errors[] = "Baris #{$idx}: nisn / peserta_didik_id kosong.";
                continue;
            }

            $address = DapodikNormalizer::buildAddress($raw);
            if ($address === null) {
                $skipped++;
                continue;
            }

            $siswa = null;
            if ($pdId !== null) {
                $siswa = Siswa::where('dapodik_id', $pdId)->first();
            }
            if (! $siswa && $nisn !== null) {
                $siswa = Siswa::where('nisn', $nisn)->first();
            }

            if (! $siswa) {
                $skipped++;
                continue;
            }

            if ((string) $siswa->address === $address) {
                $skipped++;
                continue;
            }

            $siswa->update(['address' => $address]);
            $updated++;
        }

        return [
            'total_received' => count($items),
            'created'        => 0,
            'updated'        => $updated,
            'skipped'        => $skipped,
            'conflicts'      => 0,
            'errors'         => count($errors),
            'error_details'  => array_slice($errors, 0, 20),
        ];
    }
}
