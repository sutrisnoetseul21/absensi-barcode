<?php

namespace App\Http\Controllers\Api\Mobile\GuruWali;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\KelompokGuruWali;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\Request;

abstract class GuruWaliBaseController extends Controller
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
     * Resolusi profil guru dari user terautentikasi.
     */
    protected function resolveTeacher(Request $request): ?Guru
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return null;
        }

        if ($user->relationLoaded('teacher') && $user->teacher) {
            return $user->teacher;
        }

        if ($user->relationLoaded('guru') && $user->guru) {
            return $user->guru;
        }

        if (!empty($user->teacher_id)) {
            $guru = Guru::find($user->teacher_id);
            if ($guru) {
                return $guru;
            }
        }

        $guruByUser = Guru::where('user_id', $user->id)->first();
        if ($guruByUser) {
            return $guruByUser;
        }

        return Guru::where('email', $user->email)
            ->orWhere('name', $user->name)
            ->first();
    }

    /**
     * Resolusi penugasan Kelompok Guru Wali aktif milik guru.
     */
    protected function resolveKelompok(?Guru $teacher): ?KelompokGuruWali
    {
        if (!$teacher) {
            return null;
        }

        return KelompokGuruWali::where('teacher_id', $teacher->id)
            ->where('status_aktif', true)
            ->first();
    }

    /**
     * Ambil Tahun Ajaran Aktif terkunci.
     */
    protected function getActiveAcademicYear(): ?TahunAjaran
    {
        return TahunAjaran::where('status', 'aktif')
            ->orderBy('start_year', 'desc')
            ->first()
            ?: TahunAjaran::orderBy('start_year', 'desc')->first();
    }
}

