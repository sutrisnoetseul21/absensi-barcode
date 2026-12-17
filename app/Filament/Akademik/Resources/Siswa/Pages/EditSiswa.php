<?php

namespace App\Filament\Akademik\Resources\Siswa\Pages;

use App\Filament\Akademik\Resources\Siswa\SiswaResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditSiswa extends EditRecord
{
    protected static string $resource = SiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Filament\Akademik\Resources\Siswa\Actions\CetakBiodataRaportAction::makeForStudent('Cetak Biodata Raport'),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $userData = [];
        if (!empty($data['name'])) {
            $userData['name'] = $data['name'];
        }

        $defaultEmail = ($this->record->nisn ?: ($data['nisn'] ?? null))
            ? ($this->record->nisn ?: $data['nisn']) . '@' . config('school.email_domain')
            : 'siswa_' . $this->record->id . '@' . config('school.email_domain');

        // Jika email diinput gunakan nilai tsb, jika dikosongkan otomatis generate dari NISN
        $email = !empty($data['email']) ? $data['email'] : $defaultEmail;
        $userData['email'] = $email;

        if (!empty($data['password'])) {
            $userData['password'] = $data['password'];
            $userData['must_change_password'] = false;
        }

        if ($this->record->user) {
            $this->record->user->update($userData);
        } else {
            // Jika siswa belum memiliki akun User, buatkan atau tautkan akun
            $password = $userData['password'] ?? ($this->record->nisn ?: 'password');

            $user = User::where('email', $email)->first();
            if ($user) {
                $user->update(array_merge($userData, [
                    'name' => $data['name'] ?? $this->record->name,
                ]));
            } else {
                $user = User::create([
                    'name'                 => $data['name'] ?? $this->record->name,
                    'email'                => $email,
                    'password'             => $password,
                    'must_change_password' => false,
                ]);
                $user->assignRole('siswa');
            }

            $data['user_id'] = $user->id;
        }

        unset($data['email'], $data['password']);

        return $data;
    }
}
