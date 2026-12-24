<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class DirektoriLookupApiController extends Controller
{
    /**
     * GET /api/web/cari-siswa?nisn=... | ?nis=... | ?nama=...
     * Hanya mengembalikan: nama, kelas, nis, nisn (tanpa data sensitif).
     */
    public function cariSiswa(Request $request): JsonResponse
    {
        $nisn = trim((string) $request->query('nisn', ''));
        $nis  = trim((string) $request->query('nis', ''));
        $nama = trim((string) $request->query('nama', ''));

        if ($nisn === '' && $nis === '' && $nama === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Minimal salah satu parameter nisn, nis, atau nama wajib diisi.',
                'errors'  => [
                    'query' => ['Isi salah satu parameter: nisn, nis, atau nama.'],
                ],
            ], 422);
        }

        $activeYearId = PengaturanSekolah::current()?->academic_year_id_active
            ?? TahunAjaran::where('status', 'aktif')->value('id');

        $baseQuery = Siswa::query()
            ->with(['enrollments' => function ($q) use ($activeYearId): void {
                if ($activeYearId) {
                    $q->where('academic_year_id', $activeYearId);
                }
                $q->where('status', 'aktif')->with('kelas:id,name');
            }])
            ->select(['id', 'name', 'nis', 'nisn']);

        // Exact lookup by NISN
        if ($nisn !== '') {
            $siswa = (clone $baseQuery)->where('nisn', $nisn)->first();
            if (!$siswa) {
                return $this->notFoundResponse('Siswa dengan NISN tersebut tidak ditemukan.');
            }

            return response()->json([
                'status' => 'success',
                'data'   => $this->serializeSiswa($siswa),
            ]);
        }

        // Exact lookup by NIS
        if ($nis !== '') {
            $siswa = (clone $baseQuery)->where('nis', $nis)->first();
            if (!$siswa) {
                return $this->notFoundResponse('Siswa dengan NIS tersebut tidak ditemukan.');
            }

            return response()->json([
                'status' => 'success',
                'data'   => $this->serializeSiswa($siswa),
            ]);
        }

        // Partial search by Nama
        $items = (clone $baseQuery)
            ->where('name', 'like', "%{$nama}%")
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->map(fn (Siswa $s): array => $this->serializeSiswa($s))
            ->values();

        return response()->json([
            'status' => 'success',
            'meta'   => ['total' => $items->count()],
            'data'   => $items->all(),
        ]);
    }

    /**
     * GET /api/web/cari-guru?nip=... | ?email=... | ?nama=...
     * Hanya mengembalikan: nama, nip, email (tanpa data sensitif).
     */
    public function cariGuru(Request $request): JsonResponse
    {
        $nip   = trim((string) $request->query('nip', ''));
        $email = trim((string) $request->query('email', ''));
        $nama  = trim((string) $request->query('nama', ''));

        if ($nip === '' && $email === '' && $nama === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Minimal salah satu parameter nip, email, atau nama wajib diisi.',
                'errors'  => [
                    'query' => ['Isi salah satu parameter: nip, email, atau nama.'],
                ],
            ], 422);
        }

        $baseQuery = Guru::query()
            ->with('user:id,email')
            ->select(['id', 'user_id', 'name', 'nip']);

        // Exact lookup by NIP
        if ($nip !== '') {
            $guru = (clone $baseQuery)->where('nip', $nip)->first();
            if (!$guru) {
                return $this->notFoundResponse('Guru dengan NIP tersebut tidak ditemukan.');
            }

            return response()->json([
                'status' => 'success',
                'data'   => $this->serializeGuru($guru),
            ]);
        }

        // Exact lookup by Email (case-insensitive)
        if ($email !== '') {
            $emailLower = mb_strtolower($email);
            $guru = (clone $baseQuery)
                ->whereHas('user', fn ($q) => $q->whereRaw('LOWER(email) = ?', [$emailLower]))
                ->first();
            if (!$guru) {
                return $this->notFoundResponse('Guru dengan email tersebut tidak ditemukan.');
            }

            return response()->json([
                'status' => 'success',
                'data'   => $this->serializeGuru($guru),
            ]);
        }

        // Partial search by Nama
        $items = (clone $baseQuery)
            ->where('name', 'like', "%{$nama}%")
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->map(fn (Guru $g): array => $this->serializeGuru($g))
            ->values();

        return response()->json([
            'status' => 'success',
            'meta'   => ['total' => $items->count()],
            'data'   => $items->all(),
        ]);
    }

    /**
     * POST /api/web/ganti-password-siswa
     * Menerima: nisn, password_baru (min 8 karakter).
     */
    public function gantiPasswordSiswa(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nisn'          => ['required', 'string', 'max:50'],
            'password_baru' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'nisn.required'          => 'NISN siswa wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min'      => 'Password baru minimal 8 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validasi gagal. Periksa kembali data yang dikirim.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $nisn = trim($validated['nisn']);

        $siswa = Siswa::with('user')->where('nisn', $nisn)->first();
        if (!$siswa) {
            return $this->notFoundResponse('Siswa dengan NISN tersebut tidak ditemukan.');
        }

        if (!$siswa->user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun login siswa belum terhubung.',
            ], 422);
        }

        $siswa->user->update([
            'password' => Hash::make($validated['password_baru']),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Password login siswa berhasil diperbarui.',
            'data'    => [
                'nama' => $siswa->name,
                'nisn' => $siswa->nisn,
            ],
        ]);
    }

    /**
     * POST /api/web/ganti-password-guru
     * Menerima: nip, password_baru (min 8 karakter).
     */
    public function gantiPasswordGuru(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nip'           => ['required', 'string', 'max:50'],
            'password_baru' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'nip.required'           => 'NIP guru wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min'      => 'Password baru minimal 8 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validasi gagal. Periksa kembali data yang dikirim.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $nip = trim($validated['nip']);

        $guru = Guru::with('user')->where('nip', $nip)->first();
        if (!$guru) {
            return $this->notFoundResponse('Guru dengan NIP tersebut tidak ditemukan.');
        }

        if (!$guru->user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun login guru belum terhubung.',
            ], 422);
        }

        $guru->user->update([
            'password' => Hash::make($validated['password_baru']),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Password login guru berhasil diperbarui.',
            'data'    => [
                'nama' => $guru->name,
                'nip'  => $guru->nip,
            ],
        ]);
    }

    /**
     * @return array{nama: string, kelas: ?string, nis: ?string, nisn: ?string}
     */
    private function serializeSiswa(Siswa $siswa): array
    {
        return [
            'nama'  => $siswa->name,
            'kelas' => $siswa->enrollments->first()?->kelas?->name ?: null,
            'nis'   => $siswa->nis ?: null,
            'nisn'  => $siswa->nisn ?: null,
        ];
    }

    /**
     * @return array{nama: string, nip: ?string, email: ?string}
     */
    private function serializeGuru(Guru $guru): array
    {
        return [
            'nama'  => $guru->name,
            'nip'   => $guru->nip ?: null,
            'email' => $guru->user?->email ?: null,
        ];
    }

    private function notFoundResponse(string $message): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => $message,
        ], 404);
    }
}
