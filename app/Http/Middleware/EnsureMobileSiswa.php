<?php

namespace App\Http\Middleware;

use App\Models\Siswa;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan request API /api/v1/siswa/* hanya dapat diakses oleh akun Siswa.
 */
class EnsureMobileSiswa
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

        $isSiswa = $user->hasRole('siswa')
            || $user->student()->exists()
            || Siswa::where('user_id', $user->id)->exists();

        if (! $isSiswa) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Endpoint ini hanya untuk akun Siswa.',
            ], 403);
        }

        return $next($request);
    }
}
