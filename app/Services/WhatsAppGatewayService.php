<?php

namespace App\Services;

use App\Models\WhatsAppSetting;
use App\Models\WhatsAppNotificationLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class WhatsAppGatewayService
{
    private ?string $lastError = null;

    public function getLastError(): ?string
    {
        return $this->lastError;
    }
    /**
     * Mengirim pesan ke Evolution API.
     */
    public function sendMessage(
        string $toNumber, 
        string $message, 
        ?string $relatedType = null, 
        ?string $relatedId = null,
        string $recipientType = 'unknown',
        ?int $logId = null,
        bool $ignoreDelay = false
    ): bool {
        // Mode Pengujian Aman SPIKAP (Mencegah pesan test terkirim ke WhatsApp fisik penerima saat testing)
        $isSpikapTestMode = filter_var(config('services.whatsapp.spikap_test_mode', env('SPIKAP_WA_TEST_MODE', false)), FILTER_VALIDATE_BOOLEAN);
        if ($isSpikapTestMode && $relatedType === 'spikap_laporan') {
            $status = 'sent';
            $payload = json_encode([
                'info' => 'MOCKED_SUCCESS: Mode pengujian aktif (SPIKAP_WA_TEST_MODE=true). Panggilan gateway WhatsApp dilewati.',
                'target_number' => $toNumber,
                'recipient_type' => $recipientType,
                'timestamp' => now()->toIso8601String(),
            ]);

            if ($logId) {
                WhatsAppNotificationLog::where('id', $logId)->update([
                    'status' => $status,
                    'response_payload' => $payload,
                    'sent_at' => now(),
                ]);
            } else {
                WhatsAppNotificationLog::create([
                    'module' => 'spikap',
                    'recipient_type' => $recipientType,
                    'recipient_number' => $toNumber,
                    'message' => $message,
                    'status' => $status,
                    'response_payload' => $payload,
                    'related_type' => $relatedType,
                    'related_id' => $relatedId,
                    'sent_at' => now(),
                ]);
            }

            return true;
        }

        $setting = WhatsAppSetting::current();

        if (!$setting->is_active) {
            $errorPayload = json_encode(['error' => 'Gateway WhatsApp dinonaktifkan di pengaturan']);
            if ($logId) {
                WhatsAppNotificationLog::where('id', $logId)->update([
                    'status' => 'failed',
                    'response_payload' => $errorPayload,
                ]);
            } else {
                WhatsAppNotificationLog::create([
                    'module' => 'presensi',
                    'recipient_type' => $recipientType,
                    'recipient_number' => $toNumber,
                    'message' => $message,
                    'status' => 'failed',
                    'response_payload' => $errorPayload,
                    'related_type' => $relatedType,
                    'related_id' => $relatedId,
                    'sent_at' => null,
                ]);
            }
            return false;
        }

        // Cek Send Window
        $now = Carbon::now();
        $currentTime = $now->format('H:i:s');
        
        $start = $setting->send_window_start ?: '00:00:00';
        $end = $setting->send_window_end ?: '23:59:59';
        
        $isOutsideWindow = false;
        if ($start <= $end) {
            $isOutsideWindow = ($currentTime < $start || $currentTime > $end);
        } else {
            // Melintasi tengah malam (misal 22:00:00 s/d 06:00:00)
            $isOutsideWindow = ($currentTime < $start && $currentTime > $end);
        }

        if ($isOutsideWindow) {
            if ($logId) {
                WhatsAppNotificationLog::where('id', $logId)->update([
                    'status' => 'failed',
                    'response_payload' => json_encode(['error' => 'Di luar jam kirim (' . $start . ' - ' . $end . ')']),
                ]);
            } else {
                WhatsAppNotificationLog::create([
                    'module' => 'presensi',
                    'recipient_type' => $recipientType,
                    'recipient_number' => $toNumber,
                    'message' => $message,
                    'status' => 'failed',
                    'response_payload' => json_encode(['error' => 'Di luar jam kirim (' . $start . ' - ' . $end . ')']),
                    'related_type' => $relatedType,
                    'related_id' => $relatedId,
                    'sent_at' => null,
                ]);
            }
            return false;
        }

        // Terapkan delay jika di-set agar tidak terkena rate limit (dilewati jika ignoreDelay = true)
        if (! $ignoreDelay && $setting->delay_between_messages_seconds > 0) {
            sleep($setting->delay_between_messages_seconds);
        }

        // Panggil Evolution API
        $endpoint = rtrim($setting->base_url, '/') . '/message/sendText/' . $setting->instance_name;
        
        try {
            $response = Http::withHeaders([
                'apikey' => $setting->api_key,
                'Content-Type' => 'application/json',
            ])->timeout(60)->post($endpoint, [
                'number' => $toNumber,
                'text' => $message,
                'delay' => 1200 // Optional evolution native delay animation
            ]);

            $status = $response->successful() ? 'sent' : 'failed';
            $payload = $response->body();
        } catch (\Exception $e) {
            $status = 'failed';
            $payload = json_encode(['error' => $e->getMessage()]);
        }

        // Simpan atau update log
        if ($logId) {
            WhatsAppNotificationLog::where('id', $logId)->update([
                'status' => $status,
                'response_payload' => $payload,
                'sent_at' => $status === 'sent' ? now() : null,
            ]);
        } else {
            WhatsAppNotificationLog::create([
                'module' => 'presensi',
                'recipient_type' => $recipientType,
                'recipient_number' => $toNumber,
                'message' => $message,
                'status' => $status,
                'response_payload' => $payload,
                'related_type' => $relatedType,
                'related_id' => $relatedId,
                'sent_at' => $status === 'sent' ? now() : null,
            ]);
        }

        return $status === 'sent';
    }

    /**
     * Mengirim media (gambar/dokumen) ke Evolution API.
     *
     * Kontrak identik dengan sendMessage():
     * - Return true  → sukses terkirim ke Evolution API
     * - Return false → gagal (luar jam, gateway error, timeout) — TIDAK melempar exception
     * - Selalu mencatat ke WhatsAppNotificationLog
     *
     * @param  string      $toNumber      Nomor tujuan (format 628xxx)
     * @param  string      $mediaUrl      Temporary Signed URL ke file lampiran
     * @param  string      $mediaType     'image' atau 'document'
     * @param  string      $mimeType      MIME type (misal: 'image/jpeg', 'application/pdf')
     * @param  string      $fileName      Nama file yang ditampilkan di WA
     * @param  string|null $caption       Caption opsional (null = tanpa caption)
     * @param  string|null $relatedType   Tipe relasi untuk log (misal: 'leave_request')
     * @param  string|null $relatedId     ID relasi untuk log (UUID ijin)
     * @param  string      $recipientType Tipe penerima untuk log (misal: 'wali_kelas')
     * @param  int|null    $logId         ID WhatsAppNotificationLog yang sudah dibuat (opsional)
     */
    public function sendMedia(
        string $toNumber,
        string $mediaUrl,
        string $mediaType,
        string $mimeType,
        string $fileName,
        ?string $caption = null,
        ?string $relatedType = null,
        ?string $relatedId = null,
        string $recipientType = 'unknown',
        ?int $logId = null
    ): bool {
        $this->lastError = null;
        $setting = WhatsAppSetting::current();

        if (!$setting->is_active) {
            $this->lastError = 'Gateway WhatsApp dinonaktifkan di pengaturan';
            $errorPayload = json_encode(['error' => $this->lastError]);
            Log::warning('WhatsAppGatewayService::sendMedia gagal — gateway nonaktif', [
                'related_type' => $relatedType,
                'related_id'   => $relatedId,
                'file_name'    => $fileName,
            ]);
            if ($logId) {
                WhatsAppNotificationLog::where('id', $logId)->update([
                    'status'           => 'failed',
                    'response_payload' => $errorPayload,
                ]);
            } else {
                WhatsAppNotificationLog::create([
                    'module'           => 'leave_request',
                    'recipient_type'   => $recipientType,
                    'recipient_number' => $toNumber,
                    'message'          => "[media: {$fileName}]",
                    'status'           => 'failed',
                    'response_payload' => $errorPayload,
                    'related_type'     => $relatedType,
                    'related_id'       => $relatedId,
                    'sent_at'          => null,
                ]);
            }
            return false;
        }

        // Cek Send Window (sama seperti sendMessage)
        $now         = Carbon::now();
        $currentTime = $now->format('H:i:s');
        $start       = $setting->send_window_start ?: '00:00:00';
        $end         = $setting->send_window_end   ?: '23:59:59';

        $isOutsideWindow = ($start <= $end)
            ? ($currentTime < $start || $currentTime > $end)
            : ($currentTime < $start && $currentTime > $end);

        if ($isOutsideWindow) {
            $this->lastError = "Di luar jam kirim ({$start} - {$end})";
            $errorPayload = json_encode(['error' => $this->lastError]);
            Log::warning('WhatsAppGatewayService::sendMedia ditolak — di luar jam kirim', [
                'related_type' => $relatedType,
                'related_id'   => $relatedId,
                'window'       => "{$start}-{$end}",
                'current_time' => $currentTime,
            ]);

            if ($logId) {
                WhatsAppNotificationLog::where('id', $logId)->update([
                    'status'           => 'failed',
                    'response_payload' => $errorPayload,
                ]);
            } else {
                WhatsAppNotificationLog::create([
                    'module'           => 'leave_request',
                    'recipient_type'   => $recipientType,
                    'recipient_number' => $toNumber,
                    'message'          => "[media: {$fileName}]",
                    'status'           => 'failed',
                    'response_payload' => $errorPayload,
                    'related_type'     => $relatedType,
                    'related_id'       => $relatedId,
                    'sent_at'          => null,
                ]);
            }

            return false;
        }

        // Delay antar pesan jika dikonfigurasi
        if ($setting->delay_between_messages_seconds > 0) {
            sleep($setting->delay_between_messages_seconds);
        }

        $endpoint = rtrim((string) $setting->base_url, '/') . '/message/sendMedia/' . $setting->instance_name;
        $isUrlMedia = str_starts_with($mediaUrl, 'http://') || str_starts_with($mediaUrl, 'https://');

        $payload = [
            'number'    => $toNumber,
            'mediatype' => $mediaType,    // 'image' atau 'document'
            'mimetype'  => $mimeType,
            'media'     => $mediaUrl,     // Base64 atau Temporary Signed URL
            'fileName'  => $fileName,
        ];

        if (!empty($caption)) {
            $payload['caption'] = $caption;
        }

        $httpStatus = null;
        try {
            $response = Http::withHeaders([
                'apikey'       => $setting->api_key,
                'Content-Type' => 'application/json',
            ])->timeout(60)->post($endpoint, $payload); // timeout diperbesar ke 60s

            $httpStatus = $response->status();
            $status  = $response->successful() ? 'sent' : 'failed';
            $resBody = $response->body();

            if ($status === 'failed') {
                $snippet = mb_substr(preg_replace('/\s+/', ' ', (string) $resBody) ?? '', 0, 500);
                $this->lastError = "HTTP {$httpStatus}: {$snippet}";
                Log::warning('WhatsAppGatewayService::sendMedia gagal dari gateway', [
                    'endpoint'     => $endpoint,
                    'http_status'  => $httpStatus,
                    'media_mode'   => $isUrlMedia ? 'url' : 'base64',
                    'media_bytes'  => strlen($mediaUrl),
                    'mediatype'    => $mediaType,
                    'mimetype'     => $mimeType,
                    'file_name'    => $fileName,
                    'related_type' => $relatedType,
                    'related_id'   => $relatedId,
                    'response'     => $snippet,
                ]);
            }
        } catch (\Exception $e) {
            $status  = 'failed';
            $resBody = json_encode(['error' => $e->getMessage()]);
            $this->lastError = 'Exception: ' . $e->getMessage();
            Log::warning('WhatsAppGatewayService::sendMedia exception', [
                'endpoint'     => $endpoint,
                'media_mode'   => $isUrlMedia ? 'url' : 'base64',
                'file_name'    => $fileName,
                'related_type' => $relatedType,
                'related_id'   => $relatedId,
                'error'        => $e->getMessage(),
            ]);
        }

        // Simpan atau update log
        if ($logId) {
            WhatsAppNotificationLog::where('id', $logId)->update([
                'status'           => $status,
                'response_payload' => $resBody,
                'sent_at'          => $status === 'sent' ? now() : null,
            ]);
        } else {
            WhatsAppNotificationLog::create([
                'module'           => 'leave_request',
                'recipient_type'   => $recipientType,
                'recipient_number' => $toNumber,
                'message'          => "[media: {$fileName}]",
                'status'           => $status,
                'response_payload' => $resBody,
                'related_type'     => $relatedType,
                'related_id'       => $relatedId,
                'sent_at'          => $status === 'sent' ? now() : null,
            ]);
        }

        return $status === 'sent';
    }

    /**
     * Mengambil daftar grup WhatsApp dari Evolution API.
     * Mengembalikan array asosiatif ['GROUP:id' => 'Grup: subject']
     */
    public static function getAvailableGroups(): array
    {
        $setting = WhatsAppSetting::current();
        if (!$setting || !$setting->is_active || !$setting->base_url || !$setting->api_key || !$setting->instance_name) {
            return [];
        }

        $cacheKey = 'wa_groups_' . $setting->instance_name;

        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $groups = [];

        // Metode 1: Ambil dari database chat Evolution API (/chat/findChats)
        // Sangat cepat (0.2s - 0.4s) dan tidak pernah timeout bahkan untuk ratusan chat/grup
        try {
            $endpoint = rtrim($setting->base_url, '/') . '/chat/findChats/' . $setting->instance_name;
            $response = Http::withHeaders([
                'apikey'       => $setting->api_key,
                'Content-Type' => 'application/json',
            ])->timeout(8)->post($endpoint, new \stdClass());

            if ($response->successful() && is_array($response->json())) {
                foreach ($response->json() as $chat) {
                    $jid = $chat['remoteJid'] ?? '';
                    if (str_ends_with($jid, '@g.us')) {
                        $name = !empty($chat['pushName']) ? $chat['pushName'] : $jid;
                        $groups['GROUP:' . $jid] = 'Grup WA: ' . $name;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan dan lanjutkan
        }

        // Metode 2: Coba juga fetchAllGroups jika tersedia (timeout 3s) untuk melengkapi grup
        try {
            $endpoint = rtrim($setting->base_url, '/') . '/group/fetchAllGroups/' . $setting->instance_name . '?getParticipants=false';
            $response = Http::withHeaders([
                'apikey' => $setting->api_key,
            ])->timeout(3)->get($endpoint);

            if ($response->successful() && is_array($response->json())) {
                foreach ($response->json() as $group) {
                    if (isset($group['id'], $group['subject'])) {
                        $groups['GROUP:' . $group['id']] = 'Grup WA: ' . $group['subject'];
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika timeout atau error
        }

        if (!empty($groups)) {
            asort($groups, SORT_NATURAL | SORT_FLAG_CASE);
            \Illuminate\Support\Facades\Cache::put($cacheKey, $groups, now()->addMinutes(15));
        }

        return $groups;
    }
}
