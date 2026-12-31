<?php

namespace App\Livewire;

use App\Models\KelasAjaran;
use App\Models\StudentProfileChangeRequest;
use App\Notifications\ProfileChangeRequestSubmittedNotification;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

#[Layout('components.layouts.portal')]
class SiswaProfil extends Component
{
    use WithFileUploads;

    public $student;
    public $enrollment;

    // Editable fields (diajukan untuk ditinjau Wali Kelas)
    public $address;
    public $no_hp;
    public $photo;
    public $photo_path;
    public bool $allowStudentPhotoUpload = true;

    // Status pengajuan perubahan alamat / No. HP siswa
    public ?StudentProfileChangeRequest $pendingChangeRequest = null;
    public ?StudentProfileChangeRequest $lastReviewedChangeRequest = null;

    // Password fields
    public $current_password = '';
    public $new_password = '';
    public $new_password_confirmation = '';

    public function mount()
    {
        $user = Auth::user();
        if (!$user || !$user->student) {
            return redirect()->guest('/login');
        }

        $this->student = $user->student;
        $this->enrollment = $this->student->enrollmentAktif()->with(['kelas', 'tahunAjaran'])->first();

        $this->photo_path = $this->student->photo_path;
        $this->allowStudentPhotoUpload = (bool) config('school.allow_student_photo_upload', true);

        $this->loadChangeRequestStatus();

        // Pre-fill form dari ajuan pending (jika ada) atau dari data aktif saat ini
        $this->address = $this->pendingChangeRequest?->new_address ?? $this->student->address;
        $this->no_hp = $this->pendingChangeRequest?->new_no_hp ?? $this->student->no_hp;
    }

    private function loadChangeRequestStatus(): void
    {
        $this->pendingChangeRequest = StudentProfileChangeRequest::where('student_id', $this->student->id)
            ->where('status', 'pending')
            ->latest('updated_at')
            ->first();

        $this->lastReviewedChangeRequest = StudentProfileChangeRequest::with('reviewer')
            ->where('student_id', $this->student->id)
            ->whereIn('status', ['approved', 'rejected'])
            ->latest('reviewed_at')
            ->first();
    }

    /**
     * Mengajukan perubahan alamat tempat tinggal dan/atau No. HP siswa untuk ditinjau Wali Kelas.
     * No. HP Orang Tua tetap dikunci (tidak dapat diubah siswa).
     */
    public function updateAddress()
    {
        $this->validate([
            'address' => 'required|string|max:500',
            'no_hp'   => 'nullable|string|max:20',
        ], [
            'address.required' => 'Alamat tempat tinggal tidak boleh kosong.',
            'address.max'      => 'Alamat maksimal 500 karakter.',
            'no_hp.max'        => 'Nomor HP maksimal 20 digit.',
        ]);

        $this->student->refresh();

        $oldAddress = trim((string) ($this->student->address ?? ''));
        $newAddress = trim((string) $this->address);

        $oldNoHp = $this->normalizePhone($this->student->no_hp);
        $newNoHp = $this->normalizePhone($this->no_hp);

        if ($newAddress === $oldAddress && $newNoHp === $oldNoHp) {
            session()->flash('warning_address', 'Tidak ada perubahan pada alamat atau nomor HP siswa yang perlu diajukan.');
            return;
        }

        $existingPending = StudentProfileChangeRequest::where('student_id', $this->student->id)
            ->where('status', 'pending')
            ->latest('updated_at')
            ->first();

        $isUpdatedPending = false;
        if ($existingPending) {
            $existingPending->update([
                'academic_year_id' => $this->enrollment?->academic_year_id ?? $existingPending->academic_year_id,
                'old_address'      => $oldAddress,
                'new_address'      => $newAddress,
                'old_no_hp'        => $oldNoHp,
                'new_no_hp'        => $newNoHp,
            ]);
            $changeRequest = $existingPending->fresh();
            $isUpdatedPending = true;
        } else {
            $changeRequest = StudentProfileChangeRequest::create([
                'student_id'       => $this->student->id,
                'academic_year_id' => $this->enrollment?->academic_year_id,
                'old_address'      => $oldAddress,
                'new_address'      => $newAddress,
                'old_no_hp'        => $oldNoHp,
                'new_no_hp'        => $newNoHp,
                'status'           => 'pending',
            ]);
        }

        // Kirim notifikasi DB + FCM ke Wali Kelas aktif
        try {
            if ($this->enrollment) {
                $kelasAjaran = KelasAjaran::where('class_id', $this->enrollment->class_id)
                    ->where('academic_year_id', $this->enrollment->academic_year_id)
                    ->with(['guru.user'])
                    ->first();

                $waliUser = $kelasAjaran?->guru?->user;
                if ($waliUser) {
                    $waliUser->notify(new ProfileChangeRequestSubmittedNotification($changeRequest));
                }
            }
        } catch (\Throwable $e) {
            Log::error('SiswaProfil (Web): Gagal kirim notif ajuan profil ke Wali Kelas: ' . $e->getMessage());
        }

        $this->loadChangeRequestStatus();
        $this->address = $changeRequest->new_address;
        $this->no_hp = $changeRequest->new_no_hp;

        session()->flash(
            'success_address',
            $isUpdatedPending
                ? 'Ajuan perubahan alamat/No. HP berhasil diperbarui dan menunggu persetujuan Wali Kelas.'
                : 'Pengajuan perubahan alamat/No. HP berhasil dikirim dan menunggu persetujuan Wali Kelas.'
        );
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

    public function updatePhoto()
    {
        if (!config('school.allow_student_photo_upload', true)) {
            abort(403, 'Fitur unggah foto siswa dinonaktifkan.');
        }

        $this->validate([
            'photo' => 'required|image|max:2048', // max 2MB
        ], [
            'photo.required' => 'Pilih foto terlebih dahulu.',
            'photo.image' => 'Berkas harus berupa gambar (jpg, jpeg, png, webp).',
            'photo.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        // Delete old photo if exists
        if ($this->student->photo_path && Storage::disk('public')->exists($this->student->photo_path)) {
            Storage::disk('public')->delete($this->student->photo_path);
        }

        // Store new photo with safe, verified extension
        $ext = strtolower($this->photo->guessExtension() ?: $this->photo->extension() ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $filename = 'siswa_' . $this->student->id . '_' . time() . '.' . $ext;
        $path = $this->photo->storeAs('siswa-photos', $filename, 'public');

        $this->student->update([
            'photo_path' => $path,
        ]);

        $this->photo_path = $path;
        $this->reset('photo');

        session()->flash('success_photo', 'Foto profil berhasil diperbarui!');
    }

    public function removePhoto()
    {
        if (!config('school.allow_student_photo_upload', true)) {
            abort(403, 'Fitur unggah foto siswa dinonaktifkan.');
        }

        if ($this->student->photo_path && Storage::disk('public')->exists($this->student->photo_path)) {
            Storage::disk('public')->delete($this->student->photo_path);
        }

        $this->student->update([
            'photo_path' => null,
        ]);

        $this->photo_path = null;
        $this->reset('photo');

        session()->flash('success_photo', 'Foto profil berhasil dihapus!');
    }

    public function updatePassword()
    {
        $this->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = Auth::user();

        if (!Hash::check($this->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini yang Anda masukkan salah.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($this->new_password),
            'must_change_password' => false,
        ])->save();

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);

        session()->flash('success_password', 'Kata sandi berhasil diperbarui!');
    }

    public function render()
    {
        return view('livewire.siswa-profil');
    }
}
