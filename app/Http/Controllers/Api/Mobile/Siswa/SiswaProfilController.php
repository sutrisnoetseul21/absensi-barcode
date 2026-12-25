<?php

namespace App\Http\Controllers\Api\Mobile\Siswa;

use App\Models\KelasAjaran;
use App\Models\PengaturanSekolah;
use App\Models\StudentProfileChangeRequest;
use App\Models\User;
use App\Notifications\ProfileChangeRequestSubmittedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SiswaProfilController extends BaseSiswaApiController
{
    /**
     * Mengambil informasi lengkap biodata, kontak, foto, dan status akun siswa.
     */
    public function info(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan atau sesi telah berakhir.',
            ], 404);
        }

        $user = $this->resolveUser($request);
        if (!$user && $student->user_id) {
            $user = User::find($student->user_id);
        }

        $student->loadMissing(['presensiProfile', 'enrollmentAktif.kelas', 'enrollmentAktif.tahunAjaran']);
        $enrollment = $student->enrollmentAktif;

        $className = $enrollment?->kelas?->name ?? '-';
        $academicYear = $enrollment?->tahunAjaran?->name ?? '-';

        // Foto Siswa
        $photoUrl = null;
        if ($student->photo_path && Storage::disk('public')->exists($student->photo_path)) {
            $photoUrl = url(Storage::url($student->photo_path));
        }

        $gender = strtoupper($student->gender ?? 'L');
        $genderLabel = $gender === 'P' ? 'Perempuan' : 'Laki-laki';

        $birthPlace = $student->birth_place ?? '';
        $birthDateFormatted = $student->birth_date ? $student->birth_date->translatedFormat('d F Y') : '';
        $birthInfo = trim(($birthPlace ? $birthPlace . ', ' : '') . $birthDateFormatted);

        $allowPhotoUpload = (bool) config('school.allow_student_photo_upload', true);
        $schoolDomain = config('school.email_domain', 'smpn3kedungreja.sch.id');
        $email = $user?->email ?? ($student->nisn ? $student->nisn . '@' . $schoolDomain : '-');

        $barcodeCode = $student->presensiProfile?->barcode_code ?? $student->barcode_code ?? $student->nisn ?? 'NO-BARCODE';

        $pendingRequest = null;
        $lastReviewedRequest = null;
        try {
            $pending = StudentProfileChangeRequest::where('student_id', $student->id)
                ->where('status', 'pending')
                ->latest('updated_at')
                ->first();

            if ($pending) {
                $pendingRequest = $this->formatChangeRequest($pending);
            }

            $reviewed = StudentProfileChangeRequest::where('student_id', $student->id)
                ->whereIn('status', ['approved', 'rejected'])
                ->with('reviewer:id,name')
                ->latest('reviewed_at')
                ->first();

            if ($reviewed) {
                $lastReviewedRequest = $this->formatChangeRequest($reviewed);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat status ajuan perubahan profil siswa: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil siswa berhasil dimuat.',
            'data' => [
                'student_id' => (string) $student->id,
                'user_id' => $user ? (string) $user->id : null,
                'name' => $student->name,
                'nisn' => $student->nisn ?? '-',
                'nis' => $student->nis ?? '-',
                'email' => $email,
                'class_name' => $className,
                'academic_year' => $academicYear,
                'status' => $student->status ?? 'aktif',
                'gender' => $gender,
                'gender_label' => $genderLabel,
                'religion' => $student->religion ?? '-',
                'birth_place' => $birthPlace,
                'birth_date' => $student->birth_date ? $student->birth_date->format('Y-m-d') : null,
                'birth_info' => $birthInfo ?: '-',
                'address' => $student->address ?? '',
                'no_hp' => $student->no_hp ?? '',
                'photo_url' => $photoUrl,
                'allow_photo_upload' => $allowPhotoUpload,
                'nama_ayah' => $student->nama_ayah ?? '-',
                'pekerjaan_ayah' => $student->pekerjaan_ayah ?? '-',
                'nama_ibu' => $student->nama_ibu ?? '-',
                'pekerjaan_ibu' => $student->pekerjaan_ibu ?? '-',
                'nama_wali' => $student->nama_wali ?? '-',
                'pekerjaan_wali' => $student->pekerjaan_wali ?? '-',
                'no_hp_orang_tua' => $student->no_hp_orang_tua ?? '-',
                'barcode_code' => $barcodeCode,
                'pending_change_request' => $pendingRequest,
                'last_reviewed_request' => $lastReviewedRequest,
            ],
        ]);
    }

    /**
     * Mengajukan perubahan alamat domisili dan nomor HP siswa untuk ditinjau Wali Kelas.
     * No. HP Orang Tua tetap dikunci (tidak dapat diubah oleh siswa).
     */
    public function updateKontak(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'address' => 'required|string|max:500',
            'no_hp' => 'nullable|string|max:20',
        ], [
            'address.required' => 'Alamat tempat tinggal tidak boleh kosong.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'no_hp.max' => 'Nomor HP maksimal 20 digit.',
        ]);

        $student->loadMissing(['enrollmentAktif.kelas']);
        $enrollment = $student->enrollmentAktif;

        $oldAddress = trim((string) ($student->address ?? ''));
        $newAddress = trim((string) $validated['address']);

        $oldNoHp = $this->normalizePhone($student->no_hp);
        $newNoHp = array_key_exists('no_hp', $validated)
            ? $this->normalizePhone($validated['no_hp'])
            : $oldNoHp;

        if ($newAddress === $oldAddress && $newNoHp === $oldNoHp) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada perubahan pada alamat atau nomor HP yang perlu diajukan.',
            ], 422);
        }

        $existingPending = StudentProfileChangeRequest::where('student_id', $student->id)
            ->where('status', 'pending')
            ->latest('updated_at')
            ->first();

        $isUpdatedPending = false;
        if ($existingPending) {
            $existingPending->update([
                'academic_year_id' => $enrollment?->academic_year_id ?? $existingPending->academic_year_id,
                'old_address' => $oldAddress,
                'new_address' => $newAddress,
                'old_no_hp' => $oldNoHp,
                'new_no_hp' => $newNoHp,
            ]);
            $changeRequest = $existingPending->fresh();
            $isUpdatedPending = true;
        } else {
            $changeRequest = StudentProfileChangeRequest::create([
                'student_id' => $student->id,
                'academic_year_id' => $enrollment?->academic_year_id,
                'old_address' => $oldAddress,
                'new_address' => $newAddress,
                'old_no_hp' => $oldNoHp,
                'new_no_hp' => $newNoHp,
                'status' => 'pending',
            ]);
        }

        // Kirim notifikasi DB + FCM ke Wali Kelas aktif
        try {
            if ($enrollment) {
                $kelasAjaran = KelasAjaran::where('class_id', $enrollment->class_id)
                    ->where('academic_year_id', $enrollment->academic_year_id)
                    ->with(['guru.user'])
                    ->first();

                $waliUser = $kelasAjaran?->guru?->user;
                if ($waliUser) {
                    $waliUser->notify(new ProfileChangeRequestSubmittedNotification($changeRequest));
                }
            }
        } catch (\Throwable $e) {
            Log::error('SiswaProfilController: Gagal kirim notif ajuan profil ke Wali Kelas: ' . $e->getMessage());
        }

        $message = $isUpdatedPending
            ? 'Ajuan perubahan alamat/No. HP berhasil diperbarui dan masih menunggu persetujuan Wali Kelas.'
            : 'Pengajuan perubahan alamat/No. HP berhasil dikirim dan menunggu persetujuan Wali Kelas.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'address' => $student->address ?? '',
                'no_hp' => $student->no_hp ?? '',
                'no_hp_orang_tua' => $student->no_hp_orang_tua ?? '-',
                'pending_change_request' => $this->formatChangeRequest($changeRequest),
            ],
        ]);
    }

    private function normalizePhone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        $digits = preg_replace('/\D/', '', $trimmed);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }
        return $digits;
    }

    private function formatChangeRequest(StudentProfileChangeRequest $req): array
    {
        return [
            'id' => (string) $req->id,
            'status' => $req->status,
            'old_address' => $req->old_address ?? '',
            'new_address' => $req->new_address ?? '',
            'old_no_hp' => $req->old_no_hp ?? '',
            'new_no_hp' => $req->new_no_hp ?? '',
            'rejection_reason' => $req->rejection_reason,
            'reviewed_by_name' => $req->relationLoaded('reviewer') ? $req->reviewer?->name : null,
            'reviewed_at' => $req->reviewed_at?->toIso8601String(),
            'created_at' => $req->created_at?->toIso8601String(),
            'updated_at' => $req->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Mengunggah atau memperbarui foto profil siswa.
     */
    public function updateFoto(Request $request): JsonResponse
    {
        if (!config('school.allow_student_photo_upload', true)) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur unggah foto siswa dinonaktifkan oleh kebijakan sekolah.',
            ], 403);
        }

        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan.',
            ], 404);
        }

        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'photo.required' => 'Pilih berkas foto terlebih dahulu.',
            'photo.image' => 'Berkas harus berupa gambar valid (jpg, jpeg, png, webp).',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        // Hapus foto lama jika ada
        if ($student->photo_path && Storage::disk('public')->exists($student->photo_path)) {
            Storage::disk('public')->delete($student->photo_path);
        }

        $file = $request->file('photo');
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $filename = 'siswa_' . $student->id . '_' . time() . '.' . $ext;
        $path = $file->storeAs('siswa-photos', $filename, 'public');

        $student->update([
            'photo_path' => $path,
        ]);

        $photoUrl = url(Storage::url($path));

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'data' => [
                'photo_path' => $path,
                'photo_url' => $photoUrl,
            ],
        ]);
    }

    /**
     * Menghapus foto profil siswa (kembali ke avatar inisial).
     */
    public function hapusFoto(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan.',
            ], 404);
        }

        if ($student->photo_path && Storage::disk('public')->exists($student->photo_path)) {
            Storage::disk('public')->delete($student->photo_path);
        }

        $student->update([
            'photo_path' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil dihapus.',
            'data' => [
                'photo_path' => null,
                'photo_url' => null,
            ],
        ]);
    }

    /**
     * Memperbarui kata sandi akun login siswa.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan.',
            ], 404);
        }

        $user = $this->resolveUser($request);
        if (!$user && $student->user_id) {
            $user = User::find($student->user_id);
        }

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pengguna siswa tidak ditemukan.',
            ], 404);
        }

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini yang Anda masukkan salah.',
                'errors' => [
                    'current_password' => ['Kata sandi saat ini tidak cocok.'],
                ],
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($request->new_password),
            'must_change_password' => false,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi akun berhasil diperbarui!',
        ]);
    }
}

