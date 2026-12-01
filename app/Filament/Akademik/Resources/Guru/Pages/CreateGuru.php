<?php

namespace App\Filament\Akademik\Resources\Guru\Pages;

use App\Filament\Akademik\Resources\Guru\GuruResource;
use App\Helpers\UsernameHelper;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CreateGuru extends CreateRecord
{
    protected static string $resource = GuruResource::class;

    /** Simpan sementara password plain-text untuk ditampilkan di notifikasi. */
    private string $generatedPassword = '';

    /**
     * Auto-generate credentials sebelum data disimpan:
     * - username: dari NIP jika ada, atau nama lengkap tanpa gelar
     * - password: random 8 karakter jika dikosongkan
     * - must_change_password: false (langsung aktif tanpa wajib ganti saat login)
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->generatedPassword = empty($data['password']) ? Str::random(8) : $data['password'];

        $email = $data['email'] ?? UsernameHelper::generateForGuru($data['name'], $data['nip'] ?? null) . '@' . config('school.email_domain');

        // Hindari crash duplicate entry jika akun user sudah ada
        $user = User::firstWhere('email', $email);

        if ($user) {
            $user->update([
                'name'                 => $data['name'],
                'password'             => $this->generatedPassword,
                'must_change_password' => false,
            ]);
        } else {
            $user = User::create([
                'name'                 => $data['name'],
                'email'                => $email,
                'password'             => $this->generatedPassword,
                'must_change_password' => false,
            ]);
        }

        Role::firstOrCreate(['name' => 'wali_kelas', 'guard_name' => 'web']);
        $user->assignRole('wali_kelas');

        $data['user_id'] = $user->id;

        // Hapus field yang tidak ada di tabel teachers
        unset($data['email'], $data['password']);

        return $data;
    }

    /**
     * Setelah guru berhasil disimpan, tampilkan notifikasi berisi
     * email dan password default — hanya tampil 1x dan persistent.
     */
    protected function afterCreate(): void
    {
        // Hubungkan relasi 2 arah User -> Teacher
        $this->record->user?->update(['teacher_id' => $this->record->id]);

        \App\Models\KelompokGuruWali::firstOrCreate(
            ['teacher_id' => $this->record->id],
            [
                'nama_kelompok' => 'Kelompok ' . $this->record->name,
                'status_aktif'  => true,
            ]
        );

        // Auto-generate barcode presensi jika belum ada
        if (!$this->record->presensiProfile || empty($this->record->presensiProfile->barcode_code)) {
            $code = $this->record->nip;
            if (empty($code) || $code === '-') {
                $code = '2' . mt_rand(100000000, 999999999);
            }
            $profile = $this->record->presensiProfile()->firstOrCreate(
                ['teacher_id' => $this->record->id],
                ['id' => (string) Str::uuid()]
            );
            if (empty($profile->barcode_code)) {
                $profile->update(['barcode_code' => $code]);
            }
        }

        Notification::make()
            ->title('Guru berhasil ditambahkan')
            ->body(
                "**Simpan informasi login ini sekarang:**\n\n" .
                "Email: `{$this->record->user->email}`\n" .
                "Password: `{$this->generatedPassword}`"
            )
            ->success()
            ->persistent()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
