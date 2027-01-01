<?php

namespace App\Filament\Akademik\Pages;

use App\Filament\Presensi\Pages\ManajemenKartuPresensi;
use BackedEnum;
use UnitEnum;

class CetakKartuSiswaPage extends ManajemenKartuPresensi
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Cetak Kartu Siswa';

    protected static ?string $title = 'Cetak Kartu Siswa';

    protected static ?string $slug = 'cetak-kartu-siswa';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 9;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->hasRole('super_admin')) {
            return true;
        }

        return $user->hasAnyRole([
            'admin_portal_akademik',
            'admin_akademik_viewer',
            'admin_akademik_editor',
            'admin_presensi_editor',
        ]);
    }
}
