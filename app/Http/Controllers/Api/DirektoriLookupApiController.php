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
     * GET /api/web/tugas-guru
     * Menampilkan mata pelajaran & kelas yang diajar guru serta status wali kelas pada tahun ajaran aktif.
     * Mendukung lookup tunggal: ?nip=... | ?email=... | ?id=...
     * Mendukung filter daftar: ?nama=... | ?search=... | ?mapel=... | ?wali_kelas=1|0
     */
    public function tugasGuru(Request $request): JsonResponse
    {
        $nip   = trim((string) $request->query('nip', ''));
        $email = trim((string) $request->query('email', ''));
        $id    = trim((string) $request->query('id', ''));
        $nama  = trim((string) ($request->query('nama') ?? $request->query('search', '')));
        $mapel = trim((string) $request->query('mapel', ''));
        $waliParam = $request->query('wali_kelas');

        $activeYearId = PengaturanSekolah::current()?->academic_year_id_active
            ?? TahunAjaran::where('status', 'aktif')->value('id');
        $activeYearName = $activeYearId
            ? TahunAjaran::where('id', $activeYearId)->value('name')
            : null;

        $baseQuery = Guru::query()
            ->select(['id', 'user_id', 'name', 'nip'])
            ->with([
                'mataPelajarans:id,nama_mapel,kode_mapel',
                'kelasAjarans' => function ($q) use ($activeYearId): void {
                    if ($activeYearId) {
                        $q->where('academic_year_id', $activeYearId);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                    $q->with('kelas:id,name');
                },
                'pengajarans' => function ($q) use ($activeYearId): void {
                    if ($activeYearId) {
                        $q->whereHas('kelasAjaran', fn ($k) => $k->where('academic_year_id', $activeYearId));
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                    $q->with([
                        'mataPelajaran:id,nama_mapel,kode_mapel',
                        'kelasAjaran.kelas:id,name',
                    ]);
                },
            ]);

        // Exact lookup by ID
        if ($id !== '') {
            $guru = (clone $baseQuery)->where('id', $id)->first();
            if (!$guru) {
                return $this->notFoundResponse('Guru dengan ID tersebut tidak ditemukan.');
            }

            return response()->json([
                'status'             => 'success',
                'tahun_ajaran_aktif' => $activeYearName,
                'data'               => $this->serializeTugasGuru($guru),
            ]);
        }

        // Exact lookup by NIP
        if ($nip !== '') {
            $guru = (clone $baseQuery)->where('nip', $nip)->first();
            if (!$guru) {
                return $this->notFoundResponse('Guru dengan NIP tersebut tidak ditemukan.');
            }

            return response()->json([
                'status'             => 'success',
                'tahun_ajaran_aktif' => $activeYearName,
                'data'               => $this->serializeTugasGuru($guru),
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
                'status'             => 'success',
                'tahun_ajaran_aktif' => $activeYearName,
                'data'               => $this->serializeTugasGuru($guru),
            ]);
        }

        // Filter daftar
        $query = clone $baseQuery;

        if ($nama !== '') {
            $query->where('name', 'like', "%{$nama}%");
        }

        if ($mapel !== '') {
            $query->where(function ($q) use ($mapel, $activeYearId): void {
                $q->whereHas('mataPelajarans', function ($m) use ($mapel): void {
                    $m->where('nama_mapel', 'like', "%{$mapel}%")
                        ->orWhere('kode_mapel', 'like', "%{$mapel}%");
                });
                if ($activeYearId) {
                    $q->orWhereHas('pengajarans', function ($p) use ($mapel, $activeYearId): void {
                        $p->whereHas('kelasAjaran', fn ($k) => $k->where('academic_year_id', $activeYearId))
                            ->whereHas('mataPelajaran', function ($m) use ($mapel): void {
                                $m->where('nama_mapel', 'like', "%{$mapel}%")
                                    ->orWhere('kode_mapel', 'like', "%{$mapel}%");
                            });
                    });
                }
            });
        }

        if ($waliParam !== null && trim((string) $waliParam) !== '') {
            $normalized = mb_strtolower(trim((string) $waliParam));
            $isWaliFilter = match ($normalized) {
                '1', 'true', 'ya', 'yes'   => true,
                '0', 'false', 'tidak', 'no' => false,
                default                     => null,
            };

            if ($isWaliFilter === null) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Parameter wali_kelas hanya menerima nilai 1/0, true/false, atau ya/tidak.',
                    'errors'  => [
                        'wali_kelas' => ['Gunakan nilai 1/0, true/false, atau ya/tidak.'],
                    ],
                ], 422);
            }

            if ($isWaliFilter) {
                if (!$activeYearId) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereHas('kelasAjarans', fn ($k) => $k->where('academic_year_id', $activeYearId));
                }
            } elseif ($activeYearId) {
                $query->whereDoesntHave('kelasAjarans', fn ($k) => $k->where('academic_year_id', $activeYearId));
            }
        }

        $items = $query
            ->orderBy('name')
            ->get()
            ->map(fn (Guru $g): array => $this->serializeTugasGuru($g))
            ->values();

        return response()->json([
            'status' => 'success',
            'meta'   => [
                'total'              => $items->count(),
                'tahun_ajaran_aktif' => $activeYearName,
            ],
            'data' => $items->all(),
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

    /**
     * @return array{
     *     id: string,
     *     nama: string,
     *     nip: ?string,
     *     is_wali_kelas: bool,
     *     kelas_wali: array<int, string>,
     *     mata_pelajaran: array<int, string>,
     *     mengajar: array<int, array{mata_pelajaran: string, kode_mapel: ?string, kelas: array<int, string>}>,
     *     ringkasan_mengajar: array<int, string>
     * }
     */
    private function serializeTugasGuru(Guru $guru): array
    {
        $kelasWali = $guru->kelasAjarans
            ->map(fn ($ka) => $ka->kelas?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();
        sort($kelasWali, SORT_NATURAL | SORT_FLAG_CASE);

        // Kelompokkan penugasan mengajar TA aktif berdasarkan mata pelajaran
        $grouped = [];
        $mapelNames = [];

        foreach ($guru->pengajarans as $pengajaran) {
            $mapel = $pengajaran->mataPelajaran;
            if (!$mapel) {
                continue;
            }

            $key = (string) $mapel->id;
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'mata_pelajaran' => $mapel->nama_mapel,
                    'kode_mapel'     => $mapel->kode_mapel ?: null,
                    'kelas'          => [],
                ];
            }

            $mapelNames[] = $mapel->nama_mapel;

            $kelasName = $pengajaran->kelasAjaran?->kelas?->name;
            if ($kelasName && !in_array($kelasName, $grouped[$key]['kelas'], true)) {
                $grouped[$key]['kelas'][] = $kelasName;
            }
        }

        // Gabungkan dengan mapel yang tercatat di pivot teacher_mata_pelajaran
        foreach ($guru->mataPelajarans as $mapel) {
            if ($mapel->nama_mapel) {
                $mapelNames[] = $mapel->nama_mapel;
            }
        }

        $mapelNames = array_values(array_unique($mapelNames));
        sort($mapelNames, SORT_NATURAL | SORT_FLAG_CASE);

        $mengajar = array_values($grouped);
        usort($mengajar, fn (array $a, array $b): int => strnatcasecmp($a['mata_pelajaran'], $b['mata_pelajaran']));

        $ringkasan = [];
        foreach ($mengajar as &$row) {
            sort($row['kelas'], SORT_NATURAL | SORT_FLAG_CASE);
            $ringkasan[] = empty($row['kelas'])
                ? $row['mata_pelajaran']
                : $row['mata_pelajaran'] . ' (' . implode(', ', $row['kelas']) . ')';
        }
        unset($row);

        return [
            'id'                 => $guru->id,
            'nama'               => $guru->name,
            'nip'                => $guru->nip ?: null,
            'is_wali_kelas'      => count($kelasWali) > 0,
            'kelas_wali'         => $kelasWali,
            'mata_pelajaran'     => $mapelNames,
            'mengajar'           => $mengajar,
            'ringkasan_mengajar' => $ringkasan,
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
