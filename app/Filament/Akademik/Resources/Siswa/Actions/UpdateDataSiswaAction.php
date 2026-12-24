<?php

namespace App\Filament\Akademik\Resources\Siswa\Actions;

use App\Imports\SiswaUpdateDataImport;
use App\Models\Siswa;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Maatwebsite\Excel\Facades\Excel;

class UpdateDataSiswaAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'update_data_siswa';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Update Data Siswa (Excel)')
            ->icon('heroicon-o-arrow-up-on-square')
            ->color('warning')
            ->modalHeading('Update Massal Data Siswa')
            ->modalDescription('Perbarui informasi siswa (biodata, nomor HP, orang tua, dsb) secara massal menggunakan file Excel.')
            ->modalWidth('4xl')
            ->form([
                // ── Filter Kelas & Tombol Download Data Siswa Aktif ───────────
                \Filament\Forms\Components\Select::make('download_class_id')
                    ->label('Filter Kelas untuk Unduhan Excel')
                    ->options(fn () => ['all' => 'Semua Kelas (Seluruh Siswa Aktif)'] + \App\Models\Kelas::query()
                        ->orderBy('grade_level')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->toArray())
                    ->default('all')
                    ->searchable()
                    ->live()
                    ->dehydrated(false)
                    ->helperText('Pilih satu kelas atau unduh seluruh siswa aktif.'),

                \Filament\Forms\Components\Placeholder::make('download_data_box')
                    ->label('')
                    ->content(function (\Filament\Schemas\Components\Utilities\Get $get) {
                        $selectedClass = $get('download_class_id') ?: 'all';
                        $downloadUrl = $selectedClass !== 'all'
                            ? route('admin.siswa.download-data', ['class_id' => $selectedClass])
                            : route('admin.siswa.download-data');

                        $desc = $selectedClass !== 'all'
                            ? 'File Excel berisi data siswa aktif kelas terpilih lengkap beserta kolom Kelas & ID.'
                            : 'File Excel berisi seluruh data siswa aktif lengkap beserta kolom Kelas & ID.';

                        return new \Illuminate\Support\HtmlString('
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; background-color: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; margin-bottom: 4px;">
                                <div>
                                    <span style="font-weight: 700; color: #92400E; display: block; font-size: 0.9rem;">Unduh data siswa terkini untuk diedit</span>
                                    <span style="font-size: 0.8rem; color: #B45309;">' . e($desc) . '</span>
                                </div>
                                <a href="' . e($downloadUrl) . '" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background-color: #D97706; color: white; border-radius: 6px; font-weight: 600; font-size: 0.825rem; text-decoration: none; box-shadow: 0 1px 2px rgba(0,0,0,0.05); white-space: nowrap;">
                                    <svg style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Download Data Siswa (.xlsx)
                                </a>
                            </div>
                        ');
                    }),

                \Filament\Forms\Components\FileUpload::make('file')
                    ->label('Pilih file Excel yang telah diperbarui (.xlsx)')
                    ->disk('local')
                    ->directory('imports')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                    ])
                    ->required()
                    ->live()
                    ->helperText('Pastikan Anda tidak mengubah atau menghapus kolom pertama (ID).'),

                \Filament\Forms\Components\Toggle::make('sync_barcode_with_nisn')
                    ->label('Sinkronkan Barcode Presensi jika NISN berubah')
                    ->helperText('Jika aktif, barcode kartu siswa yang nilainya masih sama persis dengan NISN lama akan otomatis ikut diperbarui ke NISN baru agar kartu scan tetap berfungsi.')
                    ->default(fn () => (\App\Models\PengaturanSekolah::current()?->barcode_scan_mode ?? 'nisn') === 'nisn'),

                \Filament\Forms\Components\Placeholder::make('preview')
                    ->label('Preview Update (Sebelum → Sesudah)')
                    ->hidden(fn (\Filament\Schemas\Components\Utilities\Get $get) => empty($get('file')))
                    ->content(function (\Filament\Schemas\Components\Utilities\Get $get) {
                        $file = $get('file');
                        if (is_array($file)) {
                            $file = array_values($file)[0] ?? null;
                        }
                        if (!$file) {
                            return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">File belum diunggah secara sempurna.</p>');
                        }

                        $filePath = $this->resolveFilePath($file);

                        if (!$filePath) {
                            return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">Mencari file...</p>');
                        }

                        try {
                            $data = Excel::toArray(new \stdClass, $filePath);
                            if (empty($data[0])) {
                                return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">File kosong.</p>');
                            }

                            $sheet   = $data[0];
                            $headers = $sheet[0] ?? [];
                            $allRows = array_slice($sheet, 1);

                            if (strtolower(trim((string)($headers[0] ?? ''))) !== 'id') {
                                return new \Illuminate\Support\HtmlString(
                                    '<div style="color: #B91C1C; font-weight: 600; padding: 12px; background-color: #FEE2E2; border: 1px solid #FCA5A5; border-radius: 6px;">'
                                    . '⚠️ Berkas tidak valid. Kolom pertama harus berupa ID. Pastikan Anda mengunggah file hasil dari tombol <strong>Download Data Siswa</strong>.'
                                    . '</div>'
                                );
                            }

                            $hasKelas = SiswaUpdateDataImport::hasKelasColumn($headers);
                            $rows = array_values(array_filter($allRows, fn($row) => trim((string)($row[0] ?? '')) !== ''));
                            if (empty($rows)) {
                                return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">Tidak ada baris data siswa yang terisi ID-nya.</p>');
                            }

                            $ids = array_values(array_unique(array_map(static fn ($r): string => trim((string) ($r[0] ?? '')), $rows)));
                            $siswaMap = Siswa::whereIn('id', $ids)->get()->keyBy('id');
                            $nisnOwnerMap = Siswa::withTrashed()
                                ->whereNotNull('nisn')
                                ->where('nisn', '!=', '')
                                ->pluck('id', 'nisn')
                                ->all();

                            $countBerubah = 0;
                            $countSama = 0;
                            $countWarning = 0;
                            $countNotFound = 0;
                            $previewItems = [];

                            foreach ($rows as $row) {
                                $rowArr = is_array($row) ? $row : (array) $row;
                                $id = trim((string) ($rowArr[0] ?? ''));
                                $siswa = $siswaMap->get($id);
                                $diff = SiswaUpdateDataImport::computeRowDiff($rowArr, $hasKelas, $siswa, $nisnOwnerMap, allowIdentityUpdate: true);
                                $parsed = $diff['parsed'];
                                $changes = $diff['changes'];
                                $warnings = $diff['warnings'];

                                if (!$siswa) {
                                    $countNotFound++;
                                    $priority = 0;
                                    $badge = $this->badgeHtml('❌ ID Tidak Ditemukan', '#B91C1C', '#FEE2E2');
                                    $detail = 'Siswa tidak ada di database';
                                } elseif (!empty($warnings) && empty($changes)) {
                                    $countWarning++;
                                    $priority = 1;
                                    $badge = $this->badgeHtml('⚠️ NISN Duplikat', '#92400E', '#FEF3C7');
                                    $detail = implode('; ', $warnings);
                                } elseif (!empty($changes)) {
                                    if (!empty($warnings)) {
                                        $countWarning++;
                                        $priority = 1;
                                        $badge = $this->badgeHtml('⚠️ Berubah (Sebagian)', '#92400E', '#FEF3C7');
                                        $detail = implode(', ', $changes) . ' • ' . implode('; ', $warnings);
                                    } else {
                                        $countBerubah++;
                                        $priority = 2;
                                        $badge = $this->badgeHtml('✅ Berubah (' . count($changes) . ')', '#166534', '#D1FAE5');
                                        $detail = implode(', ', $changes);
                                    }
                                } else {
                                    $countSama++;
                                    $priority = 3;
                                    $badge = $this->badgeHtml('ℹ️ Tidak Berubah', '#475569', '#F1F5F9');
                                    $detail = 'Sama dengan database';
                                }

                                $previewItems[] = [
                                    'priority' => $priority,
                                    'nisn'     => $parsed['nisn'] ?: ($siswa?->nisn ?? '-'),
                                    'name'     => $parsed['name'] ?: ($siswa?->name ?? '-'),
                                    'kelas'    => $parsed['kelas'] ?: '-',
                                    'badge'    => $badge,
                                    'detail'   => $detail,
                                ];
                            }

                            usort($previewItems, fn ($a, $b) => $a['priority'] <=> $b['priority']);

                            $html  = '<div style="margin-bottom: 12px; display: flex; gap: 8px; flex-wrap: wrap;">';
                            $html .= $this->badgeHtml("✅ {$countBerubah} berubah", '#166534', '#D1FAE5');
                            $html .= $this->badgeHtml("ℹ️ {$countSama} tidak berubah", '#475569', '#F1F5F9');
                            if ($countWarning > 0) {
                                $html .= $this->badgeHtml("⚠️ {$countWarning} peringatan/duplikat", '#92400E', '#FEF3C7');
                            }
                            if ($countNotFound > 0) {
                                $html .= $this->badgeHtml("❌ {$countNotFound} ID tidak ditemukan", '#B91C1C', '#FEE2E2');
                            }
                            if (count($previewItems) > 100) {
                                $html .= $this->badgeHtml('Menampilkan 100 baris pertama', '#92400E', '#FEF3C7');
                            }
                            $html .= '</div>';

                            $tableRows = '';
                            foreach (array_slice($previewItems, 0, 100) as $item) {
                                $tableRows .= '<tr style="border-bottom: 1px solid #E5E7EB;">';
                                $tableRows .= '<td style="padding: 8px 12px; color: #374151; border-right: 1px solid #E5E7EB; white-space: nowrap;">' . htmlspecialchars((string) $item['nisn']) . '</td>';
                                $tableRows .= '<td style="padding: 8px 12px; color: #374151; border-right: 1px solid #E5E7EB;">' . htmlspecialchars((string) $item['name']) . '</td>';
                                $tableRows .= '<td style="padding: 8px 12px; color: #374151; border-right: 1px solid #E5E7EB; text-align: center; white-space: nowrap;">' . htmlspecialchars((string) $item['kelas']) . '</td>';
                                $tableRows .= '<td style="padding: 8px 12px; border-right: 1px solid #E5E7EB; white-space: nowrap;">' . $item['badge'] . '</td>';
                                $tableRows .= '<td style="padding: 8px 12px; color: #374151; font-size: 0.78rem;">' . htmlspecialchars((string) $item['detail']) . '</td>';
                                $tableRows .= '</tr>';
                            }

                            $html .= '<div style="overflow-x: auto; overflow-y: auto; max-height: 320px; border: 1px solid #E5E7EB; border-radius: 8px;">';
                            $html .= '<table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">';
                            $html .= '<thead style="position: sticky; top: 0; z-index: 10; background-color: #F3F4F6;">';
                            $html .= '<tr>';
                            $html .= '<th style="padding: 10px 12px; font-weight: 600; color: #374151; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: left;">NISN</th>';
                            $html .= '<th style="padding: 10px 12px; font-weight: 600; color: #374151; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: left;">Nama Siswa</th>';
                            $html .= '<th style="padding: 10px 12px; font-weight: 600; color: #374151; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: center;">Kelas</th>';
                            $html .= '<th style="padding: 10px 12px; font-weight: 600; color: #374151; border-bottom: 2px solid #E5E7EB; border-right: 1px solid #E5E7EB; text-align: left;">Status</th>';
                            $html .= '<th style="padding: 10px 12px; font-weight: 600; color: #374151; border-bottom: 2px solid #E5E7EB; text-align: left;">Perubahan / Keterangan</th>';
                            $html .= '</tr></thead>';
                            $html .= '<tbody>' . $tableRows . '</tbody>';
                            $html .= '</table></div>';

                            return new \Illuminate\Support\HtmlString($html);

                        } catch (\Exception $e) {
                            return new \Illuminate\Support\HtmlString(
                                '<p class="text-sm text-red-500">Gagal membaca file: ' . htmlspecialchars($e->getMessage()) . '</p>'
                            );
                        }
                    }),
            ])
            ->action(function (array $data) {
                $file     = $data['file'];
                if (is_array($file)) {
                    $file = array_values($file)[0] ?? null;
                }

                $filePath = $this->resolveFilePath($file);
                if (!$filePath) {
                    Notification::make()->title('File tidak ditemukan')->danger()->send();
                    return;
                }

                try {
                    $parsed  = Excel::toArray(new \stdClass, $filePath);
                    $headers = $parsed[0][0] ?? [];

                    if (strtolower(trim((string)($headers[0] ?? ''))) !== 'id') {
                        Notification::make()
                            ->title('Update Gagal')
                            ->body('Format berkas salah. Kolom pertama harus berupa ID.')
                            ->danger()
                            ->send();
                        return;
                    }

                    $syncBarcode = (bool) ($data['sync_barcode_with_nisn'] ?? false);
                    $importer = new SiswaUpdateDataImport(
                        allowIdentityUpdate: true,
                        syncBarcodeWithNisn: $syncBarcode
                    );
                    Excel::import($importer, $filePath);
                    $results = $importer->getResults();
                    $summary = $importer->getSummary();

                    // Simpan laporan di cache (30 menit) untuk tombol download
                    cache()->put('import_laporan_' . auth()->id(), $results, now()->addMinutes(30));

                    $warningPart = ($summary['warning'] ?? 0) > 0 ? " | ⚠️ {$summary['warning']} peringatan/duplikat" : '';
                    $body = "✅ {$summary['berhasil']} siswa diperbarui{$warningPart} | ℹ️ {$summary['skip']} data dilewati.";

                    Notification::make()
                        ->title('Proses Update Selesai')
                        ->body($body)
                        ->success()
                        ->actions([
                            \Filament\Actions\Action::make('download_laporan')
                                ->label('Download Laporan Excel')
                                ->icon('heroicon-o-arrow-down-tray')
                                ->url(route('admin.import.download-laporan'))
                                ->openUrlInNewTab(),
                        ])
                        ->persistent()
                        ->send();
                } catch (\Exception $e) {
                    Notification::make()->title('Update Gagal')->body('Gagal memproses file: ' . $e->getMessage())->danger()->send();
                } finally {
                    $this->cleanupTempFile($file);
                }
            });
    }

    private function cleanupTempFile(mixed $file): void
    {
        if (is_string($file) && $file !== '') {
            try {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($file);
            } catch (\Throwable) {
                // Abaikan error hapus file sementara
            }
        }
    }

    private function resolveFilePath(mixed $file): ?string
    {
        if ($file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
            return $file->getRealPath();
        }

        if (is_string($file)) {
            $path = storage_path('app/private/' . $file);
            if (file_exists($path)) return $path;
            $path = storage_path('app/' . $file);
            if (file_exists($path)) return $path;
        }

        return null;
    }

    private function badgeHtml(string $label, string $textColor, string $bgColor): string
    {
        return '<span style="display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 0.8rem; font-weight: 600; color: ' . $textColor . '; background-color: ' . $bgColor . ';">' . $label . '</span>';
    }
}
