<?php

namespace App\Http\Middleware;

use App\Services\DapodikBridge\DapodikBridgeAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyDapodikBridgeSignature
{
    public function __construct(
        private readonly DapodikBridgeAuthService $authService
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $credentials = $this->authService->resolveCredentials();

        if (! $credentials['enabled'] || empty($credentials['key']) || empty($credentials['npsn'])) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'BRIDGE_NOT_CONFIGURED',
                'message'     => 'Dapodik Bridge belum diaktifkan atau NPSN/Bridge Key belum dikonfigurasi di server.',
                'server_time' => time(),
            ], 503);
        }

        $npsn = trim((string) $request->header('X-Bridge-NPSN', ''));
        $timestamp = trim((string) $request->header('X-Bridge-Timestamp', ''));
        $signature = trim((string) $request->header('X-Bridge-Signature', ''));

        if ($npsn === '' || $timestamp === '' || $signature === '') {
            return response()->json([
                'status'      => 'error',
                'code'        => 'MISSING_HEADERS',
                'message'     => 'Header autentikasi wajib (X-Bridge-NPSN, X-Bridge-Timestamp, X-Bridge-Signature) tidak lengkap.',
                'server_time' => time(),
            ], 400);
        }

        $tolerance = (int) config('dapodik_bridge.timestamp_tolerance', 300);
        $now = time();

        if (! ctype_digit($timestamp) || abs($now - (int) $timestamp) > $tolerance) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'TIMESTAMP_EXPIRED',
                'message'     => "Selisih waktu client dan server melebihi {$tolerance} detik.",
                'server_time' => $now,
            ], 401);
        }

        if (! hash_equals($credentials['npsn'], $npsn)) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'NPSN_MISMATCH',
                'message'     => 'NPSN pada header tidak cocok dengan profil sekolah di server ERP.',
                'server_time' => $now,
            ], 403);
        }

        $rawBody = (string) $request->getContent();

        if (! $this->authService->verifySignature($timestamp, $npsn, $rawBody, $signature, $credentials['key'])) {
            return response()->json([
                'status'      => 'error',
                'code'        => 'INVALID_SIGNATURE',
                'message'     => 'Tanda tangan HMAC-SHA256 tidak valid. Periksa Bridge Key Anda.',
                'server_time' => $now,
            ], 401);
        }

        $request->attributes->set('dapodik_bridge_npsn', $npsn);
        $request->attributes->set('dapodik_bridge_auth_source', $credentials['source']);

        return $next($request);
    }
}
