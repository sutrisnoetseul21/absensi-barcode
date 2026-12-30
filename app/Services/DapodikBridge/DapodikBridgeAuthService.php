<?php

namespace App\Services\DapodikBridge;

use App\Models\PengaturanSekolah;

class DapodikBridgeAuthService
{
    /**
     * Resolusi kredensial Bridge aktif (prioritas DB school_settings, fallback .env jika diizinkan).
     *
     * @return array{enabled: bool, npsn: ?string, key: ?string, source: string}
     */
    public function resolveCredentials(): array
    {
        $settings = PengaturanSekolah::first();

        $dbEnabled = (bool) ($settings?->dapodik_bridge_enabled ?? false);
        $dbNpsn = trim((string) ($settings?->school_npsn ?? ''));
        $dbKey = trim((string) ($settings?->dapodik_bridge_key ?? ''));

        if ($dbEnabled && $dbNpsn !== '' && $dbKey !== '') {
            return [
                'enabled' => true,
                'npsn'    => $dbNpsn,
                'key'     => $dbKey,
                'source'  => 'database',
            ];
        }

        if ((bool) config('dapodik_bridge.allow_env_fallback', false)) {
            $envNpsn = trim((string) config('dapodik_bridge.fallback_npsn', ''));
            $envKey = trim((string) config('dapodik_bridge.fallback_key', ''));

            if ($envNpsn !== '' && $envKey !== '') {
                return [
                    'enabled' => true,
                    'npsn'    => $envNpsn,
                    'key'     => $envKey,
                    'source'  => 'env',
                ];
            }
        }

        return [
            'enabled' => false,
            'npsn'    => $dbNpsn !== '' ? $dbNpsn : null,
            'key'     => null,
            'source'  => 'none',
        ];
    }

    /**
     * Generate Bridge Key baru berformat PRTL-XXXX-XXXX-XXXX-XXXX.
     */
    public function generateKey(?string $prefix = null): string
    {
        $prefix = strtoupper(trim((string) ($prefix ?? config('dapodik_bridge.key_prefix', 'PRTL'))));
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $maxIndex = strlen($alphabet) - 1;

        $segments = [];
        for ($s = 0; $s < 4; $s++) {
            $segment = '';
            for ($i = 0; $i < 4; $i++) {
                $segment .= $alphabet[random_int(0, $maxIndex)];
            }
            $segments[] = $segment;
        }

        return $prefix . '-' . implode('-', $segments);
    }

    /**
     * Hitung HMAC-SHA256 hex lowercase sesuai kontrak:
     * signing_string = "{timestamp}\n{npsn}\n{raw_json_body}"
     */
    public function computeSignature(string $timestamp, string $npsn, string $rawBody, string $key): string
    {
        $signingString = "{$timestamp}\n{$npsn}\n{$rawBody}";

        return hash_hmac('sha256', $signingString, $key);
    }

    /**
     * Verifikasi signature menggunakan timing-safe hash_equals.
     */
    public function verifySignature(
        string $timestamp,
        string $npsn,
        string $rawBody,
        string $providedSignature,
        string $key
    ): bool {
        $expected = $this->computeSignature($timestamp, $npsn, $rawBody, $key);

        return hash_equals($expected, strtolower(trim($providedSignature)));
    }
}
