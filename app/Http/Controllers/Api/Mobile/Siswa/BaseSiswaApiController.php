<?php

namespace App\Http\Controllers\Api\Mobile\Siswa;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

abstract class BaseSiswaApiController extends Controller
{
    /**
     * Resolusi user yang terautentikasi (Hanya Sanctum Personal Access Token).
     */
    protected function resolveUser(Request $request): ?User
    {
        $user = auth('sanctum')->user() ?? $request->user();
        return $user instanceof User ? $user : null;
    }

    /**
     * Resolusi objek Siswa yang sedang mengakses API.
     */
    protected function resolveStudent(Request $request): ?Siswa
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return null;
        }

        if ($user->student) {
            return $user->student;
        }

        return Siswa::where('user_id', $user->id)->first();
    }

    /**
     * Ambil satu-satunya Tahun Ajaran Aktif.
     */
    protected function getActiveAcademicYear(): ?TahunAjaran
    {
        return TahunAjaran::where('status', 'aktif')
            ->orderBy('start_year', 'desc')
            ->first()
            ?: TahunAjaran::orderBy('start_year', 'desc')->first();
    }
}

