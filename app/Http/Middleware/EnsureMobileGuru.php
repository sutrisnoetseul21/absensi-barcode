<?php

namespace App\Http\Middleware;

use App\Models\Guru;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan request API /api/v1/guru/* hanya dapat diakses oleh pengguna
 * dengan peran Guru, Wali Kelas, atau Administrator sekolah.
 */
class EnsureMobileGuru
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Autentikasi diperlukan. Silakan login terlebih dahulu.',
            ], 401);
        }

        $isAdmin = (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || $user->hasAnyRole(['super_admin', 'admin_presensi', 'admin_portal_presensi'])
            || $user->roles->contains(fn ($r) => str_starts_with($r->name, 'admin_'));

        $isGuru = $user->hasAnyRole(['guru', 'wali_kelas', 'guru_bk'])
            || ! empty($user->teacher_id)
            || $user->teacher()->exists()
            || Guru::where('user_id', $user->id)->exists();

        if (! $isAdmin && ! $isGuru) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Endpoint ini hanya untuk akun Guru atau Administrator.',
            ], 403);
        }

        return $next($request);
    }
}
