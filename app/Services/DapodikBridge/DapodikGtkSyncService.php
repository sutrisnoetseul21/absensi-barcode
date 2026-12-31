<?php

namespace App\Services\DapodikBridge;

use App\Helpers\UsernameHelper;
use App\Models\DapodikPendingChange;
use App\Models\Guru;
use App\Models\KelompokGuruWali;
use App\Models\PengaturanSekolah;
use App\Models\User;
use App\Services\PrincipalAccountSyncService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DapodikGtkSyncService
{
    /**
     * Sinkronisasi batch GTK (hasil join getGtk + getPengguna tanpa password) ke teachers, users, & presensi profiles.
     * Mendukung Tahap 5: jenis_ptk (guru/kepala_sekolah/tenaga_kependidikan), sinkron Kepala Sekolah otomatis,
     * dry_run preview, dan review_mode (antrean persetujuan perubahan di Filament).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function sync(
        array $items,
        ?int $chunkIndex = null,
        ?int $totalChunks = null,
        array $options = []
    ): array {
        $dryRun = (bool) ($options['dry_run'] ?? false);
        $reviewMode = (bool) ($options['review_mode'] ?? false);
        $overwritePhone = (bool) ($options['overwrite_phone'] ?? true);
        $rawDefaultPassword = trim((string) ($options['default_teacher_password'] ?? ''));
        $defaultPassword = $rawDefaultPassword !== '' ? $rawDefaultPassword : 'password';

        if (! $dryRun) {
            Config::set('hashing.bcrypt.rounds', 4);
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
            Role::firstOrCreate(['name' => 'wali_kelas', 'guard_name' => 'web']);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $queuedForReview = 0;
        $previewChanges = [];
        $errors = [];

        $defaultDomain = config('school.email_domain', 'sekolah.sch.id');

        foreach ($items as $idx => $raw) {
            // Aturan keamanan wajib: pastikan password dari getPengguna selalu dibuang
            unset($raw['password']);

            $ptkId = DapodikNormalizer::cleanString($raw['ptk_id'] ?? null);
            $nama = DapodikNormalizer::cleanString($raw['nama'] ?? null);

            if ($ptkId === null || $nama === null) {
                $skipped++;
                $errors[] = "Baris #{$idx}: ptk_id atau nama kosong.";
                continue;
            }

            $nip = DapodikNormalizer::cleanDigits($raw['nip'] ?? null);
            $jk = DapodikNormalizer::normalizeGender($raw['jenis_kelamin'] ?? null);
            $noHp = DapodikNormalizer::normalizePhone($raw['no_hp'] ?? $raw['no_telepon'] ?? null);
            $jenisPtk = DapodikNormalizer::normalizeJenisPtk(
                $raw['jenis_ptk_id'] ?? null,
                $raw['jenis_ptk_id_str'] ?? null
            );
            $jabatanPtk = DapodikNormalizer::cleanString($raw['jabatan_ptk_id_str'] ?? $raw['jabatan_ptk'] ?? null);
            $statusKepeg = DapodikNormalizer::cleanString($raw['status_kepegawaian_id_str'] ?? $raw['status_kepegawaian'] ?? null);

            $rawEmail = DapodikNormalizer::cleanString($raw['email'] ?? $raw['username'] ?? null);
            $validEmail = ($rawEmail !== null && filter_var($rawEmail, FILTER_VALIDATE_EMAIL))
                ? strtolower($rawEmail)
                : null;

            try {
                // Waterfall matching: 1. dapodik_id -> 2. nip -> 3. LOWER(name) tanpa dapodik_id
                $guru = Guru::withTrashed()->where('dapodik_id', $ptkId)->first();

                if (! $guru && $nip !== null) {
                    $guru = Guru::withTrashed()->where('nip', $nip)->first();
                }

                if (! $guru) {
                    $guru = Guru::withTrashed()
                        ->whereNull('dapodik_id')
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($nama)])
                        ->first();
                }

                if ($guru && $guru->trashed()) {
                    $skipped++;
                    continue;
                }

                if ($guru) {
                    $diff = $this->computeTeacherDiff(
                        $guru,
                        $nama,
                        $nip,
                        $jk,
                        $noHp,
                        $jenisPtk,
                        $jabatanPtk,
                        $statusKepeg,
                        $overwritePhone
                    );

                    $needsDapodikBind = $guru->dapodik_id !== $ptkId;

                    if ($dryRun) {
                        if (! empty($diff)) {
                            $updated++;
                            $previewChanges[] = [
                                'action'     => 'update',
                                'teacher_id' => $guru->id,
                                'name'       => $guru->name,
                                'jenis_ptk'  => $jenisPtk,
                                'changes'    => $diff,
                            ];
                        } else {
                            $skipped++;
                        }
                        continue;
                    }

                    if ($reviewMode && ! empty($diff)) {
                        if ($needsDapodikBind) {
                            $guru->update(['dapodik_id' => $ptkId]);
                        }
                        DapodikPendingChange::updateOrCreate(
                            [
                                'entity_type' => 'teacher',
                                'entity_id'   => $guru->id,
                                'change_type' => DapodikPendingChange::TYPE_FIELD_UPDATE,
                                'status'      => DapodikPendingChange::STATUS_PENDING,
                            ],
                            [
                                'entity_label' => "{$guru->name}" . ($guru->nip ? " ({$guru->nip})" : ''),
                                'dapodik_id'   => $ptkId,
                                'changes'      => $diff,
                                'raw_payload'  => $raw,
                            ]
                        );
                        $queuedForReview++;
                        continue;
                    }

                    $result = DB::transaction(function () use (
                        $guru,
                        $ptkId,
                        $nama,
                        $nip,
                        $noHp,
                        $jenisPtk,
                        $validEmail,
                        $defaultDomain,
                        $defaultPassword,
                        $diff,
                        $needsDapodikBind
                    ): string {
                        $updates = [];
                        if ($needsDapodikBind) {
                            $updates['dapodik_id'] = $ptkId;
                        }
                        foreach ($diff as $field => $pair) {
                            $updates[$field] = $pair['new'];
                        }

                        if (! empty($updates)) {
                            $guru->update($updates);
                        }

                        $this->ensureUserAndProfile($guru, $nama, $nip, $noHp, $validEmail, $defaultDomain, $defaultPassword);

                        if ($jenisPtk === 'kepala_sekolah') {
                            $this->syncKepalaSekolah($guru);
                        }

                        return empty($updates) ? 'skipped' : 'updated';
                    });

                    $result === 'updated' ? $updated++ : $skipped++;
                    continue;
                }

                // Guru baru
                if ($dryRun) {
                    $created++;
                    $previewChanges[] = [
                        'action'    => 'create',
                        'name'      => $nama,
                        'nip'       => $nip,
                        'jenis_ptk' => $jenisPtk,
                    ];
                    continue;
                }

                DB::transaction(function () use (
                    $ptkId,
                    $nama,
                    $nip,
                    $jk,
                    $noHp,
                    $jenisPtk,
                    $jabatanPtk,
                    $statusKepeg,
                    $validEmail,
                    $defaultDomain,
                    $defaultPassword
                ): void {
                    $user = $this->createOrAttachUserForNewGuru($nama, $nip, $noHp, $validEmail, $defaultDomain, $defaultPassword);

                    $safeNip = $nip;
                    if ($safeNip !== null && Guru::withTrashed()->where('nip', $safeNip)->exists()) {
                        $safeNip = null;
                    }

                    $guru = Guru::create([
                        'dapodik_id'         => $ptkId,
                        'user_id'            => $user->id,
                        'name'               => $nama,
                        'nip'                => $safeNip,
                        'jenis_kelamin'      => $jk,
                        'jenis_ptk'          => $jenisPtk,
                        'jabatan_ptk'        => $jabatanPtk,
                        'status_kepegawaian' => $statusKepeg,
                        'no_hp'              => $noHp,
                    ]);

                    if (empty($user->teacher_id)) {
                        $user->update(['teacher_id' => $guru->id]);
                    }

                    $this->ensurePresensiProfile($guru);

                    if ($jenisPtk === 'kepala_sekolah') {
                        $this->syncKepalaSekolah($guru);
                    }
                });

                $created++;
            } catch (\Throwable $e) {
                $errors[] = "GTK {$nama} ({$ptkId}): {$e->getMessage()}";
            }
        }

        // Sinkronkan KelompokGuruWali (hanya Guru & KS, bukan Tendik) pada chunk terakhir
        if (! $dryRun && ($chunkIndex === null || $totalChunks === null || $chunkIndex >= $totalChunks)) {
            KelompokGuruWali::syncAllTeachers();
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
            'conflicts'         => 0,
            'errors'            => count($errors),
            'preview_changes'   => $dryRun ? array_slice($previewChanges, 0, 100) : [],
            'error_details'     => array_slice($errors, 0, 20),
        ];
    }

    /**
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function computeTeacherDiff(
        Guru $guru,
        string $nama,
        ?string $nip,
        ?string $jk,
        ?string $noHp,
        string $jenisPtk,
        ?string $jabatanPtk,
        ?string $statusKepeg,
        bool $overwritePhone
    ): array {
        $diff = [];

        if ($guru->name !== $nama) {
            $diff['name'] = ['old' => $guru->name, 'new' => $nama];
        }

        if ($nip !== null && $guru->nip !== $nip) {
            $nipConflict = Guru::withTrashed()
                ->where('nip', $nip)
                ->where('id', '!=', $guru->id)
                ->exists();
            if (! $nipConflict) {
                $diff['nip'] = ['old' => $guru->nip, 'new' => $nip];
            }
        }

        if ($jk !== null && $guru->jenis_kelamin !== $jk) {
            $diff['jenis_kelamin'] = ['old' => $guru->jenis_kelamin, 'new' => $jk];
        }

        if ($guru->jenis_ptk !== $jenisPtk) {
            $diff['jenis_ptk'] = ['old' => $guru->jenis_ptk, 'new' => $jenisPtk];
        }

        if ($jabatanPtk !== null && $guru->jabatan_ptk !== $jabatanPtk) {
            $diff['jabatan_ptk'] = ['old' => $guru->jabatan_ptk, 'new' => $jabatanPtk];
        }

        if ($statusKepeg !== null && $guru->status_kepegawaian !== $statusKepeg) {
            $diff['status_kepegawaian'] = ['old' => $guru->status_kepegawaian, 'new' => $statusKepeg];
        }

        if ($noHp !== null && (string) $guru->no_hp !== $noHp) {
            if (empty($guru->no_hp) || $overwritePhone) {
                $diff['no_hp'] = ['old' => $guru->no_hp, 'new' => $noHp];
            }
        }

        return $diff;
    }

    /**
     * Sinkronkan Kepala Sekolah dari Dapodik (jenis_ptk_id == "91") ke school_settings & teacher_jabatan.
     */
    private function syncKepalaSekolah(Guru $guru): void
    {
        $settings = PengaturanSekolah::first();
        if ($settings) {
            $settings->principal_name = $guru->name;
            if (! empty($guru->nip)) {
                $settings->principal_nip = $guru->nip;
            }
            $settings->saveQuietly();
        }

        app(PrincipalAccountSyncService::class)->syncFromSchoolSettings(
            $guru->name,
            $guru->nip
        );
    }

    private function ensureUserAndProfile(
        Guru $guru,
        string $nama,
        ?string $nip,
        ?string $noHp,
        ?string $validEmail,
        string $defaultDomain,
        string $defaultPassword = 'password'
    ): void {
        $user = User::where('teacher_id', $guru->id)
            ->when($guru->user_id, fn ($q) => $q->orWhere('id', $guru->user_id))
            ->first();

        if (! $user && $validEmail !== null) {
            $candidate = User::where('email', $validEmail)->first();
            if ($candidate && (empty($candidate->teacher_id) || $candidate->teacher_id === $guru->id)) {
                $user = $candidate;
            }
        }

        if ($user) {
            // Jangan pernah timpa users.password!
            $userUpdates = [];
            if ($user->name !== $nama) {
                $userUpdates['name'] = $nama;
            }
            if (empty($user->teacher_id)) {
                $userUpdates['teacher_id'] = $guru->id;
            }
            if ($noHp !== null && empty($user->no_hp)) {
                $userUpdates['no_hp'] = $noHp;
            }
            if (! empty($userUpdates)) {
                $user->update($userUpdates);
            }
            if (! $user->hasRole('wali_kelas')) {
                $user->assignRole('wali_kelas');
            }
        } else {
            $email = $this->resolveAvailableEmail($nama, $nip, $guru->id, $validEmail, $defaultDomain);
            $user = User::create([
                'name'                 => $nama,
                'email'                => $email,
                'password'             => $defaultPassword,
                'must_change_password' => false,
                'teacher_id'           => $guru->id,
                'no_hp'                => $noHp,
            ]);
            $user->assignRole('wali_kelas');
        }

        if (empty($guru->user_id)) {
            $guru->update(['user_id' => $user->id]);
        }

        $this->ensurePresensiProfile($guru);
    }

    private function createOrAttachUserForNewGuru(
        string $nama,
        ?string $nip,
        ?string $noHp,
        ?string $validEmail,
        string $defaultDomain,
        string $defaultPassword = 'password'
    ): User {
        if ($validEmail !== null) {
            $existingUser = User::where('email', $validEmail)->whereNull('teacher_id')->first();
            if ($existingUser) {
                if (! $existingUser->hasRole('wali_kelas')) {
                    $existingUser->assignRole('wali_kelas');
                }
                return $existingUser;
            }
        }

        $email = $this->resolveAvailableEmail($nama, $nip, null, $validEmail, $defaultDomain);

        $user = User::create([
            'name'                 => $nama,
            'email'                => $email,
            'password'             => $defaultPassword,
            'must_change_password' => false,
            'no_hp'                => $noHp,
        ]);
        $user->assignRole('wali_kelas');

        return $user;
    }

    private function resolveAvailableEmail(
        string $nama,
        ?string $nip,
        ?string $excludeTeacherId,
        ?string $preferredEmail,
        string $defaultDomain
    ): string {
        if ($preferredEmail !== null && ! User::where('email', $preferredEmail)->exists()) {
            return $preferredEmail;
        }

        $username = UsernameHelper::generateForGuru($nama, $nip, $excludeTeacherId);
        $email = "{$username}@{$defaultDomain}";

        $counter = 2;
        while (User::where('email', $email)->exists()) {
            $email = "{$username}{$counter}@{$defaultDomain}";
            $counter++;
        }

        return $email;
    }

    private function ensurePresensiProfile(Guru $guru): void
    {
        $profile = $guru->presensiProfile()->firstOrCreate(
            ['teacher_id' => $guru->id],
            [
                'id'             => (string) Str::uuid(),
                'barcode_active' => true,
            ]
        );

        if (empty($profile->barcode_code)) {
            $code = $guru->nip;
            if (empty($code) || $code === '-') {
                $code = '2' . random_int(100000000, 999999999);
            }
            $profile->update([
                'barcode_code'   => $code,
                'barcode_active' => true,
            ]);
        }
    }
}
