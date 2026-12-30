<?php

namespace App\Services\DapodikBridge;

use App\Models\DapodikMissingStudent;
use App\Models\DapodikNisnConflict;
use App\Models\DapodikPendingChange;
use App\Models\EnrollmentSiswa;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DapodikSiswaSyncService
{
    /**
     * Sinkronisasi batch Peserta Didik dari getPesertaDidik ke students, users,
     * student_presensi_profiles (otomatis via Siswa::booted), dan student_enrollments.
     * Mendukung Tahap 5: dry_run preview, review_mode (antrean persetujuan perubahan),
     * policy flags (overwrite_address, overwrite_phone), deteksi reaktivasi siswa lulus/mutasi,
     * dan persistensi missing_students dengan saran Lulus vs Mutasi.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, string>|null  $allActiveDapodikIds
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function sync(
        array $items,
        ?string $semesterId = null,
        ?array $allActiveDapodikIds = null,
        array $options = []
    ): array {
        $dryRun = (bool) ($options['dry_run'] ?? false);
        $reviewMode = (bool) ($options['review_mode'] ?? false);
        $overwriteAddress = (bool) ($options['overwrite_address'] ?? false);
        $overwritePhone = (bool) ($options['overwrite_phone'] ?? true);
        $batchId = $options['batch_id'] ?? null;

        if (! $dryRun) {
            Config::set('hashing.bcrypt.rounds', 4);
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
            Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $queuedForReview = 0;
        $conflicts = [];
        $nisnUpdated = [];
        $previewChanges = [];
        $errors = [];

        $settings = PengaturanSekolah::first();
        $schoolLevel = $settings?->school_level ?? 'SMP';
        $defaultAdmissionClass = match (strtoupper((string) $schoolLevel)) {
            'SD'         => '1',
            'SMA', 'SMK' => '10',
            default      => '7',
        };

        $ta = DapodikNormalizer::resolveAcademicYear($semesterId, null, $dryRun);

        // Preload map kelas by dapodik_id & normalized name
        $allClasses = Kelas::all(['id', 'dapodik_id', 'name']);
        $classByDapodik = $allClasses->whereNotNull('dapodik_id')->pluck('id', 'dapodik_id')->all();
        $classByNorm = $allClasses->mapWithKeys(
            fn (Kelas $k) => [DapodikNormalizer::normalizeClassKey($k->name) => $k->id]
        )->all();

        foreach ($items as $idx => $raw) {
            $pdId = DapodikNormalizer::cleanString($raw['peserta_didik_id'] ?? null);
            $nisn = DapodikNormalizer::cleanDigits($raw['nisn'] ?? null);
            $nama = DapodikNormalizer::cleanString($raw['nama'] ?? null);

            if ($pdId === null || $nisn === null || strlen($nisn) < 5 || $nama === null) {
                $skipped++;
                $errors[] = "Siswa #{$idx}: peserta_didik_id, nisn, atau nama tidak valid.";
                continue;
            }

            $data = $this->extractPayload($raw, $pdId, $nisn, $nama);

            $rombelId = DapodikNormalizer::cleanString($raw['rombongan_belajar_id'] ?? null);
            $namaRombel = DapodikNormalizer::cleanString($raw['nama_rombel'] ?? null);
            $classId = $this->resolveClassId($rombelId, $namaRombel, $classByDapodik, $classByNorm);

            try {
                // 1. Prioritas 1: Match by dapodik_id
                $existing = Siswa::withTrashed()->where('dapodik_id', $data['dapodik_id'])->first();
                $matchedBy = $existing ? 'dapodik_id' : null;

                // 2. Prioritas 2: Match by NISN
                if (! $existing) {
                    $existing = Siswa::withTrashed()->where('nisn', $data['nisn'])->first();
                    $matchedBy = $existing ? 'nisn' : null;
                }

                if ($existing) {
                    if ($existing->trashed()) {
                        $skipped++;
                        continue;
                    }

                    // Cek jika siswa berstatus lulus/mutasi muncul kembali di Dapodik
                    if ($existing->status !== 'aktif') {
                        if ($dryRun) {
                            $queuedForReview++;
                            $previewChanges[] = [
                                'action'     => 'reactivate_review',
                                'student_id' => $existing->id,
                                'nisn'       => $existing->nisn,
                                'name'       => $existing->name,
                                'changes'    => ['status' => ['old' => $existing->status, 'new' => 'aktif']],
                            ];
                        } else {
                            DapodikPendingChange::updateOrCreate(
                                [
                                    'entity_type' => 'student',
                                    'entity_id'   => $existing->id,
                                    'change_type' => DapodikPendingChange::TYPE_REACTIVATE_STUDENT,
                                    'status'      => DapodikPendingChange::STATUS_PENDING,
                                ],
                                [
                                    'entity_label' => "{$existing->name} ({$existing->nisn})",
                                    'dapodik_id'   => $data['dapodik_id'],
                                    'changes'      => ['status' => ['old' => $existing->status, 'new' => 'aktif']],
                                    'raw_payload'  => $raw,
                                ]
                            );
                            $queuedForReview++;
                        }
                        continue;
                    }

                    $diff = $this->computeStudentDiff($existing, $data, $overwriteAddress, $overwritePhone);
                    $nisnChanging = $matchedBy === 'dapodik_id' && $existing->nisn !== $data['nisn'];

                    if ($dryRun) {
                        if ($nisnChanging) {
                            $diff['nisn'] = ['old' => $existing->nisn, 'new' => $data['nisn']];
                        }
                        if (! empty($diff)) {
                            $updated++;
                            $previewChanges[] = [
                                'action'     => 'update',
                                'student_id' => $existing->id,
                                'nisn'       => $existing->nisn,
                                'name'       => $existing->name,
                                'changes'    => $diff,
                            ];
                        } else {
                            $skipped++;
                        }
                        continue;
                    }

                    $outcome = DB::transaction(function () use (
                        $existing,
                        $matchedBy,
                        $data,
                        $raw,
                        $ta,
                        $classId,
                        $diff,
                        $reviewMode,
                        &$conflicts,
                        &$nisnUpdated
                    ): string {
                        $nisnChanged = false;
                        if ($matchedBy === 'dapodik_id' && $existing->nisn !== $data['nisn']) {
                            $nisnTaken = Siswa::withTrashed()
                                ->where('nisn', $data['nisn'])
                                ->where('id', '!=', $existing->id)
                                ->exists();

                            if ($nisnTaken) {
                                $conflict = $this->recordConflict($existing, $data, 'nisn_taken', $raw);
                                $conflicts[] = $this->formatConflictResponse($conflict);
                                return 'conflict';
                            }

                            $oldNisn = $existing->nisn;
                            $this->applyNisnChange($existing, $oldNisn, $data['nisn']);
                            $nisnChanged = true;
                            $nisnUpdated[] = [
                                'student_id' => $existing->id,
                                'name'       => $existing->name,
                                'old_nisn'   => $oldNisn,
                                'new_nisn'   => $data['nisn'],
                            ];
                        }

                        $boundDapodik = false;
                        if ($matchedBy === 'nisn' && empty($existing->dapodik_id)) {
                            $existing->dapodik_id = $data['dapodik_id'];
                            $boundDapodik = true;
                        }

                        if ($reviewMode && ! empty($diff)) {
                            if ($boundDapodik || $nisnChanged) {
                                $existing->save();
                            }
                            DapodikPendingChange::updateOrCreate(
                                [
                                    'entity_type' => 'student',
                                    'entity_id'   => $existing->id,
                                    'change_type' => DapodikPendingChange::TYPE_FIELD_UPDATE,
                                    'status'      => DapodikPendingChange::STATUS_PENDING,
                                ],
                                [
                                    'entity_label' => "{$existing->name} ({$existing->nisn})",
                                    'dapodik_id'   => $data['dapodik_id'],
                                    'changes'      => $diff,
                                    'raw_payload'  => $raw,
                                ]
                            );
                            $this->ensureEnrollment($existing, $ta?->id, $classId);

                            return 'queued';
                        }

                        foreach ($diff as $field => $pair) {
                            $existing->{$field} = $pair['new'];
                        }

                        if (! empty($diff) || $boundDapodik || $nisnChanged) {
                            $existing->save();
                        }

                        $this->ensureEnrollment($existing, $ta?->id, $classId);

                        return (! empty($diff) || $boundDapodik || $nisnChanged) ? 'updated' : 'skipped';
                    });

                    match ($outcome) {
                        'updated'  => $updated++,
                        'skipped'  => $skipped++,
                        'queued'   => $queuedForReview++,
                        'conflict' => null,
                    };
                    continue;
                }

                // 3. Prioritas 3: Deteksi kandidat duplikat VervalPD (belum punya dapodik_id, NISN berubah)
                [$candidate, $matchReason] = $this->findVervalPdCandidate($data);
                if ($candidate !== null) {
                    if ($dryRun) {
                        $conflicts[] = [
                            'student_id'    => $candidate->id,
                            'current_nisn'  => $candidate->nisn,
                            'incoming_nisn' => $data['nisn'],
                            'incoming_nis'  => $data['nis'],
                            'incoming_name' => $data['name'],
                            'match_reason'  => $matchReason,
                        ];
                    } else {
                        $conflict = $this->recordConflict($candidate, $data, $matchReason, $raw);
                        $conflicts[] = $this->formatConflictResponse($conflict);
                    }
                    continue;
                }

                // 4. Prioritas 4: Siswa baru
                if ($dryRun) {
                    $created++;
                    $previewChanges[] = [
                        'action' => 'create',
                        'nisn'   => $data['nisn'],
                        'name'   => $data['name'],
                    ];
                    continue;
                }

                DB::transaction(function () use ($data, $ta, $classId, $defaultAdmissionClass): void {
                    $email = "{$data['nisn']}@siswa.sekolah.local";
                    $user = User::firstOrCreate(
                        ['email' => $email],
                        [
                            'name'     => $data['name'],
                            'password' => Hash::make($data['nisn']),
                        ]
                    );
                    if (! $user->hasRole('siswa')) {
                        $user->assignRole('siswa');
                    }

                    $safeNis = $data['nis'];
                    if ($safeNis !== null && Siswa::withTrashed()->where('nis', $safeNis)->exists()) {
                        $safeNis = null;
                    }

                    $siswa = Siswa::create([
                        'dapodik_id'      => $data['dapodik_id'],
                        'user_id'         => $user->id,
                        'nisn'            => $data['nisn'],
                        'nis'             => $safeNis,
                        'name'            => $data['name'],
                        'gender'          => $data['gender'],
                        'birth_place'     => $data['birth_place'],
                        'birth_date'      => $data['birth_date'],
                        'religion'        => $data['religion'],
                        'address'         => $data['address'],
                        'no_hp'           => $data['no_hp'],
                        'previous_school' => $data['previous_school'],
                        'admission_date'  => $data['admission_date'],
                        'admission_class' => $defaultAdmissionClass,
                        'child_order'     => $data['child_order'],
                        'nama_ayah'       => $data['nama_ayah'],
                        'pekerjaan_ayah'  => $data['pekerjaan_ayah'],
                        'nama_ibu'        => $data['nama_ibu'],
                        'pekerjaan_ibu'   => $data['pekerjaan_ibu'],
                        'nama_wali'       => $data['nama_wali'],
                        'pekerjaan_wali'  => $data['pekerjaan_wali'],
                        'status'          => 'aktif',
                    ]);

                    $this->ensureEnrollment($siswa, $ta?->id, $classId);
                });

                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Siswa {$nama} ({$nisn}): {$e->getMessage()}";
            }
        }

        // Deteksi & persistensi missing_students (anti-hard-delete) pada chunk terakhir
        $missingStudents = [];
        if (is_array($allActiveDapodikIds) && ! empty($allActiveDapodikIds)) {
            $missingStudents = $this->detectAndPersistMissingStudents(
                $allActiveDapodikIds,
                $ta?->id,
                $schoolLevel,
                $batchId,
                $dryRun
            );
        }

        if (! $dryRun) {
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }

        return [
            'dry_run'           => $dryRun,
            'review_mode'       => $reviewMode,
            'total_received'    => count($items),
            'created'           => $created,
            'updated'           => $updated,
            'skipped'           => $skipped,
            'queued_for_review' => $queuedForReview,
            'pending_review'    => $queuedForReview,
            'conflicts'         => count($conflicts),
            'errors'            => count($errors),
            'nisn_updated'      => $nisnUpdated,
            'nisn_conflicts'    => $conflicts,
            'missing_students'  => $missingStudents,
            'preview_changes'   => $dryRun ? array_slice($previewChanges, 0, 100) : [],
            'error_details'     => array_slice($errors, 0, 20),
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function extractPayload(array $raw, string $pdId, string $nisn, string $nama): array
    {
        return [
            'dapodik_id'      => $pdId,
            'nisn'            => $nisn,
            'nis'             => DapodikNormalizer::cleanString($raw['nipd'] ?? $raw['nis'] ?? null),
            'name'            => $nama,
            'gender'          => DapodikNormalizer::normalizeGender($raw['jenis_kelamin'] ?? $raw['gender'] ?? null),
            'birth_place'     => DapodikNormalizer::cleanString($raw['tempat_lahir'] ?? null),
            'birth_date'      => DapodikNormalizer::normalizeDate($raw['tanggal_lahir'] ?? null),
            'religion'        => DapodikNormalizer::normalizeReligion($raw['agama_id_str'] ?? $raw['agama'] ?? null),
            'address'         => DapodikNormalizer::cleanString($raw['alamat_jalan'] ?? null),
            'no_hp'           => DapodikNormalizer::normalizePhone($raw['nomor_telepon_seluler'] ?? $raw['nomor_telepon_rumah'] ?? null),
            'previous_school' => DapodikNormalizer::cleanString($raw['sekolah_asal'] ?? null),
            'admission_date'  => DapodikNormalizer::normalizeDate($raw['tanggal_masuk_sekolah'] ?? null),
            'child_order'     => DapodikNormalizer::normalizePositiveInt($raw['anak_keberapa'] ?? null),
            'nama_ayah'       => DapodikNormalizer::cleanString($raw['nama_ayah'] ?? null),
            'pekerjaan_ayah'  => DapodikNormalizer::cleanString($raw['pekerjaan_ayah_id_str'] ?? $raw['pekerjaan_ayah'] ?? null),
            'nama_ibu'        => DapodikNormalizer::cleanString($raw['nama_ibu'] ?? null),
            'pekerjaan_ibu'   => DapodikNormalizer::cleanString($raw['pekerjaan_ibu_id_str'] ?? $raw['pekerjaan_ibu'] ?? null),
            'nama_wali'       => DapodikNormalizer::cleanString($raw['nama_wali'] ?? null),
            'pekerjaan_wali'  => DapodikNormalizer::cleanString($raw['pekerjaan_wali_id_str'] ?? $raw['pekerjaan_wali'] ?? null),
        ];
    }

    /**
     * Hitung diff perubahan field aman tanpa menyentuh no_hp_orang_tua, photo_path, status, users.password.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function computeStudentDiff(
        Siswa $siswa,
        array $data,
        bool $overwriteAddress,
        bool $overwritePhone
    ): array {
        $diff = [];

        $simpleFields = [
            'name',
            'gender',
            'birth_place',
            'religion',
            'previous_school',
            'nama_ayah',
            'pekerjaan_ayah',
            'nama_ibu',
            'pekerjaan_ibu',
            'nama_wali',
            'pekerjaan_wali',
        ];

        foreach ($simpleFields as $field) {
            if ($data[$field] !== null && (string) $siswa->{$field} !== (string) $data[$field]) {
                $diff[$field] = ['old' => $siswa->{$field}, 'new' => $data[$field]];
            }
        }

        if ($data['nis'] !== null && (string) $siswa->nis !== (string) $data['nis']) {
            $nisTaken = Siswa::withTrashed()
                ->where('nis', $data['nis'])
                ->where('id', '!=', $siswa->id)
                ->exists();
            if (! $nisTaken) {
                $diff['nis'] = ['old' => $siswa->nis, 'new' => $data['nis']];
            }
        }

        $curBirth = $siswa->birth_date?->format('Y-m-d');
        if ($data['birth_date'] !== null && $curBirth !== $data['birth_date']) {
            $diff['birth_date'] = ['old' => $curBirth, 'new' => $data['birth_date']];
        }

        $curAdmission = $siswa->admission_date?->format('Y-m-d');
        if ($data['admission_date'] !== null && $curAdmission !== $data['admission_date']) {
            $diff['admission_date'] = ['old' => $curAdmission, 'new' => $data['admission_date']];
        }

        if ($data['child_order'] !== null && (int) $siswa->child_order !== (int) $data['child_order']) {
            $diff['child_order'] = ['old' => $siswa->child_order, 'new' => $data['child_order']];
        }

        if ($data['no_hp'] !== null && (string) $siswa->no_hp !== (string) $data['no_hp']) {
            if (empty($siswa->no_hp) || $overwritePhone) {
                $diff['no_hp'] = ['old' => $siswa->no_hp, 'new' => $data['no_hp']];
            }
        }

        if ($data['address'] !== null && (string) $siswa->address !== (string) $data['address']) {
            if ($overwriteAddress || ! DapodikNormalizer::isAddressDetailed($siswa->address)) {
                $diff['address'] = ['old' => $siswa->address, 'new' => $data['address']];
            }
        }

        return $diff;
    }

    private function applyNisnChange(Siswa $siswa, string $oldNisn, string $newNisn): void
    {
        $siswa->nisn = $newNisn;

        $profile = $siswa->presensiProfile;
        if ($profile && $profile->barcode_code === $oldNisn) {
            $profile->update(['barcode_code' => $newNisn]);
        }

        $user = $siswa->user;
        if ($user && $user->email === "{$oldNisn}@siswa.sekolah.local") {
            $newEmail = "{$newNisn}@siswa.sekolah.local";
            if (! User::where('email', $newEmail)->where('id', '!=', $user->id)->exists()) {
                $user->update(['email' => $newEmail]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: ?Siswa, 1: string}
     */
    private function findVervalPdCandidate(array $data): array
    {
        if ($data['nis'] !== null) {
            $byNis = Siswa::whereNull('dapodik_id')
                ->where('nis', $data['nis'])
                ->first();
            if ($byNis) {
                return [$byNis, 'nis_match'];
            }
        }

        if ($data['birth_date'] !== null) {
            $byNameBirth = Siswa::whereNull('dapodik_id')
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($data['name'])])
                ->whereDate('birth_date', $data['birth_date'])
                ->first();
            if ($byNameBirth) {
                return [$byNameBirth, 'name_birth_date_match'];
            }
        }

        return [null, ''];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rawPayload
     */
    private function recordConflict(
        Siswa $candidate,
        array $data,
        string $matchReason,
        array $rawPayload
    ): DapodikNisnConflict {
        return DapodikNisnConflict::updateOrCreate(
            [
                'student_id'    => $candidate->id,
                'incoming_nisn' => $data['nisn'],
                'status'        => DapodikNisnConflict::STATUS_PENDING,
            ],
            [
                'dapodik_id'    => $data['dapodik_id'],
                'current_nisn'  => $candidate->nisn,
                'incoming_nis'  => $data['nis'],
                'incoming_name' => $data['name'],
                'match_reason'  => $matchReason,
                'payload'       => $rawPayload,
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formatConflictResponse(DapodikNisnConflict $conflict): array
    {
        return [
            'conflict_id'   => $conflict->id,
            'student_id'    => $conflict->student_id,
            'current_nisn'  => $conflict->current_nisn,
            'incoming_nisn' => $conflict->incoming_nisn,
            'incoming_nis'  => $conflict->incoming_nis,
            'incoming_name' => $conflict->incoming_name,
            'match_reason'  => $conflict->match_reason,
        ];
    }

    /**
     * @param  array<string, string>  $classByDapodik
     * @param  array<string, string>  $classByNorm
     */
    private function resolveClassId(
        ?string $rombelId,
        ?string $namaRombel,
        array $classByDapodik,
        array $classByNorm
    ): ?string {
        if ($rombelId !== null && isset($classByDapodik[$rombelId])) {
            return $classByDapodik[$rombelId];
        }

        if ($namaRombel !== null) {
            $norm = DapodikNormalizer::normalizeClassKey($namaRombel);
            if (isset($classByNorm[$norm])) {
                return $classByNorm[$norm];
            }
        }

        return null;
    }

    private function ensureEnrollment(Siswa $siswa, ?string $academicYearId, ?string $classId): void
    {
        if ($siswa->status !== 'aktif' || $academicYearId === null || $classId === null) {
            return;
        }

        EnrollmentSiswa::updateOrCreate(
            [
                'student_id'       => $siswa->id,
                'academic_year_id' => $academicYearId,
            ],
            [
                'class_id' => $classId,
                'status'   => 'aktif',
            ]
        );
    }

    /**
     * Deteksi siswa aktif ERP yang tidak ada di daftar aktif Dapodik, simpan ke dapodik_missing_students
     * dengan saran otomatis Lulus (tingkat akhir) vs Mutasi (non-akhir).
     *
     * @param  array<int, string>  $allActiveDapodikIds
     * @return array<int, array<string, mixed>>
     */
    private function detectAndPersistMissingStudents(
        array $allActiveDapodikIds,
        ?string $academicYearId,
        string $schoolLevel,
        ?string $batchId,
        bool $dryRun
    ): array {
        $cleanIds = array_values(array_unique(array_filter(
            array_map(fn ($id) => DapodikNormalizer::cleanString($id), $allActiveDapodikIds)
        )));

        if (empty($cleanIds)) {
            return [];
        }

        // Jika siswa yang sebelumnya pending missing kini sudah muncul lagi di Dapodik, tutup otomatis
        if (! $dryRun) {
            $presentStudentIds = Siswa::whereIn('dapodik_id', $cleanIds)->pluck('id')->all();
            if (! empty($presentStudentIds)) {
                DapodikMissingStudent::pending()
                    ->whereIn('student_id', $presentStudentIds)
                    ->update([
                        'status'      => DapodikMissingStudent::STATUS_IGNORED,
                        'resolved_at' => now(),
                    ]);
            }
        }

        $finalGrade = DapodikNormalizer::finalGradeLevelForSchool($schoolLevel);

        $missing = Siswa::query()
            ->where('status', 'aktif')
            ->where(function ($q) use ($cleanIds) {
                $q->whereNull('dapodik_id')
                    ->orWhereNotIn('dapodik_id', $cleanIds);
            })
            ->with(['enrollments' => function ($q) {
                $q->latest('created_at')->with('kelas:id,name,grade_level');
            }])
            ->get(['id', 'dapodik_id', 'nisn', 'nis', 'name']);

        $result = [];

        foreach ($missing as $s) {
            $lastKelas = $s->enrollments->first()?->kelas;
            $lastGrade = $lastKelas?->grade_level !== null ? (int) $lastKelas->grade_level : null;
            $suggested = ($lastGrade !== null && $lastGrade >= $finalGrade)
                ? DapodikMissingStudent::SUGGEST_GRADUATE
                : DapodikMissingStudent::SUGGEST_MUTATE;

            if (! $dryRun) {
                DapodikMissingStudent::updateOrCreate(
                    [
                        'student_id' => $s->id,
                        'status'     => DapodikMissingStudent::STATUS_PENDING,
                    ],
                    [
                        'academic_year_id' => $academicYearId,
                        'batch_id'         => $batchId,
                        'last_class_name'  => $lastKelas?->name,
                        'last_grade_level' => $lastGrade,
                        'suggested_action' => $suggested,
                    ]
                );
            }

            $result[] = [
                'student_id'       => $s->id,
                'dapodik_id'       => $s->dapodik_id,
                'nisn'             => $s->nisn,
                'nis'              => $s->nis,
                'name'             => $s->name,
                'class_name'       => $lastKelas?->name,
                'grade_level'      => $lastGrade,
                'suggested_action' => $suggested,
            ];
        }

        return $result;
    }
}
