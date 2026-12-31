<?php

namespace App\Services\DapodikBridge;

use App\Actions\Student\GraduateStudentAction;
use App\Actions\Student\MutateStudentAction;
use App\Actions\Student\ReactivateStudentAction;
use App\Models\DapodikMissingStudent;
use App\Models\DapodikPendingChange;
use App\Models\Guru;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Services\PrincipalAccountSyncService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DapodikReviewActionService
{
    /**
     * Definisi kategori filter & persetujuan massal per kategori pada Tab Review Perubahan.
     *
     * @var array<string, array{label: string, fields: ?array<int, string>, entity_type: ?string, change_type: ?string}>
     */
    public const CATEGORIES = [
        'all'        => ['label' => 'Semua', 'fields' => null, 'entity_type' => null, 'change_type' => null],
        'nis'        => ['label' => 'NIS / NIPD', 'fields' => ['nis'], 'entity_type' => 'student', 'change_type' => DapodikPendingChange::TYPE_FIELD_UPDATE],
        'biodata'    => ['label' => 'Biodata Siswa', 'fields' => ['name', 'gender', 'birth_place', 'birth_date', 'religion', 'child_order', 'previous_school', 'admission_date'], 'entity_type' => 'student', 'change_type' => DapodikPendingChange::TYPE_FIELD_UPDATE],
        'alamat'     => ['label' => 'Alamat', 'fields' => ['address'], 'entity_type' => 'student', 'change_type' => DapodikPendingChange::TYPE_FIELD_UPDATE],
        'no_hp'      => ['label' => 'No. HP', 'fields' => ['no_hp'], 'entity_type' => 'student', 'change_type' => DapodikPendingChange::TYPE_FIELD_UPDATE],
        'orang_tua'  => ['label' => 'Orang Tua / Wali', 'fields' => ['nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'nama_wali', 'pekerjaan_wali'], 'entity_type' => 'student', 'change_type' => DapodikPendingChange::TYPE_FIELD_UPDATE],
        'gtk'        => ['label' => 'Data GTK / PTK', 'fields' => ['name', 'nip', 'jenis_kelamin', 'jenis_ptk', 'jabatan_ptk', 'status_kepegawaian', 'no_hp'], 'entity_type' => 'teacher', 'change_type' => DapodikPendingChange::TYPE_FIELD_UPDATE],
        'reaktivasi' => ['label' => 'Reaktivasi Siswa', 'fields' => null, 'entity_type' => 'student', 'change_type' => DapodikPendingChange::TYPE_REACTIVATE_STUDENT],
    ];

    public function __construct(
        private readonly GraduateStudentAction $graduateAction,
        private readonly MutateStudentAction $mutateAction,
        private readonly ReactivateStudentAction $reactivateAction
    ) {
    }

    /**
     * Cek apakah 1 baris DapodikPendingChange cocok dengan kategori filter tertentu.
     */
    public function matchesCategory(DapodikPendingChange $change, string $category): bool
    {
        if ($category === 'all' || ! isset(self::CATEGORIES[$category])) {
            return true;
        }

        $def = self::CATEGORIES[$category];

        if ($def['entity_type'] !== null && $change->entity_type !== $def['entity_type']) {
            return false;
        }

        if ($def['change_type'] !== null && $change->change_type !== $def['change_type']) {
            return false;
        }

        if ($def['fields'] === null) {
            return true;
        }

        $changeKeys = array_keys((array) $change->changes);

        return ! empty(array_intersect($changeKeys, $def['fields']));
    }

    /**
     * Ambil hanya pasangan field perubahan yang termasuk kategori aktif.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function filterChangesForCategory(DapodikPendingChange $change, string $category): array
    {
        $all = (array) $change->changes;
        if ($category === 'all' || ! isset(self::CATEGORIES[$category])) {
            return $all;
        }

        $fields = self::CATEGORIES[$category]['fields'];
        if ($fields === null) {
            return $all;
        }

        return array_intersect_key($all, array_flip($fields));
    }

    /**
     * Hitung jumlah antrean pending per kategori.
     *
     * @return array<string, int>
     */
    public function getCategoryCounts(): array
    {
        $counts = array_fill_keys(array_keys(self::CATEGORIES), 0);
        $pending = DapodikPendingChange::pending()->get(['id', 'entity_type', 'change_type', 'changes']);

        $counts['all'] = $pending->count();

        foreach ($pending as $item) {
            foreach (array_keys(self::CATEGORIES) as $cat) {
                if ($cat === 'all') {
                    continue;
                }
                if ($this->matchesCategory($item, $cat)) {
                    $counts[$cat]++;
                }
            }
        }

        return $counts;
    }

    /**
     * Setujui seluruh antrean pending pada kategori tertentu (partial field approval).
     */
    public function approveCategory(string $category, ?string $userId = null): int
    {
        set_time_limit(300);

        if ($category === 'all' || ! isset(self::CATEGORIES[$category])) {
            return $this->approveAllPendingFieldUpdates($userId);
        }

        $items = DapodikPendingChange::pending()->get();
        $count = 0;

        foreach ($items as $item) {
            if (! $this->matchesCategory($item, $category)) {
                continue;
            }
            $this->approvePendingChange($item, $userId, $category);
            $count++;
        }

        return $count;
    }

    /**
     * Tolak seluruh antrean pending pada kategori tertentu (partial field rejection).
     */
    public function rejectCategory(string $category, ?string $userId = null): int
    {
        set_time_limit(300);

        if ($category === 'all' || ! isset(self::CATEGORIES[$category])) {
            return $this->rejectAllPendingFieldUpdates($userId);
        }

        $items = DapodikPendingChange::pending()->get();
        $count = 0;

        foreach ($items as $item) {
            if (! $this->matchesCategory($item, $category)) {
                continue;
            }
            $this->rejectPendingChange($item, $userId, $category);
            $count++;
        }

        return $count;
    }

    /**
     * Setujui 1 antrean perubahan biodata atau reaktivasi siswa lulus/mutasi.
     * Jika $category bukan 'all', hanya field dalam kategori tersebut yang diterapkan
     * dan sisanya tetap berada di antrean pending.
     */
    public function approvePendingChange(
        DapodikPendingChange $change,
        ?string $userId = null,
        string $category = 'all'
    ): void {
        if ($change->status !== DapodikPendingChange::STATUS_PENDING) {
            throw new RuntimeException('Perubahan ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($change, $userId, $category): void {
            if ($change->change_type === DapodikPendingChange::TYPE_REACTIVATE_STUDENT) {
                $siswa = Siswa::withTrashed()->findOrFail($change->entity_id);
                if ($siswa->status === 'lulus') {
                    $this->reactivateAction->cancelGraduation($siswa);
                } else {
                    $this->reactivateAction->execute($siswa);
                }

                $change->update([
                    'status'      => DapodikPendingChange::STATUS_APPROVED,
                    'resolved_by' => $userId,
                    'resolved_at' => now(),
                ]);

                return;
            }

            $allChanges = (array) $change->changes;
            $targetChanges = $this->filterChangesForCategory($change, $category);

            if (empty($targetChanges)) {
                return;
            }

            $updates = [];
            foreach ($targetChanges as $field => $pair) {
                if (is_array($pair) && array_key_exists('new', $pair)) {
                    $updates[$field] = $pair['new'];
                }
            }

            if ($change->entity_type === 'student') {
                $siswa = Siswa::withTrashed()->findOrFail($change->entity_id);
                if (! empty($updates)) {
                    $siswa->update($updates);
                }
            } elseif ($change->entity_type === 'teacher') {
                $guru = Guru::withTrashed()->findOrFail($change->entity_id);
                if (! empty($updates)) {
                    $guru->update($updates);
                }
                if (($updates['jenis_ptk'] ?? null) === 'kepala_sekolah') {
                    $settings = PengaturanSekolah::first();
                    if ($settings) {
                        $settings->principal_name = $guru->name;
                        if (! empty($guru->nip)) {
                            $settings->principal_nip = $guru->nip;
                        }
                        $settings->saveQuietly();
                    }
                    app(PrincipalAccountSyncService::class)->syncFromSchoolSettings($guru->name, $guru->nip);
                }
            }

            $remaining = array_diff_key($allChanges, $targetChanges);

            if (empty($remaining)) {
                $change->update([
                    'status'      => DapodikPendingChange::STATUS_APPROVED,
                    'resolved_by' => $userId,
                    'resolved_at' => now(),
                ]);
            } else {
                $change->update([
                    'changes' => $remaining,
                ]);
            }
        });
    }

    public function rejectPendingChange(
        DapodikPendingChange $change,
        ?string $userId = null,
        string $category = 'all'
    ): void {
        if ($category === 'all' || $change->change_type === DapodikPendingChange::TYPE_REACTIVATE_STUDENT) {
            $change->update([
                'status'      => DapodikPendingChange::STATUS_REJECTED,
                'resolved_by' => $userId,
                'resolved_at' => now(),
            ]);

            return;
        }

        $allChanges = (array) $change->changes;
        $targetChanges = $this->filterChangesForCategory($change, $category);
        $remaining = array_diff_key($allChanges, $targetChanges);

        if (empty($remaining)) {
            $change->update([
                'status'      => DapodikPendingChange::STATUS_REJECTED,
                'resolved_by' => $userId,
                'resolved_at' => now(),
            ]);
        } else {
            $change->update([
                'changes' => $remaining,
            ]);
        }
    }

    public function approveAllPendingFieldUpdates(?string $userId = null): int
    {
        set_time_limit(300);

        $items = DapodikPendingChange::pending()
            ->where('change_type', DapodikPendingChange::TYPE_FIELD_UPDATE)
            ->get();

        $count = 0;
        foreach ($items as $item) {
            $this->approvePendingChange($item, $userId);
            $count++;
        }

        return $count;
    }

    public function rejectAllPendingFieldUpdates(?string $userId = null): int
    {
        return DapodikPendingChange::pending()
            ->where('change_type', DapodikPendingChange::TYPE_FIELD_UPDATE)
            ->update([
                'status'      => DapodikPendingChange::STATUS_REJECTED,
                'resolved_by' => $userId,
                'resolved_at' => now(),
            ]);
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function approveSelectedPendingChanges(
        array $ids,
        ?string $userId = null,
        string $category = 'all'
    ): int {
        set_time_limit(300);

        $items = DapodikPendingChange::pending()->whereIn('id', $ids)->get();
        $count = 0;
        foreach ($items as $item) {
            if (! $this->matchesCategory($item, $category)) {
                continue;
            }
            $this->approvePendingChange($item, $userId, $category);
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function rejectSelectedPendingChanges(
        array $ids,
        ?string $userId = null,
        string $category = 'all'
    ): int {
        $items = DapodikPendingChange::pending()->whereIn('id', $ids)->get();
        $count = 0;
        foreach ($items as $item) {
            if (! $this->matchesCategory($item, $category)) {
                continue;
            }
            $this->rejectPendingChange($item, $userId, $category);
            $count++;
        }

        return $count;
    }

    public function graduateMissingStudent(DapodikMissingStudent $missing, ?string $userId = null): void
    {
        if ($missing->status !== DapodikMissingStudent::STATUS_PENDING) {
            throw new RuntimeException('Data siswa ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($missing, $userId): void {
            $siswa = Siswa::findOrFail($missing->student_id);
            $this->graduateAction->execute($siswa, $missing->academic_year_id);

            $missing->update([
                'status'      => DapodikMissingStudent::STATUS_GRADUATED,
                'resolved_by' => $userId,
                'resolved_at' => now(),
            ]);
        });
    }

    public function mutateMissingStudent(DapodikMissingStudent $missing, ?string $userId = null): void
    {
        if ($missing->status !== DapodikMissingStudent::STATUS_PENDING) {
            throw new RuntimeException('Data siswa ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($missing, $userId): void {
            $siswa = Siswa::findOrFail($missing->student_id);
            $this->mutateAction->execute($siswa);

            $missing->update([
                'status'      => DapodikMissingStudent::STATUS_MUTATED,
                'resolved_by' => $userId,
                'resolved_at' => now(),
            ]);
        });
    }

    public function ignoreMissingStudent(DapodikMissingStudent $missing, ?string $userId = null): void
    {
        $missing->update([
            'status'      => DapodikMissingStudent::STATUS_IGNORED,
            'resolved_by' => $userId,
            'resolved_at' => now(),
        ]);
    }

    public function graduateAllMissing(?string $suggestedFilter = null, ?string $userId = null): int
    {
        set_time_limit(300);

        $query = DapodikMissingStudent::pending();
        if ($suggestedFilter && $suggestedFilter !== 'all') {
            $query->where('suggested_action', $suggestedFilter);
        }

        $count = 0;
        foreach ($query->get() as $item) {
            $this->graduateMissingStudent($item, $userId);
            $count++;
        }

        return $count;
    }

    public function mutateAllMissing(?string $suggestedFilter = null, ?string $userId = null): int
    {
        set_time_limit(300);

        $query = DapodikMissingStudent::pending();
        if ($suggestedFilter && $suggestedFilter !== 'all') {
            $query->where('suggested_action', $suggestedFilter);
        }

        $count = 0;
        foreach ($query->get() as $item) {
            $this->mutateMissingStudent($item, $userId);
            $count++;
        }

        return $count;
    }

    public function ignoreAllMissing(?string $suggestedFilter = null, ?string $userId = null): int
    {
        $query = DapodikMissingStudent::pending();
        if ($suggestedFilter && $suggestedFilter !== 'all') {
            $query->where('suggested_action', $suggestedFilter);
        }

        return $query->update([
            'status'      => DapodikMissingStudent::STATUS_IGNORED,
            'resolved_by' => $userId,
            'resolved_at' => now(),
        ]);
    }

    public function graduateAllFinalGradeMissing(?string $userId = null): int
    {
        return $this->graduateAllMissing(DapodikMissingStudent::SUGGEST_GRADUATE, $userId);
    }

    public function mutateAllNonFinalGradeMissing(?string $userId = null): int
    {
        return $this->mutateAllMissing(DapodikMissingStudent::SUGGEST_MUTATE, $userId);
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function graduateSelectedMissing(array $ids, ?string $userId = null): int
    {
        set_time_limit(300);

        $items = DapodikMissingStudent::pending()->whereIn('id', $ids)->get();
        $count = 0;
        foreach ($items as $item) {
            $this->graduateMissingStudent($item, $userId);
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function mutateSelectedMissing(array $ids, ?string $userId = null): int
    {
        set_time_limit(300);

        $items = DapodikMissingStudent::pending()->whereIn('id', $ids)->get();
        $count = 0;
        foreach ($items as $item) {
            $this->mutateMissingStudent($item, $userId);
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function ignoreSelectedMissing(array $ids, ?string $userId = null): int
    {
        return DapodikMissingStudent::pending()
            ->whereIn('id', $ids)
            ->update([
                'status'      => DapodikMissingStudent::STATUS_IGNORED,
                'resolved_by' => $userId,
                'resolved_at' => now(),
            ]);
    }
}
