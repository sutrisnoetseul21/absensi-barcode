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
    public function __construct(
        private readonly GraduateStudentAction $graduateAction,
        private readonly MutateStudentAction $mutateAction,
        private readonly ReactivateStudentAction $reactivateAction
    ) {
    }

    /**
     * Setujui 1 antrean perubahan biodata atau reaktivasi siswa lulus/mutasi.
     */
    public function approvePendingChange(DapodikPendingChange $change, ?string $userId = null): void
    {
        if ($change->status !== DapodikPendingChange::STATUS_PENDING) {
            throw new RuntimeException('Perubahan ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($change, $userId): void {
            if ($change->change_type === DapodikPendingChange::TYPE_REACTIVATE_STUDENT) {
                $siswa = Siswa::withTrashed()->findOrFail($change->entity_id);
                if ($siswa->status === 'lulus') {
                    $this->reactivateAction->cancelGraduation($siswa);
                } else {
                    $this->reactivateAction->execute($siswa);
                }
            } elseif ($change->entity_type === 'student') {
                $siswa = Siswa::withTrashed()->findOrFail($change->entity_id);
                $updates = [];
                foreach ((array) $change->changes as $field => $pair) {
                    if (is_array($pair) && array_key_exists('new', $pair)) {
                        $updates[$field] = $pair['new'];
                    }
                }
                if (! empty($updates)) {
                    $siswa->update($updates);
                }
            } elseif ($change->entity_type === 'teacher') {
                $guru = Guru::withTrashed()->findOrFail($change->entity_id);
                $updates = [];
                foreach ((array) $change->changes as $field => $pair) {
                    if (is_array($pair) && array_key_exists('new', $pair)) {
                        $updates[$field] = $pair['new'];
                    }
                }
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

            $change->update([
                'status'      => DapodikPendingChange::STATUS_APPROVED,
                'resolved_by' => $userId,
                'resolved_at' => now(),
            ]);
        });
    }

    public function rejectPendingChange(DapodikPendingChange $change, ?string $userId = null): void
    {
        $change->update([
            'status'      => DapodikPendingChange::STATUS_REJECTED,
            'resolved_by' => $userId,
            'resolved_at' => now(),
        ]);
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
    public function approveSelectedPendingChanges(array $ids, ?string $userId = null): int
    {
        set_time_limit(300);

        $items = DapodikPendingChange::pending()->whereIn('id', $ids)->get();
        $count = 0;
        foreach ($items as $item) {
            $this->approvePendingChange($item, $userId);
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function rejectSelectedPendingChanges(array $ids, ?string $userId = null): int
    {
        return DapodikPendingChange::pending()
            ->whereIn('id', $ids)
            ->update([
                'status'      => DapodikPendingChange::STATUS_REJECTED,
                'resolved_by' => $userId,
                'resolved_at' => now(),
            ]);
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

    public function graduateAllFinalGradeMissing(?string $userId = null): int
    {
        set_time_limit(300);

        $items = DapodikMissingStudent::pending()
            ->where('suggested_action', DapodikMissingStudent::SUGGEST_GRADUATE)
            ->get();

        $count = 0;
        foreach ($items as $item) {
            $this->graduateMissingStudent($item, $userId);
            $count++;
        }

        return $count;
    }

    public function mutateAllNonFinalGradeMissing(?string $userId = null): int
    {
        set_time_limit(300);

        $items = DapodikMissingStudent::pending()
            ->where('suggested_action', DapodikMissingStudent::SUGGEST_MUTATE)
            ->get();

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
