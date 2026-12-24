<?php

namespace App\Filament\Akademik\Resources\Siswa\Actions;

use App\Exports\SiswaUpdateDataByClassExport;
use App\Exports\SiswaUpdateDataExport;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ExportDataSiswaAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'export_data_siswa_excel';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Export Excel')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('success')
            ->modalHeading('Export Data Siswa ke Excel')
            ->modalDescription('Unduh data siswa aktif lengkap (termasuk kolom Kelas & format teks aman untuk NISN/NIS/No HP). Pilih satu kelas tertentu atau semua kelas sekaligus.')
            ->modalSubmitActionLabel('Download Excel (.xlsx)')
            ->modalWidth('md')
            ->form([
                Select::make('class_id')
                    ->label('Pilih Kelas / Rombel')
                    ->options(fn () => ['all' => 'Semua Kelas (Seluruh Siswa Aktif)'] + Kelas::query()
                        ->orderBy('grade_level')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->toArray())
                    ->default('all')
                    ->searchable()
                    ->required()
                    ->helperText('File hasil export juga dapat langsung digunakan untuk fitur Update Data Siswa (Excel).'),
            ])
            ->action(function (array $data) {
                $classId = $data['class_id'] ?? 'all';
                $activeYearId = PengaturanSekolah::current()?->academic_year_id_active;

                if ($classId && $classId !== 'all') {
                    $kelas = Kelas::find($classId);
                    if (!$kelas || !$activeYearId) {
                        Notification::make()
                            ->title('Export Gagal')
                            ->body('Kelas atau tahun ajaran aktif tidak ditemukan.')
                            ->danger()
                            ->send();
                        return null;
                    }

                    $fileName = 'data_siswa_kelas_' . Str::slug($kelas->name, '_') . '.xlsx';
                    return Excel::download(
                        new SiswaUpdateDataByClassExport($kelas->id, $activeYearId),
                        $fileName
                    );
                }

                return Excel::download(
                    new SiswaUpdateDataExport,
                    'data_siswa_semua_kelas.xlsx'
                );
            });
    }
}
