<?php

namespace App\Http\Controllers\Api\Mobile\DataSiswa;

use App\Models\StudentProfileChangeRequest;
use App\Notifications\ProfileChangeRequestResultNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DataSiswaProfileChangeController extends DataSiswaBaseController
{
    /**
     * GET /api/v1/guru/data-siswa/change-requests
     * Daftar pengajuan perubahan Alamat & No. HP siswa untuk ditinjau Wali Kelas / Admin.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $activeYear = $this->getActiveAcademicYear();
        $accessInfo = $this->getAccessibleClasses($user, $activeYear?->id);
        $accessibleClassIds = $accessInfo['classes']->pluck('id')->toArray();

        if (!$activeYear || empty($accessibleClassIds)) {
            return response()->json([
                'success' => true,
                'data'    => [
                    'pending_count' => 0,
                    'items'         => [],
                ],
            ]);
        }

        $status = strtolower((string) $request->query('status', 'pending'));
        $classId = $request->query('class_id');

        $baseQuery = StudentProfileChangeRequest::query()
            ->with(['student.enrollmentAktif.kelas', 'reviewer'])
            ->whereHas('student.enrollments', function ($q) use ($accessibleClassIds, $activeYear, $classId) {
                $q->whereIn('class_id', $accessibleClassIds)
                    ->where('academic_year_id', $activeYear->id)
                    ->where('status', 'aktif');
                if ($classId && in_array($classId, $accessibleClassIds, true)) {
                    $q->where('class_id', $classId);
                }
            });

        $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $baseQuery->where('status', $status);
        }

        $rows = $baseQuery
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $items = $rows->map(fn (StudentProfileChangeRequest $row) => $this->formatItem($row))->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'pending_count' => $pendingCount,
                'items'         => $items,
            ],
        ]);
    }

    /**
     * POST /api/v1/guru/data-siswa/change-requests/{id}/approve
     * Setujui pengajuan perubahan Alamat / No. HP siswa dan terapkan ke tabel students.
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $validated = $request->validate([
            'review_note' => 'nullable|string|max:500',
        ]);

        $changeRequest = StudentProfileChangeRequest::with(['student.user', 'student.enrollmentAktif.kelas'])
            ->find($id);

        if (!$changeRequest) {
            return response()->json(['success' => false, 'message' => 'Pengajuan perubahan profil tidak ditemukan.'], 404);
        }

        if (!$this->canReviewRequest($user, $changeRequest)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menyetujui pengajuan siswa ini.'], 403);
        }

        if ($changeRequest->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Pengajuan ini sudah diproses sebelumnya.'], 422);
        }

        $student = $changeRequest->student;
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Data siswa terkait tidak ditemukan.'], 404);
        }

        DB::transaction(function () use ($changeRequest, $student, $user, $validated) {
            $updates = [];
            if ($changeRequest->new_address !== null) {
                $updates['address'] = $changeRequest->new_address;
            }
            if ($changeRequest->new_no_hp !== null) {
                $updates['no_hp'] = $changeRequest->new_no_hp;
            }
            if (!empty($updates)) {
                $student->update($updates);
            }

            $changeRequest->update([
                'status'           => 'approved',
                'reviewed_by'      => $user->id,
                'reviewed_at'      => now(),
                'rejection_reason' => isset($validated['review_note']) && trim((string) $validated['review_note']) !== ''
                    ? trim((string) $validated['review_note'])
                    : null,
            ]);
        });

        $changeRequest->refresh()->loadMissing(['student.user', 'student.enrollmentAktif.kelas', 'reviewer']);

        try {
            if ($changeRequest->student?->user) {
                $changeRequest->student->user->notify(
                    new ProfileChangeRequestResultNotification($changeRequest)
                );
            }
        } catch (\Throwable $e) {
            // Abaikan error pengiriman notifikasi agar respons utama tetap sukses
        }

        return response()->json([
            'success' => true,
            'message' => 'Perubahan data profil siswa berhasil disetujui dan diperbarui.',
            'data'    => $this->formatItem($changeRequest),
        ]);
    }

    /**
     * POST /api/v1/guru/data-siswa/change-requests/{id}/reject
     * Tolak pengajuan perubahan Alamat / No. HP siswa dengan catatan penolakan.
     */
    public function reject(Request $request, string $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesi login tidak valid.'], 401);
        }

        $validated = $request->validate([
            'review_note' => 'required|string|min:3|max:500',
        ], [
            'review_note.required' => 'Alasan penolakan wajib diisi agar siswa mengetahui penyebabnya.',
            'review_note.min'      => 'Alasan penolakan minimal 3 karakter.',
        ]);

        $changeRequest = StudentProfileChangeRequest::with(['student.user', 'student.enrollmentAktif.kelas'])
            ->find($id);

        if (!$changeRequest) {
            return response()->json(['success' => false, 'message' => 'Pengajuan perubahan profil tidak ditemukan.'], 404);
        }

        if (!$this->canReviewRequest($user, $changeRequest)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk memproses pengajuan siswa ini.'], 403);
        }

        if ($changeRequest->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Pengajuan ini sudah diproses sebelumnya.'], 422);
        }

        $changeRequest->update([
            'status'           => 'rejected',
            'reviewed_by'      => $user->id,
            'reviewed_at'      => now(),
            'rejection_reason' => trim((string) $validated['review_note']),
        ]);

        $changeRequest->refresh()->loadMissing(['student.user', 'student.enrollmentAktif.kelas', 'reviewer']);

        try {
            if ($changeRequest->student?->user) {
                $changeRequest->student->user->notify(
                    new ProfileChangeRequestResultNotification($changeRequest)
                );
            }
        } catch (\Throwable $e) {
            // Abaikan error pengiriman notifikasi
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan perubahan profil siswa telah ditolak.',
            'data'    => $this->formatItem($changeRequest),
        ]);
    }

    private function canReviewRequest($user, StudentProfileChangeRequest $changeRequest): bool
    {
        $activeYear = $this->getActiveAcademicYear();
        $accessInfo = $this->getAccessibleClasses($user, $activeYear?->id);
        if (!empty($accessInfo['is_bypass'])) {
            return true;
        }

        $accessibleClassIds = $accessInfo['classes']->pluck('id')->toArray();
        if (empty($accessibleClassIds) || !$activeYear || !$changeRequest->student) {
            return false;
        }

        return $changeRequest->student->enrollments()
            ->whereIn('class_id', $accessibleClassIds)
            ->where('academic_year_id', $activeYear->id)
            ->where('status', 'aktif')
            ->exists();
    }

    private function formatItem(StudentProfileChangeRequest $row): array
    {
        $student = $row->student;
        $kelasName = $student?->enrollmentAktif?->kelas?->name ?? '-';
        $changedFields = [];
        if ($row->new_address !== $row->old_address) {
            $changedFields[] = 'Alamat';
        }
        if ($row->new_no_hp !== $row->old_no_hp) {
            $changedFields[] = 'No. HP';
        }

        return [
            'id'             => (string) $row->id,
            'student_id'     => (string) $row->student_id,
            'student_name'   => $student?->name ?? 'Siswa',
            'nisn'           => $student?->nisn ?? '-',
            'class_name'     => $kelasName,
            'photo_url'      => $student?->photo_path ? asset('storage/' . $student->photo_path) : null,
            'old_address'    => $row->old_address,
            'new_address'    => $row->new_address,
            'old_no_hp'      => $row->old_no_hp,
            'new_no_hp'      => $row->new_no_hp,
            'changed_fields' => $changedFields,
            'status'         => (string) $row->status,
            'review_note'    => $row->rejection_reason,
            'reviewer_name'  => $row->reviewer?->display_name ?? $row->reviewer?->name,
            'created_at'     => $row->created_at?->toIso8601String(),
            'reviewed_at'    => $row->reviewed_at?->toIso8601String(),
        ];
    }
}
