<?php

namespace App\Services\DapodikBridge;

use App\Models\PengaturanSekolah;
use Illuminate\Support\Facades\Cache;

class DapodikSekolahSyncService
{
    /**
     * Sinkronisasi profil sekolah dari getSekolah ke school_settings tanpa menimpa aset/tema/key.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function sync(array $payload): array
    {
        $settings = PengaturanSekolah::first();
        $created = false;

        if (! $settings) {
            $settings = new PengaturanSekolah();
            $settings->principal_name = 'Kepala Sekolah';
            $created = true;
        }

        $changes = [];

        $nama = DapodikNormalizer::cleanString($payload['nama'] ?? null);
        if ($nama !== null && $settings->school_name !== $nama) {
            $settings->school_name = $nama;
            $changes[] = 'school_name';
        }

        $npsn = DapodikNormalizer::cleanDigits($payload['npsn'] ?? null);
        if ($npsn !== null && empty($settings->school_npsn)) {
            $settings->school_npsn = $npsn;
            $changes[] = 'school_npsn';
        }

        $address = DapodikNormalizer::buildAddress($payload);
        if ($address !== null && $settings->school_address !== $address) {
            $settings->school_address = $address;
            $changes[] = 'school_address';
        }

        $email = DapodikNormalizer::cleanString($payload['email'] ?? null);
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) && $settings->school_email !== $email) {
            $settings->school_email = $email;
            $changes[] = 'school_email';
        }

        $phone = DapodikNormalizer::cleanString($payload['nomor_telepon'] ?? null);
        if ($phone !== null && $settings->school_phone !== $phone) {
            $settings->school_phone = $phone;
            $changes[] = 'school_phone';
        }

        $kab = DapodikNormalizer::cleanString($payload['kabupaten_kota'] ?? null);
        if ($kab !== null && empty($settings->kota)) {
            $cleanKota = trim(preg_replace('/^(kab\.?|kabupaten|kota)\s+/i', '', $kab) ?? $kab);
            if ($cleanKota !== '') {
                $settings->kota = $cleanKota;
                $changes[] = 'kota';
            }
        }

        $level = $this->mapSchoolLevel(
            $payload['bentuk_pendidikan_id_str'] ?? null,
            $payload['bentuk_pendidikan_id'] ?? null
        );
        if ($level !== null && $settings->school_level !== $level) {
            $settings->school_level = $level;
            $changes[] = 'school_level';
        }

        $status = $this->mapSchoolStatus(
            $payload['status_sekolah_str'] ?? null,
            $payload['status_sekolah'] ?? null
        );
        if ($status !== null && $settings->school_status !== $status) {
            $settings->school_status = $status;
            $changes[] = 'school_status';
        }

        if ($created || ! empty($changes)) {
            $settings->save();
            Cache::forget('public_pengaturan_sekolah');
        }

        return [
            'total_received' => 1,
            'created'        => $created ? 1 : 0,
            'updated'        => (! $created && ! empty($changes)) ? 1 : 0,
            'skipped'        => (! $created && empty($changes)) ? 1 : 0,
            'conflicts'      => 0,
            'errors'         => 0,
            'changed_fields' => $changes,
            'school'         => [
                'school_name'    => $settings->school_name,
                'school_npsn'    => $settings->school_npsn,
                'school_address' => $settings->school_address,
                'school_level'   => $settings->school_level,
                'school_status'  => $settings->school_status,
            ],
        ];
    }

    private function mapSchoolLevel(mixed $str, mixed $id): ?string
    {
        $upper = strtoupper((string) ($str ?? ''));
        if (str_contains($upper, 'SMK')) {
            return 'SMK';
        }
        if (str_contains($upper, 'SMA') || str_contains($upper, 'MA')) {
            return 'SMA';
        }
        if (str_contains($upper, 'SMP') || str_contains($upper, 'MTS')) {
            return 'SMP';
        }
        if (str_contains($upper, 'SD') || str_contains($upper, 'MI')) {
            return 'SD';
        }

        return match ((int) $id) {
            5 => 'SD',
            6 => 'SMP',
            13 => 'SMA',
            15 => 'SMK',
            default => null,
        };
    }

    private function mapSchoolStatus(mixed $str, mixed $code): ?string
    {
        $lower = strtolower((string) ($str ?? ''));
        if (str_contains($lower, 'negeri') || (string) $code === '1') {
            return 'negeri';
        }
        if (str_contains($lower, 'swasta') || (string) $code === '2') {
            return 'swasta';
        }

        return null;
    }
}
