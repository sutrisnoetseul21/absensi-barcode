<?php

// Bypass cPanel disabled pcntl functions for Laravel Queue Worker
if (!function_exists('pcntl_signal')) {
    function pcntl_signal($signo, $handler, $restart_syscalls = true) { return true; }
}
if (!function_exists('pcntl_async_signals')) {
    function pcntl_async_signals($on = null) { return false; }
}
if (!function_exists('pcntl_alarm')) {
    function pcntl_alarm($seconds) { return 0; }
}

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'auth.wali'        => \App\Http\Middleware\EnsureIsWaliKelas::class,
            'auth.spikap-guru' => \App\Http\Middleware\EnsureCanAccessSpikapGuru::class,
            'auth.siswa'       => \App\Http\Middleware\EnsureIsSiswa::class,
            'auth.perpus'      => \App\Http\Middleware\EnsureIsPetugasPerpustakaan::class,
            'auth.presensi'    => \App\Http\Middleware\EnsureIsPetugasPresensi::class,
            'auth.web'         => \App\Http\Middleware\EnsureIsAdminWeb::class,
            'auth.setup'       => \App\Http\Middleware\EnsureCanAccessSetup::class,
            'maintenance'      => \App\Http\Middleware\CheckPortalMaintenance::class,
            'auth.mobile'       => \App\Http\Middleware\AuthenticateMobileToken::class,
            'auth.mobile-guru'  => \App\Http\Middleware\EnsureMobileGuru::class,
            'auth.mobile-siswa' => \App\Http\Middleware\EnsureMobileSiswa::class,
            'auth.posting-api'     => \App\Http\Middleware\AuthenticatePostingApiToken::class,
            'auth.dapodik-bridge'  => \App\Http\Middleware\VerifyDapodikBridgeSignature::class,
        ]);

        $middleware->redirectUsersTo(function (Request $request) {
            $user = Auth::guard('web')->user();
            if (! $user) {
                return '/login';
            }
            if ($user->isSuperAdmin()) {
                return '/admin';
            }
            if ($user->hasRole('wali_kelas')) {
                return '/portal-guru';
            }
            if ($user->hasRole('siswa')) {
                return '/portal-siswa';
            }
            if ($user->hasRole('admin_portal_presensi')) {
                return '/portal-presensi';
            }
            if ($user->hasRole('petugas_presensi')) {
                return '/portal-presensi/scan';
            }
            if ($user->hasRole('petugas_perpustakaan') || $user->hasRole('admin_perpustakaan')) {
                return '/portal-perpustakaan';
            }
            if ($user->hasRole('admin_portal_web')) {
                return '/portal-web';
            }
            if ($user->hasRole('admin_portal_setup')) {
                return '/portal-setup';
            }
            if ($user->hasRole('admin_portal_akademik') || $user->hasAnyRole(['admin_akademik_editor', 'admin_akademik_viewer'])) {
                return '/portal-akademik';
            }
            if ($user->hasRole('admin_portal_sistem') || $user->hasAnyRole(['admin_akses_editor', 'admin_akses_viewer'])) {
                return '/portal-sistem';
            }
            return '/admin';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handler 419 (CSRF Token Mismatch) khusus untuk halaman konfirmasi ijin via WA.
        // In-app browser WhatsApp sering memblokir cookie sehingga sesi CSRF bisa expired.
        // Guru mendapatkan pesan ramah daripada halaman error generik Laravel.
        $exceptions->render(function (
            \Illuminate\Session\TokenMismatchException $e,
            \Illuminate\Http\Request $request
        ) {
            if ($request->is('ijin-approval/*')) {
                $token = $request->route('token');

                return response()->view('leave-request-approval', [
                    'state'   => 'csrf_expired',
                    'token'   => $token,
                    'backUrl' => route('ijin.approval.show', ['token' => $token]),
                ], 419);
            }
        });
    })->create();
