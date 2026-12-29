<?php

namespace App\Http\Controllers\Api;

use App\Exports\SiswaNaikKelasExport;
use App\Filament\Akademik\Resources\Enrollment\Tables\EnrollmentTable;
use App\Http\Controllers\Controller;
use App\Models\DetailLogKenaikan;
use App\Models\EnrollmentSiswa;
use App\Models\Jabatan;
use App\Models\Kelas;
use App\Models\LogKenaikan;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SetupApiController extends Controller
{
    // =========================================================================
    // 1. TAHUN AJARAN (READ + CREATE KETAT — TANPA EDIT/DELETE/AKTIVASI)
    // =========================================================================

    public function indexTahunAjaran(): JsonResponse
    {
        $settings = PengaturanSekolah::current();
        $years = TahunAjaran::orderedByYear()->get();
        $active = $years->firstWhere('status', 'aktif')
            ?? ($settings?->academic_year_id_active ? $years->firstWhere('id', $settings->academic_year_id_active) : null);
        $latest = $years->last();

        $futureArchiveCount = $active
            ? $years->filter(fn (TahunAjaran $y): bool => $y->start_year > $active->start_year)->count()
            : 0;

        $nextAllowedStartYear = $latest ? ($latest->end_year) : (int) now()->year;
        $canCreate = (bool) ($settings?->enable_promotion_features) && $futureArchiveCount === 0;

        return response()->json([
            'status' => 'success',
            'meta'   => [
                'total'                     => $years->count(),
                'enable_promotion_features' => (bool) ($settings?->enable_promotion_features),
                'active_academic_year'      => $active ? $this->serializeTahunAjaran($active) : null,
                'next_allowed_start_year'   => $nextAllowedStartYear,
                'can_create_next_year'      => $canCreate,
            ],
            'data' => $years->map(fn (TahunAjaran $y): array => $this->serializeTahunAjaran($y))->values()->all(),
        ]);
    }

    public function storeTahunAjaran(Request $request): JsonResponse
    {
        if ($blocked = $this->ensurePromotionEnabled()) {
            return $blocked;
        }

        // Tolak eksplisit jika mencoba langsung membuat TA berstatus aktif
        if ($request->exists('status') && strtolower(trim((string) $request->input('status'))) !== 'arsip') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tahun ajaran baru melalui API hanya boleh berstatus arsip. Aktivasi tahun ajaran dilakukan oleh Super Admin di /admin/tahun-ajaran.',
                'errors'  => [
                    'status' => ['Status harus arsip (aktivasi TA aktif hanya melalui Super Admin).'],
                ],
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'start_year' => ['required', 'integer', 'min:2000', 'max:2100'],
        ], [
            'start_year.required' => 'Tahun mulai (start_year) wajib diisi.',
            'start_year.integer'  => 'Tahun mulai harus berupa angka tahun (contoh: 2027).',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $startYear = (int) $validator->validated()['start_year'];
        $endYear = $startYear + 1;

        if (TahunAjaran::where('start_year', $startYear)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Tahun ajaran {$startYear}/{$endYear} sudah terdaftar.",
                'errors'  => ['start_year' => ["Tahun ajaran {$startYear}/{$endYear} sudah ada."]],
            ], 422);
        }

        $latest = TahunAjaran::orderByDesc('start_year')->first();
        if ($latest && $startYear !== (int) $latest->end_year) {
            return response()->json([
                'status'  => 'error',
                'message' => "Tahun ajaran baru harus berurutan langsung setelah {$latest->name} (wajib start_year = {$latest->end_year}).",
                'errors'  => ['start_year' => ["Nilai start_year yang diizinkan saat ini hanya {$latest->end_year}."]],
            ], 422);
        }

        $active = TahunAjaran::where('status', 'aktif')->first();
        if ($active) {
            $alreadyHasFuture = TahunAjaran::where('start_year', '>', $active->start_year)->exists();
            if ($alreadyHasFuture) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Sudah terdapat tahun ajaran calon berikutnya di depan tahun ajaran aktif. Tidak dapat menambah tahun ajaran baru lagi sebelum tahun ajaran tersebut diaktifkan.',
                    'errors'  => ['start_year' => ['Maksimal hanya 1 tahun ajaran calon di depan tahun ajaran aktif.']],
                ], 422);
            }
        }

        $created = TahunAjaran::create([
            'name'       => "{$startYear}/{$endYear}",
            'start_year' => $startYear,
            'end_year'   => $endYear,
            'status'     => 'arsip',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => "Tahun ajaran {$created->name} berhasil ditambahkan dengan status arsip.",
            'data'    => $this->serializeTahunAjaran($created),
        ], 201);
    }

    // =========================================================================
    // 2. KENAIKAN KELAS (KANDIDAT, TEMPLATE EXCEL, DRY-RUN & EKSEKUSI KETAT)
    // =========================================================================

    public function kandidatNaikKelas(Request $request): JsonResponse
    {
        $settings = PengaturanSekolah::current();
        $sourceId = trim((string) $request->query('source_academic_year_id', ''))
            ?: ($settings?->academic_year_id_active ?? TahunAjaran::where('status', 'aktif')->value('id'));

        $source = $sourceId ? TahunAjaran::find($sourceId) : null;
        if (!$source) {
            return $this->notFoundResponse('Tahun ajaran asal tidak ditemukan.');
        }

        $targetId = trim((string) $request->query('target_academic_year_id', ''));
        $target = $targetId !== ''
            ? TahunAjaran::find($targetId)
            : TahunAjaran::where('start_year', $source->end_year)->first();

        if ($target && (int) $target->start_year !== (int) $source->end_year) {
            return response()->json([
                'status'  => 'error',
                'message' => "Tahun ajaran tujuan ({$target->name}) harus berurutan langsung setelah {$source->name}.",
                'errors'  => ['target_academic_year_id' => ['Tahun ajaran tujuan tidak berurutan langsung.']],
            ], 422);
        }

        [$minGrade, $maxGrade] = EnrollmentTable::getGradeBounds();

        $belumLulusAkhir = EnrollmentSiswa::where('academic_year_id', $source->id)
            ->where('status', 'aktif')
            ->whereHas('kelas', fn ($q) => $q->where('grade_level', $maxGrade))
            ->count();

        $enrollmentsAsal = EnrollmentSiswa::where('academic_year_id', $source->id)
            ->where('status', 'aktif')
            ->with(['siswa:id,name,nisn,status', 'kelas:id,name,grade_level'])
            ->get();

        $alreadyInTargetIds = $target
            ? EnrollmentSiswa::where('academic_year_id', $target->id)->pluck('student_id')->flip()->all()
            : [];

        $ringkasanPerKelas = $enrollmentsAsal
            ->groupBy(fn (EnrollmentSiswa $e): string => $e->kelas?->name ?? 'Tanpa Kelas')
            ->map(function ($group, $kelasName) use ($alreadyInTargetIds, $maxGrade): array {
                $firstKelas = $group->first()?->kelas;
                $sudahDitempatkan = $group->filter(fn ($e): bool => isset($alreadyInTargetIds[$e->student_id]))->count();

                return [
                    'kelas'                => $kelasName,
                    'grade_level'          => $firstKelas?->grade_level,
                    'is_tingkat_akhir'     => $firstKelas?->grade_level === $maxGrade,
                    'total_aktif'          => $group->count(),
                    'sudah_di_ta_tujuan'   => $sudahDitempatkan,
                    'belum_di_ta_tujuan'   => $group->count() - $sudahDitempatkan,
                ];
            })
            ->sortBy('kelas', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        $kandidat = $enrollmentsAsal
            ->filter(function (EnrollmentSiswa $e) use ($alreadyInTargetIds, $maxGrade): bool {
                return $e->siswa
                    && $e->siswa->status === 'aktif'
                    && $e->kelas
                    && $e->kelas->grade_level < $maxGrade
                    && !isset($alreadyInTargetIds[$e->student_id]);
            })
            ->map(fn (EnrollmentSiswa $e): array => [
                'nisn'         => $e->siswa->nisn,
                'nama'         => $e->siswa->name,
                'kelas_asal'   => $e->kelas->name,
                'tingkat_asal' => $e->kelas->grade_level,
            ])
            ->sortBy([['kelas_asal', 'asc'], ['nama', 'asc']])
            ->values()
            ->all();

        $daftarKelas = Kelas::orderBy('grade_level')->orderBy('name')->get(['id', 'name', 'grade_level', 'major'])
            ->map(fn (Kelas $k): array => [
                'id'          => $k->id,
                'name'        => $k->name,
                'grade_level' => (int) $k->grade_level,
                'major'       => $k->major,
            ])
            ->values()
            ->all();

        return response()->json([
            'status' => 'success',
            'meta'   => [
                'enable_promotion_features' => (bool) ($settings?->enable_promotion_features),
                'school_level'              => strtoupper((string) ($settings?->school_level ?? 'SMP')),
                'grade_bounds'              => ['min' => $minGrade, 'max' => $maxGrade],
                'source_academic_year'      => $this->serializeTahunAjaran($source),
                'target_academic_year'      => $target ? $this->serializeTahunAjaran($target) : null,
                'kelas_akhir_belum_lulus'   => $belumLulusAkhir,
                'total_kandidat_belum_naik' => count($kandidat),
            ],
            'ringkasan_per_kelas' => $ringkasanPerKelas,
            'daftar_kelas'        => $daftarKelas,
            'kandidat'            => $kandidat,
        ]);
    }

    public function templateNaikKelas(Request $request): BinaryFileResponse|JsonResponse
    {
        $settings = PengaturanSekolah::current();
        $sourceId = trim((string) $request->query('source_academic_year_id', ''))
            ?: ($settings?->academic_year_id_active ?? TahunAjaran::where('status', 'aktif')->value('id'));

        $source = $sourceId ? TahunAjaran::find($sourceId) : null;
        if (!$source) {
            return $this->notFoundResponse('Tahun ajaran asal tidak ditemukan.');
        }

        $targetId = trim((string) $request->query('target_academic_year_id', ''));
        $target = $targetId !== ''
            ? TahunAjaran::find($targetId)
            : TahunAjaran::where('start_year', $source->end_year)->first();

        if (!$target) {
            return $this->notFoundResponse("Tahun ajaran tujuan setelah {$source->name} belum tersedia.");
        }

        if ((int) $target->start_year !== (int) $source->end_year) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tahun ajaran tujuan harus berurutan langsung setelah tahun ajaran asal.',
            ], 422);
        }

        $safeName = str_replace('/', '-', $source->name) . '_ke_' . str_replace('/', '-', $target->name);

        return Excel::download(
            new SiswaNaikKelasExport($source->id, $target->id),
            'template_naik_kelas_' . $safeName . '.xlsx'
        );
    }

    public function executeNaikKelas(Request $request): JsonResponse
    {
        if ($blocked = $this->ensurePromotionEnabled()) {
            return $blocked;
        }

        $validator = Validator::make($request->all(), [
            'source_academic_year_id' => ['required', 'string'],
            'target_academic_year_id' => ['required', 'string', 'different:source_academic_year_id'],
            'dry_run'                 => ['nullable', 'boolean'],
            'confirm'                 => ['nullable', 'boolean'],
            'abaikan_kelas_akhir'     => ['nullable', 'boolean'],
            'notes'                   => ['nullable', 'string', 'max:500'],
            'file'                    => ['nullable', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'items'                   => ['nullable', 'array', 'min:1'],
            'items.*.nisn'            => ['required_with:items', 'string', 'max:50'],
            'items.*.kelas_baru'      => ['required_with:items', 'string', 'max:100'],
            'items.*.tinggal_kelas'   => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        if (!$request->hasFile('file') && !$request->filled('items')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kirim daftar siswa melalui field items (JSON) atau upload file Excel (.xlsx) pada field file.',
                'errors'  => ['items' => ['Wajib mengirim items atau file Excel (.xlsx).']],
            ], 422);
        }

        $dryRun = $request->has('dry_run') ? filter_var($request->input('dry_run'), FILTER_VALIDATE_BOOLEAN) : true;
        $confirm = filter_var($request->input('confirm', false), FILTER_VALIDATE_BOOLEAN);
        $abaikanKelasAkhir = filter_var($request->input('abaikan_kelas_akhir', false), FILTER_VALIDATE_BOOLEAN);

        if (!$dryRun && !$confirm) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Eksekusi kenaikan kelas nyata wajib menyertakan confirm=true setelah simulasi (dry_run=true).',
                'errors'  => ['confirm' => ['Set confirm=true untuk mengeksekusi kenaikan kelas.']],
            ], 422);
        }

        $source = TahunAjaran::find((string) $request->input('source_academic_year_id'));
        $target = TahunAjaran::find((string) $request->input('target_academic_year_id'));

        if (!$source || !$target) {
            return $this->notFoundResponse('Tahun ajaran asal atau tujuan tidak ditemukan.');
        }

        if ((int) $target->start_year !== (int) $source->end_year) {
            return response()->json([
                'status'  => 'error',
                'message' => "Tahun ajaran tujuan ({$target->name}) harus berurutan langsung setelah tahun ajaran asal ({$source->name}).",
                'errors'  => ['target_academic_year_id' => ['Tahun ajaran tujuan harus berurutan langsung.']],
            ], 422);
        }

        [$minGrade, $maxGrade] = EnrollmentTable::getGradeBounds();

        $belumLulusAkhir = EnrollmentSiswa::where('academic_year_id', $source->id)
            ->where('status', 'aktif')
            ->whereHas('kelas', fn ($q) => $q->where('grade_level', $maxGrade))
            ->count();

        if ($belumLulusAkhir > 0 && !$abaikanKelasAkhir) {
            return response()->json([
                'status'  => 'error',
                'message' => "Masih ada {$belumLulusAkhir} siswa tingkat akhir (kelas {$maxGrade}) di TA {$source->name} yang belum diluluskan. Luluskan terlebih dahulu di Portal Akademik atau kirim abaikan_kelas_akhir=true jika memang disengaja.",
                'errors'  => ['kelas_akhir' => ["Masih ada {$belumLulusAkhir} siswa kelas {$maxGrade} yang berstatus aktif."]],
            ], 422);
        }

        // Parse input rows (Excel atau JSON)
        $fromExcel = $request->hasFile('file');
        $rawItems = [];

        if ($fromExcel) {
            try {
                $sheets = Excel::toArray(new \stdClass(), $request->file('file')->getRealPath());
                $sheet = $sheets[0] ?? [];
                $headers = $sheet[0] ?? [];

                $h0 = strtolower(trim((string) ($headers[0] ?? '')));
                $h1 = strtolower(trim((string) ($headers[1] ?? '')));
                $h5 = strtolower(trim((string) ($headers[5] ?? '')));

                if ($h0 !== 'nisn' || $h1 !== 'nama siswa' || !str_starts_with($h5, 'kelas baru')) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Format file Excel tidak sesuai Template Naik Kelas (kolom A=NISN, B=Nama Siswa, F=Kelas Baru).',
                        'errors'  => ['file' => ['Header file Excel tidak valid. Gunakan endpoint GET /api/setup/naik-kelas/template.']],
                    ], 422);
                }

                foreach (array_slice($sheet, 1) as $rowIndex => $row) {
                    $nisn = trim((string) ($row[0] ?? ''));
                    $kelasBaru = trim((string) ($row[5] ?? ''));
                    if ($nisn === '' || $kelasBaru === '') {
                        continue;
                    }
                    $rawItems[] = [
                        'row'           => $rowIndex + 2,
                        'nisn'          => $nisn,
                        'kelas_baru'    => $kelasBaru,
                        'tinggal_kelas' => null, // Di Excel, grade sama otomatis dianggap tinggal kelas
                    ];
                }
            } catch (Throwable $e) {
                report($e);

                return response()->json([
                    'status'  => 'error',
                    'message' => 'Gagal membaca berkas Excel kenaikan kelas.',
                    'errors'  => ['file' => ['Berkas Excel tidak dapat dibaca.']],
                ], 422);
            }
        } else {
            foreach ((array) $request->input('items', []) as $idx => $entry) {
                $rawItems[] = [
                    'row'           => $idx + 1,
                    'nisn'          => trim((string) ($entry['nisn'] ?? '')),
                    'kelas_baru'    => trim((string) ($entry['kelas_baru'] ?? '')),
                    'tinggal_kelas' => array_key_exists('tinggal_kelas', $entry)
                        ? filter_var($entry['tinggal_kelas'], FILTER_VALIDATE_BOOLEAN)
                        : false,
                ];
            }
        }

        if (empty($rawItems)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada baris siswa yang memiliki NISN dan Kelas Baru terisi.',
                'errors'  => ['items' => ['Daftar siswa kosong.']],
            ], 422);
        }

        // Preload lookup maps
        $nisnList = array_values(array_unique(array_column($rawItems, 'nisn')));
        $studentsByNisn = Siswa::whereIn('nisn', $nisnList)->get(['id', 'name', 'nisn', 'status'])->keyBy('nisn');
        $classesByLower = Kelas::all(['id', 'name', 'grade_level'])->keyBy(fn (Kelas $k): string => mb_strtolower($k->name));

        $studentIds = $studentsByNisn->pluck('id')->all();
        $oldEnrollments = EnrollmentSiswa::where('academic_year_id', $source->id)
            ->whereIn('student_id', $studentIds)
            ->with('kelas:id,name,grade_level')
            ->get()
            ->keyBy('student_id');
        $existingTargetEnrollments = EnrollmentSiswa::where('academic_year_id', $target->id)
            ->whereIn('student_id', $studentIds)
            ->pluck('id', 'student_id')
            ->all();

        $plan = [];
        $skipped = [];
        $errors = [];
        $seenNisns = [];

        foreach ($rawItems as $item) {
            $nisn = $item['nisn'];
            $kelasBaruName = $item['kelas_baru'];
            $rowLabel = $fromExcel ? "Baris {$item['row']}" : "Item #{$item['row']}";

            if (isset($seenNisns[$nisn])) {
                $errors[] = "{$rowLabel}: NISN {$nisn} duplikat dalam satu request.";
                continue;
            }
            $seenNisns[$nisn] = true;

            $siswa = $studentsByNisn->get($nisn);
            if (!$siswa) {
                $errors[] = "{$rowLabel}: Siswa dengan NISN {$nisn} tidak ditemukan.";
                continue;
            }

            if ($siswa->status !== 'aktif') {
                $errors[] = "{$rowLabel}: Siswa {$siswa->name} ({$nisn}) tidak berstatus aktif (status: {$siswa->status}).";
                continue;
            }

            $targetKelas = $classesByLower->get(mb_strtolower($kelasBaruName));
            if (!$targetKelas) {
                $errors[] = "{$rowLabel}: Kelas tujuan '{$kelasBaruName}' tidak ditemukan.";
                continue;
            }

            if (isset($existingTargetEnrollments[$siswa->id])) {
                $skipped[] = [
                    'nisn'   => $nisn,
                    'nama'   => $siswa->name,
                    'alasan' => "Sudah terdaftar di TA {$target->name}.",
                ];
                continue;
            }

            $oldEnrollment = $oldEnrollments->get($siswa->id);
            $oldGrade = $oldEnrollment?->kelas?->grade_level;
            $newGrade = (int) $targetKelas->grade_level;

            if ($oldEnrollment && $oldGrade !== null) {
                if ((int) $oldGrade >= $maxGrade && $newGrade > (int) $oldGrade) {
                    $errors[] = "{$rowLabel}: {$siswa->name} ({$nisn}) berada di tingkat akhir ({$oldGrade}) dan tidak dapat dinaikkan lagi.";
                    continue;
                }

                $diff = $newGrade - (int) $oldGrade;
                if ($diff > 1) {
                    $errors[] = "{$rowLabel}: {$siswa->name} ({$nisn}) melompat lebih dari 1 tingkat ({$oldGrade} -> {$newGrade}).";
                    continue;
                }
                if ($diff < 0) {
                    $errors[] = "{$rowLabel}: {$siswa->name} ({$nisn}) turun tingkat ({$oldGrade} -> {$newGrade}) tidak diizinkan.";
                    continue;
                }

                if ($diff === 0) {
                    if ($item['tinggal_kelas'] === false) {
                        $errors[] = "{$rowLabel}: {$siswa->name} ({$nisn}) tetap di tingkat {$oldGrade}. Set tinggal_kelas=true jika memang tinggal kelas.";
                        continue;
                    }
                    $decision = 'tinggal';
                } else {
                    $decision = 'naik';
                }
            } else {
                // Siswa baru (belum ada enrollment di TA asal)
                if ($newGrade !== $minGrade) {
                    $errors[] = "{$rowLabel}: Siswa baru {$siswa->name} ({$nisn}) harus ditempatkan pada tingkat awal (kelas {$minGrade}), bukan kelas {$newGrade}.";
                    continue;
                }
                $decision = 'baru';
            }

            $plan[] = [
                'siswa'          => $siswa,
                'old_enrollment' => $oldEnrollment,
                'target_kelas'   => $targetKelas,
                'decision'       => $decision,
            ];
        }

        if (!empty($errors)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validasi kenaikan kelas gagal. Tidak ada data yang diubah.',
                'errors'  => ['items' => $errors],
                'meta'    => [
                    'dry_run'       => $dryRun,
                    'total_errors'  => count($errors),
                    'total_skipped' => count($skipped),
                ],
            ], 422);
        }

        $summary = [
            'naik'         => collect($plan)->where('decision', 'naik')->count(),
            'tinggal'      => collect($plan)->where('decision', 'tinggal')->count(),
            'siswa_baru'   => collect($plan)->where('decision', 'baru')->count(),
            'dilewati'     => count($skipped),
            'total_proses' => count($plan),
        ];

        $previewItems = array_map(static fn (array $p): array => [
            'nisn'       => $p['siswa']->nisn,
            'nama'       => $p['siswa']->name,
            'kelas_asal' => $p['old_enrollment']?->kelas?->name,
            'kelas_baru' => $p['target_kelas']->name,
            'keputusan'  => $p['decision'],
        ], $plan);

        if ($dryRun) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Simulasi (dry-run) kenaikan kelas valid. Kirim ulang dengan dry_run=false dan confirm=true untuk mengeksekusi.',
                'meta'    => [
                    'dry_run'                 => true,
                    'source_academic_year'    => $source->name,
                    'target_academic_year'    => $target->name,
                    'kelas_akhir_belum_lulus' => $belumLulusAkhir,
                    'ringkasan'               => $summary,
                ],
                'data'    => $previewItems,
                'skipped' => $skipped,
            ]);
        }

        $logId = null;

        DB::transaction(function () use ($plan, $source, $target, $request, &$logId): void {
            $executor = User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->first()
                ?? User::first();

            $log = null;
            if ($executor && collect($plan)->contains(fn (array $p): bool => $p['old_enrollment'] !== null)) {
                $notes = trim((string) $request->input('notes', ''));
                $log = LogKenaikan::create([
                    'academic_year_from_id' => $source->id,
                    'academic_year_to_id'   => $target->id,
                    'executed_by'           => $executor->id,
                    'notes'                 => 'Muse API' . ($notes !== '' ? ': ' . $notes : ''),
                ]);
                $logId = $log->id;
            }

            foreach ($plan as $row) {
                /** @var Siswa $siswa */
                $siswa = $row['siswa'];
                /** @var ?EnrollmentSiswa $oldEnrollment */
                $oldEnrollment = $row['old_enrollment'];
                /** @var Kelas $targetKelas */
                $targetKelas = $row['target_kelas'];
                $decision = $row['decision'];

                if ($oldEnrollment && in_array($decision, ['naik', 'tinggal'], true)) {
                    $oldEnrollment->update(['status' => $decision]);
                }

                $newEnrollment = EnrollmentSiswa::create([
                    'student_id'       => $siswa->id,
                    'class_id'         => $targetKelas->id,
                    'academic_year_id' => $target->id,
                    'status'           => 'aktif',
                ]);

                if ($log && $oldEnrollment && in_array($decision, ['naik', 'tinggal'], true)) {
                    DetailLogKenaikan::create([
                        'promotion_log_id'  => $log->id,
                        'student_id'        => $siswa->id,
                        'old_enrollment_id' => $oldEnrollment->id,
                        'new_enrollment_id' => $newEnrollment->id,
                        'decision'          => $decision,
                    ]);
                }
            }
        });

        return response()->json([
            'status'  => 'success',
            'message' => "Kenaikan kelas dari TA {$source->name} ke TA {$target->name} berhasil dieksekusi.",
            'meta'    => [
                'dry_run'              => false,
                'promotion_log_id'     => $logId,
                'source_academic_year' => $source->name,
                'target_academic_year' => $target->name,
                'ringkasan'            => $summary,
            ],
            'data'    => $previewItems,
            'skipped' => $skipped,
        ]);
    }

    // =========================================================================
    // 3. MASTER KELAS (/api/setup/kelas) — READ, CREATE, UPDATE (TANPA DELETE)
    // =========================================================================

    public function indexKelas(Request $request): JsonResponse
    {
        $grade = $request->query('grade_level');
        $search = trim((string) $request->query('search', ''));

        $items = Kelas::query()
            ->when($grade !== null && $grade !== '', fn ($q) => $q->where('grade_level', (int) $grade))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get()
            ->map(fn (Kelas $k): array => $this->serializeKelas($k))
            ->values();

        [$minGrade, $maxGrade] = EnrollmentTable::getGradeBounds();

        return response()->json([
            'status' => 'success',
            'meta'   => [
                'total'        => $items->count(),
                'grade_bounds' => ['min' => $minGrade, 'max' => $maxGrade],
            ],
            'data' => $items->all(),
        ]);
    }

    public function storeKelas(Request $request): JsonResponse
    {
        [$minGrade, $maxGrade] = EnrollmentTable::getGradeBounds();

        $validator = Validator::make($request->all(), [
            'name'        => ['required', 'string', 'max:50'],
            'grade_level' => ['required', 'integer', "min:{$minGrade}", "max:{$maxGrade}"],
            'major'       => ['nullable', 'string', 'max:100'],
        ], [
            'grade_level.min' => "Tingkat kelas untuk jenjang sekolah ini minimal kelas {$minGrade}.",
            'grade_level.max' => "Tingkat kelas untuk jenjang sekolah ini maksimal kelas {$maxGrade}.",
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $validated = $validator->validated();
        $name = trim((string) $validated['name']);

        if (Kelas::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Kelas '{$name}' sudah terdaftar.",
                'errors'  => ['name' => ["Kelas '{$name}' sudah ada."]],
            ], 422);
        }

        $kelas = Kelas::create([
            'name'        => $name,
            'grade_level' => (int) $validated['grade_level'],
            'major'       => isset($validated['major']) && trim((string) $validated['major']) !== '' ? trim((string) $validated['major']) : null,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Master kelas berhasil ditambahkan.',
            'id'      => $kelas->id,
            'data'    => $this->serializeKelas($kelas),
        ], 201);
    }

    public function updateKelas(Request $request, string $id): JsonResponse
    {
        $kelas = Kelas::find($id);
        if (!$kelas) {
            return $this->notFoundResponse('Master kelas tidak ditemukan.');
        }

        [$minGrade, $maxGrade] = EnrollmentTable::getGradeBounds();

        $validator = Validator::make($request->all(), [
            'name'        => ['sometimes', 'required', 'string', 'max:50'],
            'grade_level' => ['sometimes', 'required', 'integer', "min:{$minGrade}", "max:{$maxGrade}"],
            'major'       => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $validated = $validator->validated();
        if (empty($validated)) {
            return $this->emptyPayloadResponse();
        }

        $data = [];
        if (array_key_exists('name', $validated)) {
            $name = trim((string) $validated['name']);
            $dup = Kelas::where('id', '!=', $kelas->id)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->exists();
            if ($dup) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Kelas '{$name}' sudah terdaftar.",
                    'errors'  => ['name' => ["Kelas '{$name}' sudah ada."]],
                ], 422);
            }
            $data['name'] = $name;
        }
        if (array_key_exists('grade_level', $validated)) {
            $data['grade_level'] = (int) $validated['grade_level'];
        }
        if (array_key_exists('major', $validated)) {
            $data['major'] = is_string($validated['major']) && trim($validated['major']) !== '' ? trim($validated['major']) : null;
        }

        $kelas->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Master kelas berhasil diperbarui.',
            'id'      => $kelas->id,
            'data'    => $this->serializeKelas($kelas->fresh()),
        ]);
    }

    // =========================================================================
    // 4. MASTER JABATAN (/api/setup/jabatan)
    // =========================================================================

    public function indexJabatan(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $items = Jabatan::query()
            ->when($search !== '', fn ($q) => $q->where('nama_jabatan', 'like', "%{$search}%"))
            ->orderBy('nama_jabatan')
            ->get()
            ->map(fn (Jabatan $j): array => $this->serializeJabatan($j))
            ->values();

        return response()->json([
            'status' => 'success',
            'meta'   => ['total' => $items->count()],
            'data'   => $items->all(),
        ]);
    }

    public function storeJabatan(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama_jabatan' => ['required', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $nama = trim((string) $validator->validated()['nama_jabatan']);
        if (Jabatan::whereRaw('LOWER(nama_jabatan) = ?', [mb_strtolower($nama)])->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Jabatan '{$nama}' sudah terdaftar.",
                'errors'  => ['nama_jabatan' => ["Jabatan '{$nama}' sudah ada."]],
            ], 422);
        }

        $jabatan = Jabatan::create(['nama_jabatan' => $nama]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Master jabatan berhasil ditambahkan.',
            'id'      => $jabatan->id,
            'data'    => $this->serializeJabatan($jabatan),
        ], 201);
    }

    public function updateJabatan(Request $request, string $id): JsonResponse
    {
        $jabatan = Jabatan::find($id);
        if (!$jabatan) {
            return $this->notFoundResponse('Master jabatan tidak ditemukan.');
        }

        $validator = Validator::make($request->all(), [
            'nama_jabatan' => ['required', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $nama = trim((string) $validator->validated()['nama_jabatan']);
        $dup = Jabatan::where('id', '!=', $jabatan->id)
            ->whereRaw('LOWER(nama_jabatan) = ?', [mb_strtolower($nama)])
            ->exists();
        if ($dup) {
            return response()->json([
                'status'  => 'error',
                'message' => "Jabatan '{$nama}' sudah terdaftar.",
                'errors'  => ['nama_jabatan' => ["Jabatan '{$nama}' sudah ada."]],
            ], 422);
        }

        $jabatan->update(['nama_jabatan' => $nama]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Master jabatan berhasil diperbarui.',
            'id'      => $jabatan->id,
            'data'    => $this->serializeJabatan($jabatan->fresh()),
        ]);
    }

    public function destroyJabatan(string $id): JsonResponse
    {
        $jabatan = Jabatan::find($id);
        if (!$jabatan) {
            return $this->notFoundResponse('Master jabatan tidak ditemukan.');
        }

        $isCore = in_array(mb_strtolower($jabatan->nama_jabatan), array_map('mb_strtolower', Jabatan::SYSTEM_CORE_NAMES), true);
        if ($isCore) {
            return response()->json([
                'status'  => 'error',
                'message' => "Jabatan inti sistem '{$jabatan->nama_jabatan}' tidak boleh dihapus.",
            ], 422);
        }

        if ($jabatan->gurus()->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Jabatan '{$jabatan->nama_jabatan}' tidak dapat dihapus karena masih digunakan oleh guru.",
            ], 422);
        }

        $jabatan->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Master jabatan berhasil dihapus.',
            'id'      => $jabatan->id,
        ]);
    }

    // =========================================================================
    // 5. MASTER MATA PELAJARAN (/api/setup/mapel)
    // =========================================================================

    public function indexMapel(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        $items = MataPelajaran::query()
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('nama_mapel', 'like', "%{$search}%")
                    ->orWhere('kode_mapel', 'like', "%{$search}%");
            }))
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('nama_mapel')
            ->get()
            ->map(fn (MataPelajaran $m): array => $this->serializeMapel($m))
            ->values();

        return response()->json([
            'status' => 'success',
            'meta'   => ['total' => $items->count()],
            'data'   => $items->all(),
        ]);
    }

    public function storeMapel(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama_mapel'  => ['required', 'string', 'max:150'],
            'kode_mapel'  => ['nullable', 'string', 'max:30'],
            'kategori'    => ['nullable', 'string', 'max:50'],
            'kkm_default' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $validated = $validator->validated();
        $nama = trim((string) $validated['nama_mapel']);

        if (MataPelajaran::whereRaw('LOWER(nama_mapel) = ?', [mb_strtolower($nama)])->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Mata pelajaran '{$nama}' sudah terdaftar.",
                'errors'  => ['nama_mapel' => ["Mata pelajaran '{$nama}' sudah ada."]],
            ], 422);
        }

        $mapel = MataPelajaran::create([
            'nama_mapel'  => $nama,
            'kode_mapel'  => isset($validated['kode_mapel']) && trim((string) $validated['kode_mapel']) !== '' ? strtoupper(trim((string) $validated['kode_mapel'])) : null,
            'kategori'    => isset($validated['kategori']) && trim((string) $validated['kategori']) !== '' ? trim((string) $validated['kategori']) : 'Umum',
            'kkm_default' => array_key_exists('kkm_default', $validated) && $validated['kkm_default'] !== null ? (float) $validated['kkm_default'] : 75,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Master mata pelajaran berhasil ditambahkan.',
            'id'      => $mapel->id,
            'data'    => $this->serializeMapel($mapel),
        ], 201);
    }

    public function updateMapel(Request $request, string $id): JsonResponse
    {
        $mapel = MataPelajaran::find($id);
        if (!$mapel) {
            return $this->notFoundResponse('Master mata pelajaran tidak ditemukan.');
        }

        $validator = Validator::make($request->all(), [
            'nama_mapel'  => ['sometimes', 'required', 'string', 'max:150'],
            'kode_mapel'  => ['sometimes', 'nullable', 'string', 'max:30'],
            'kategori'    => ['sometimes', 'nullable', 'string', 'max:50'],
            'kkm_default' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $validated = $validator->validated();
        if (empty($validated)) {
            return $this->emptyPayloadResponse();
        }

        $data = [];
        if (array_key_exists('nama_mapel', $validated)) {
            $nama = trim((string) $validated['nama_mapel']);
            $dup = MataPelajaran::where('id', '!=', $mapel->id)
                ->whereRaw('LOWER(nama_mapel) = ?', [mb_strtolower($nama)])
                ->exists();
            if ($dup) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Mata pelajaran '{$nama}' sudah terdaftar.",
                    'errors'  => ['nama_mapel' => ["Mata pelajaran '{$nama}' sudah ada."]],
                ], 422);
            }
            $data['nama_mapel'] = $nama;
        }
        if (array_key_exists('kode_mapel', $validated)) {
            $data['kode_mapel'] = is_string($validated['kode_mapel']) && trim($validated['kode_mapel']) !== '' ? strtoupper(trim($validated['kode_mapel'])) : null;
        }
        if (array_key_exists('kategori', $validated)) {
            $data['kategori'] = is_string($validated['kategori']) && trim($validated['kategori']) !== '' ? trim($validated['kategori']) : 'Umum';
        }
        if (array_key_exists('kkm_default', $validated) && $validated['kkm_default'] !== null) {
            $data['kkm_default'] = (float) $validated['kkm_default'];
        }

        $mapel->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Master mata pelajaran berhasil diperbarui.',
            'id'      => $mapel->id,
            'data'    => $this->serializeMapel($mapel->fresh()),
        ]);
    }

    public function destroyMapel(string $id): JsonResponse
    {
        $mapel = MataPelajaran::find($id);
        if (!$mapel) {
            return $this->notFoundResponse('Master mata pelajaran tidak ditemukan.');
        }

        if ($mapel->pengajarans()->exists() || $mapel->gurus()->exists() || $mapel->ujianAkademiks()->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Mata pelajaran '{$mapel->nama_mapel}' tidak dapat dihapus karena masih digunakan pada pengajaran, guru, atau ujian.",
            ], 422);
        }

        $mapel->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Master mata pelajaran berhasil dihapus.',
            'id'      => $mapel->id,
        ]);
    }

    // =========================================================================
    // HELPERS & SERIALIZERS
    // =========================================================================

    private function ensurePromotionEnabled(): ?JsonResponse
    {
        $enabled = (bool) (PengaturanSekolah::current()?->enable_promotion_features);

        if (!$enabled) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Fitur Tahun Ajaran & Kenaikan Kelas sedang dikunci oleh Admin Sekolah. Aktifkan toggle "Aktifkan Tombol Kenaikan & Kelulusan Kelas" di /portal-akademik/pengaturan-akademik terlebih dahulu.',
            ], 403);
        }

        return null;
    }

    private function validationErrorResponse(array $errors): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => 'Validasi gagal. Periksa kembali data yang dikirim.',
            'errors'  => $errors,
        ], 422);
    }

    private function emptyPayloadResponse(): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => 'Minimal satu field harus dikirim untuk diperbarui.',
            'errors'  => ['payload' => ['Tidak ada data perubahan yang dikirim.']],
        ], 422);
    }

    private function notFoundResponse(string $message): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => $message,
        ], 404);
    }

    private function serializeTahunAjaran(TahunAjaran $y): array
    {
        return [
            'id'         => $y->id,
            'name'       => $y->name,
            'start_year' => (int) $y->start_year,
            'end_year'   => (int) $y->end_year,
            'status'     => $y->status,
        ];
    }

    private function serializeKelas(Kelas $k): array
    {
        return [
            'id'          => $k->id,
            'name'        => $k->name,
            'grade_level' => (int) $k->grade_level,
            'major'       => $k->major,
        ];
    }

    private function serializeJabatan(Jabatan $j): array
    {
        $isCore = in_array(mb_strtolower($j->nama_jabatan), array_map('mb_strtolower', Jabatan::SYSTEM_CORE_NAMES), true);

        return [
            'id'             => $j->id,
            'nama_jabatan'   => $j->nama_jabatan,
            'is_system_core' => $isCore,
        ];
    }

    private function serializeMapel(MataPelajaran $m): array
    {
        return [
            'id'          => $m->id,
            'nama_mapel'  => $m->nama_mapel,
            'kode_mapel'  => $m->kode_mapel,
            'kategori'    => $m->kategori,
            'kkm_default' => $m->kkm_default !== null ? (float) $m->kkm_default : null,
        ];
    }
}
