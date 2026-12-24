<?php

namespace App\Filament\Akademik\Resources\Siswa\Actions;

use App\Imports\SiswaDapodikImport;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Maatwebsite\Excel\Facades\Excel;

class ImportDapodikAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'import_dapodik_siswa';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Import Format Dapodik (daftar_pd)')
            ->icon('heroicon-o-document-arrow-up')
            ->color('info')
            ->modalHeading('Import Langsung dari File Dapodik (daftar_pd*.xlsx)')
            ->modalDescription('Unggah langsung file Excel Daftar Peserta Didik hasil unduhan Dapodik tanpa perlu menyalin ke template manual. Sistem otomatis mendeteksi header 1 baris maupun 2 baris (Data Ayah / Ibu / Wali).')
            ->modalWidth('5xl')
            ->form([
                Placeholder::make('info_dapodik')
                    ->label('')
                    ->content(function () {
                        $activeYear = PengaturanSekolah::current()?->tahunAjaranAktif;
                        $taText = $activeYear
                            ? "✅ Tahun Ajaran Aktif: <strong>" . e($activeYear->name) . "</strong>"
                            : "⚠️ <strong>Belum ada Tahun Ajaran Aktif</strong> — siswa baru disimpan tanpa rombel.";

                        return new HtmlString(
                            '<div style="padding: 12px 16px; background-color: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 8px; color: #1E3A8A; font-size: 0.85rem; line-height: 1.5;">'
                            . $taText
                            . '<br>Kolom yang dibaca otomatis: <strong>NISN, NIPD/NIS, Nama, JK, Tempat/Tgl Lahir, Agama, Alamat (RT/RW/Dusun/Kelurahan), HP, Rombel Saat Ini, Sekolah Asal, Anak Ke-, dan Data Ayah/Ibu/Wali</strong>.'
                            . '</div>'
                        );
                    }),

                Toggle::make('update_existing')
                    ->label('Perbarui biodata jika NISN sudah terdaftar di database')
                    ->helperText('Jika nonaktif (default aman), siswa dengan NISN yang sudah ada akan di-skip. Jika aktif, biodata yang berbeda akan diperbarui tanpa mengubah password akun.')
                    ->default(false)
                    ->live(),

                FileUpload::make('file')
                    ->label('Pilih file Excel Dapodik (.xlsx / .xls)')
                    ->disk('local')
                    ->directory('imports')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                    ])
                    ->required()
                    ->live(),

                Placeholder::make('preview_dapodik')
                    ->label('Preview Deteksi File Dapodik')
                    ->hidden(fn (Get $get) => empty($get('file')))
                    ->content(function (Get $get) {
                        $file = $get('file');
                        if (is_array($file)) {
                            $file = array_values($file)[0] ?? null;
                        }
                        if (!$file) {
                            return new HtmlString('<p class="text-sm text-gray-500">File belum diunggah sempurna.</p>');
                        }

                        $filePath = $this->resolveFilePath($file);
                        if (!$filePath) {
                            return new HtmlString('<p class="text-sm text-gray-500">Membaca file...</p>');
                        }

                        try {
                            $sheets = Excel::toArray(new \stdClass, $filePath);
                            $rows = $sheets[0] ?? [];
                            if (empty($rows)) {
                                return new HtmlString('<p class="text-sm text-red-600">File Excel kosong.</p>');
                            }

                            $detected = SiswaDapodikImport::detectHeaderMap($rows);
                            if ($detected === null) {
                                return new HtmlString(
                                    '<div style="color: #B91C1C; font-weight: 600; padding: 12px; background-color: #FEE2E2; border: 1px solid #FCA5A5; border-radius: 6px;">'
                                    . '⚠️ Header kolom <strong>NISN</strong> dan <strong>Nama</strong> tidak ditemukan pada 15 baris pertama. Pastikan file adalah ekspor Daftar Peserta Didik Dapodik (daftar_pd*.xlsx).'
                                    . '</div>'
                                );
                            }

                            $cols = $detected['columns'];
                            $dataRows = array_slice($rows, $detected['header_row'] + 1);
                            $existingNisns = Siswa::withTrashed()->whereNotNull('nisn')->where('nisn', '!=', '')->pluck('id', 'nisn')->all();
                            $validKelasMap = Kelas::pluck('name')->mapWithKeys(fn ($n) => [mb_strtolower(trim((string) $n)) => (string) $n])->all();
                            $updateExisting = (bool) $get('update_existing');

                            $parsedList = [];
                            $cntBaru = 0;
                            $cntUpdate = 0;
                            $cntSkip = 0;
                            $cntWarn = 0;

                            foreach ($dataRows as $r) {
                                $d = SiswaDapodikImport::extractRow(is_array($r) ? $r : (array) $r, $cols);
                                if ($d['nisn'] === '' && $d['name'] === '') {
                                    continue;
                                }

                                if ($d['nisn'] === '' || strlen($d['nisn']) < 5 || $d['name'] === '') {
                                    $cntSkip++;
                                    $status = $this->badgeHtml('Skip — Data tidak lengkap', '#B91C1C', '#FEE2E2');
                                } elseif (isset($existingNisns[$d['nisn']])) {
                                    if ($updateExisting) {
                                        $cntUpdate++;
                                        $status = $this->badgeHtml('Update Biodata', '#1D4ED8', '#DBEAFE');
                                    } else {
                                        $cntSkip++;
                                        $status = $this->badgeHtml('Skip — Sudah ada', '#64748B', '#F1F5F9');
                                    }
                                } elseif ($d['kelas'] !== '' && !isset($validKelasMap[mb_strtolower($d['kelas'])])) {
                                    $cntWarn++;
                                    $status = $this->badgeHtml('Baru (Rombel tdk cocok)', '#92400E', '#FEF3C7');
                                } else {
                                    $cntBaru++;
                                    $status = $this->badgeHtml('Siswa Baru', '#166534', '#D1FAE5');
                                }

                                $parsedList[] = [
                                    'nisn'   => $d['nisn'] ?: '-',
                                    'nis'    => $d['nis'] ?: '-',
                                    'name'   => $d['name'] ?: '-',
                                    'kelas'  => $d['kelas'] ?: '-',
                                    'jk'     => $d['gender'] ?: '-',
                                    'status' => $status,
                                ];
                            }

                            $detectedCols = implode(', ', array_keys($cols));
                            $html = '<div style="margin-bottom: 10px; font-size: 0.78rem; color: #475569;">'
                                . 'Header terdeteksi di <strong>baris ' . ($detected['header_row'] + 1) . '</strong> (' . count($cols) . ' kolom: <code>' . e($detectedCols) . '</code>).'
                                . '</div>';

                            $html .= '<div style="margin-bottom: 12px; display: flex; gap: 8px; flex-wrap: wrap;">';
                            $html .= $this->badgeHtml("✅ {$cntBaru} baru", '#166534', '#D1FAE5');
                            if ($cntUpdate > 0) {
                                $html .= $this->badgeHtml("🔄 {$cntUpdate} update", '#1D4ED8', '#DBEAFE');
                            }
                            if ($cntWarn > 0) {
                                $html .= $this->badgeHtml("⚠️ {$cntWarn} rombel tidak cocok", '#92400E', '#FEF3C7');
                            }
                            if ($cntSkip > 0) {
                                $html .= $this->badgeHtml("⏭️ {$cntSkip} skip", '#64748B', '#F1F5F9');
                            }
                            $html .= '</div>';

                            $tableRows = '';
                            foreach (array_slice($parsedList, 0, 100) as $item) {
                                $tableRows .= '<tr style="border-bottom: 1px solid #E5E7EB;">'
                                    . '<td style="padding: 7px 10px; border-right: 1px solid #E5E7EB; white-space: nowrap;">' . e($item['nisn']) . '</td>'
                                    . '<td style="padding: 7px 10px; border-right: 1px solid #E5E7EB; white-space: nowrap;">' . e($item['nis']) . '</td>'
                                    . '<td style="padding: 7px 10px; border-right: 1px solid #E5E7EB;">' . e($item['name']) . '</td>'
                                    . '<td style="padding: 7px 10px; border-right: 1px solid #E5E7EB; text-align: center;">' . e($item['jk']) . '</td>'
                                    . '<td style="padding: 7px 10px; border-right: 1px solid #E5E7EB; text-align: center;">' . e($item['kelas']) . '</td>'
                                    . '<td style="padding: 7px 10px; white-space: nowrap;">' . $item['status'] . '</td>'
                                    . '</tr>';
                            }

                            $html .= '<div style="overflow: auto; max-height: 300px; border: 1px solid #E5E7EB; border-radius: 8px;">'
                                . '<table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">'
                                . '<thead style="position: sticky; top: 0; background-color: #F3F4F6;"><tr>'
                                . '<th style="padding: 8px 10px; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: left;">NISN</th>'
                                . '<th style="padding: 8px 10px; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: left;">NIPD/NIS</th>'
                                . '<th style="padding: 8px 10px; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: left;">Nama</th>'
                                . '<th style="padding: 8px 10px; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: center;">JK</th>'
                                . '<th style="padding: 8px 10px; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: center;">Rombel</th>'
                                . '<th style="padding: 8px 10px; border-bottom: 2px solid #E5E7EB; text-align: left;">Status Preview</th>'
                                . '</tr></thead><tbody>' . $tableRows . '</tbody></table></div>';

                            return new HtmlString($html);
                        } catch (\Throwable $e) {
                            return new HtmlString('<p class="text-sm text-red-600">Gagal membaca file: ' . e($e->getMessage()) . '</p>');
                        }
                    }),
            ])
            ->action(function (array $data) {
                $file = $data['file'] ?? null;
                if (is_array($file)) {
                    $file = array_values($file)[0] ?? null;
                }

                $filePath = $this->resolveFilePath($file);
                if (!$filePath) {
                    Notification::make()->title('File tidak ditemukan')->danger()->send();
                    return;
                }

                try {
                    $importer = new SiswaDapodikImport(updateExisting: (bool) ($data['update_existing'] ?? false));
                    Excel::import($importer, $filePath);
                    $results = $importer->getResults();
                    $summary = $importer->getSummary();

                    cache()->put('import_laporan_' . auth()->id(), $results, now()->addMinutes(30));

                    $body = "✅ {$summary['berhasil']} berhasil (+rombel/update) | "
                        . "✅ {$summary['tanpaKelas']} tanpa kelas | "
                        . "⚠️ {$summary['warning']} peringatan | "
                        . "⏭️ {$summary['skip']} di-skip.";

                    Notification::make()
                        ->title('Import Format Dapodik Selesai')
                        ->body($body)
                        ->success()
                        ->actions([
                            Action::make('download_laporan')
                                ->label('Download Laporan Excel')
                                ->icon('heroicon-o-arrow-down-tray')
                                ->url(route('admin.import.download-laporan'))
                                ->openUrlInNewTab(),
                        ])
                        ->persistent()
                        ->send();
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Import Dapodik Gagal')
                        ->body('Gagal memproses file: ' . $e->getMessage())
                        ->danger()
                        ->send();
                } finally {
                    $this->cleanupTempFile($file);
                }
            });
    }

    private function resolveFilePath(mixed $file): ?string
    {
        if ($file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
            return $file->getRealPath();
        }

        if (is_string($file)) {
            $path = storage_path('app/private/' . $file);
            if (file_exists($path)) {
                return $path;
            }
            $path = storage_path('app/' . $file);
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    private function cleanupTempFile(mixed $file): void
    {
        if (is_string($file) && $file !== '') {
            try {
                Storage::disk('local')->delete($file);
            } catch (\Throwable) {
                // Abaikan error hapus file sementara
            }
        }
    }

    private function badgeHtml(string $label, string $textColor, string $bgColor): string
    {
        return '<span style="display: inline-block; padding: 3px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; color: ' . $textColor . '; background-color: ' . $bgColor . ';">' . $label . '</span>';
    }
}
