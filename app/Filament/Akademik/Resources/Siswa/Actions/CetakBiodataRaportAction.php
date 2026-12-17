<?php

namespace App\Filament\Akademik\Resources\Siswa\Actions;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class CetakBiodataRaportAction
{
    public static function makeForClass(): Action
    {
        return Action::make('cetakBiodataPerKelas')
            ->label('Cetak Biodata Raport')
            ->icon('heroicon-o-printer')
            ->color('info')
            ->modalHeading('Cetak Biodata Raport (Per Kelas)')
            ->modalDescription('Perubahan di bawah ini hanya berlaku untuk file PDF yang dicetak dan tidak mengubah data Kepala Sekolah maupun data siswa di aplikasi.')
            ->modalSubmitActionLabel('Cetak PDF Biodata Raport')
            ->form(function (): array {
                $defaults = self::resolveDefaults();

                return array_merge(
                    [
                        Select::make('class_id')
                            ->label('Pilih Kelas')
                            ->options(fn () => Kelas::orderBy('grade_level')->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ],
                    self::commonFormFields($defaults)
                );
            })
            ->action(function (array $data) {
                $classId = $data['class_id'];
                $academicYearId = PengaturanSekolah::first()?->academic_year_id_active;

                $siswas = Siswa::where('status', 'aktif')
                    ->whereHas('enrollments', function ($query) use ($classId, $academicYearId) {
                        $query->where('class_id', $classId);
                        if ($academicYearId) {
                            $query->where('academic_year_id', $academicYearId);
                        }
                    })->get();

                if ($siswas->isEmpty()) {
                    Notification::make()
                        ->title('Tidak ada siswa aktif di kelas ini')
                        ->warning()
                        ->send();

                    return;
                }

                $pdf = Pdf::loadView('pdf.biodata-siswa-batch', [
                    'siswas'               => $siswas,
                    'namaKepsek'           => trim((string) $data['nama_kepsek']),
                    'nipKepsek'            => trim((string) ($data['nip_kepsek'] ?? '')),
                    'namaKota'             => trim((string) $data['tempat_rapor']),
                    'tanggalRapor'         => $data['tanggal_rapor'],
                    'tanggalMasukOverride' => !empty($data['tanggal_masuk']) ? $data['tanggal_masuk'] : null,
                ]);

                $kelasName = Kelas::find($classId)?->name ?? 'Kelas';

                return response()->streamDownload(
                    fn () => print($pdf->output()),
                    'Biodata-Raport-Kelas-' . Str::slug($kelasName) . '.pdf'
                );
            });
    }

    public static function makeForStudent(string $label = 'Biodata Raport'): Action
    {
        return Action::make('cetakBiodata')
            ->label($label)
            ->icon('heroicon-o-printer')
            ->color('info')
            ->modalHeading(fn (Siswa $record): string => 'Cetak Biodata Raport — ' . $record->name)
            ->modalDescription('Perubahan di bawah ini hanya berlaku untuk file PDF yang dicetak dan tidak mengubah data Kepala Sekolah maupun data siswa di aplikasi.')
            ->modalSubmitActionLabel('Cetak PDF Biodata Raport')
            ->form(function (Siswa $record): array {
                $defaults = self::resolveDefaults();

                $admissionHint = 'Kosongkan jika ingin tetap memakai tanggal masuk siswa di aplikasi.';
                if ($record->admission_date) {
                    $formatted = tanggal_indonesia(Carbon::parse($record->admission_date)->format('Y-m-d'));
                    $admissionHint .= " (Saat ini: {$formatted})";
                }

                return self::commonFormFields($defaults, $admissionHint);
            })
            ->action(function (Siswa $record, array $data) {
                $pdf = Pdf::loadView('pdf.biodata-siswa', [
                    'siswa'                => $record,
                    'namaKepsek'           => trim((string) $data['nama_kepsek']),
                    'nipKepsek'            => trim((string) ($data['nip_kepsek'] ?? '')),
                    'namaKota'             => trim((string) $data['tempat_rapor']),
                    'tanggalRapor'         => $data['tanggal_rapor'],
                    'tanggalMasukOverride' => !empty($data['tanggal_masuk']) ? $data['tanggal_masuk'] : null,
                ]);

                return response()->streamDownload(
                    fn () => print($pdf->output()),
                    'Biodata-Raport-' . Str::slug($record->name) . '.pdf'
                );
            });
    }

    private static function commonFormFields(array $defaults, ?string $admissionHint = null): array
    {
        return [
            TextInput::make('nama_kepsek')
                ->label('Nama Kepala Sekolah')
                ->default($defaults['namaKepsek'])
                ->helperText('Default diambil dari Kepala Sekolah aktif saat ini. Dapat diedit tanpa mengubah data aplikasi.')
                ->maxLength(255)
                ->required(),
            TextInput::make('nip_kepsek')
                ->label('NIP Kepala Sekolah')
                ->default($defaults['nipKepsek'])
                ->maxLength(100),
            TextInput::make('tempat_rapor')
                ->label('Tempat / Kota TTD')
                ->default($defaults['namaKota'])
                ->maxLength(100)
                ->required(),
            DatePicker::make('tanggal_rapor')
                ->label('Tanggal Rapor / TTD')
                ->default($defaults['tanggalRapor'])
                ->native(true)
                ->required(),
            DatePicker::make('tanggal_masuk')
                ->label('Tanggal Masuk / Diterima (Opsional)')
                ->native(true)
                ->helperText($admissionHint ?? 'Kosongkan jika ingin tetap memakai tanggal masuk masing-masing siswa di aplikasi.'),
        ];
    }

    private static function resolveDefaults(): array
    {
        $settings = PengaturanSekolah::first();
        $kepsek = Guru::whereHas('jabatans', function ($q) {
            $q->where('nama_jabatan', 'like', '%Kepala Sekolah%')
              ->where(function ($q2) {
                  $q2->whereNull('teacher_jabatan.tanggal_selesai')
                     ->orWhere('teacher_jabatan.tanggal_selesai', '>=', now()->toDateString());
              });
        })->first();

        return [
            'namaKepsek'   => (string) ($kepsek ? $kepsek->name : ($settings?->principal_name ?? config('school.kepala_sekolah_nama', ''))),
            'nipKepsek'    => (string) ($kepsek ? ($kepsek->nip ?? '') : ($settings?->principal_nip ?? config('school.kepala_sekolah_nip', ''))),
            'namaKota'     => (string) ($settings?->tempat_rapor ?? ($settings?->kota ?? config('school.kota', ''))),
            'tanggalRapor' => $settings?->tanggal_rapor ? $settings->tanggal_rapor->format('Y-m-d') : now()->format('Y-m-d'),
        ];
    }
}

