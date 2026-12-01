<?php

namespace App\Filament\Akademik\Resources\Guru\Tables;

use App\Helpers\UsernameHelper;
use App\Models\Guru;
use App\Models\User;
use App\Services\Cbt\CbtServiceInterface;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class GuruTable
{
    public static function getPageHeaderActions(): array
    {
        return [
            Action::make('generate_barcode_masal')
                    ->label('Generate Barcode Masal')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor'))
                    ->requiresConfirmation()
                    ->modalHeading('Generate Barcode Masal Guru')
                    ->modalDescription('Sistem akan meng-generate Barcode untuk semua guru yang belum memiliki Barcode berdasarkan NIP. Jika NIP kosong, angka acak akan digunakan.')
                    ->action(function () {
                        $gurus = \App\Models\Guru::with('presensiProfile')->get();
                        $count = 0;
                        foreach ($gurus as $guru) {
                            if (!$guru->presensiProfile || empty($guru->presensiProfile->barcode_code)) {
                                $code = $guru->nip;
                                if (empty($code) || $code === '-') {
                                    $code = '2' . mt_rand(100000000, 999999999);
                                }
                                
                                $profile = $guru->presensiProfile()->firstOrCreate(
                                    ['teacher_id' => $guru->id],
                                    ['id' => (string) \Illuminate\Support\Str::uuid()]
                                );
                                
                                $profile->update(['barcode_code' => $code]);
                                $count++;
                            }
                        }
                        
                        \Filament\Notifications\Notification::make()
                            ->title('Barcode Masal Selesai')
                            ->body("Berhasil meng-generate barcode untuk {$count} guru.")
                            ->success()
                            ->send();
                    }),

                Action::make('import_guru')
                    ->label('Import Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor'))
                    ->form([
                        \Filament\Forms\Components\Placeholder::make('template_info')
                            ->label('Template Excel')
                            ->content(fn () => new \Illuminate\Support\HtmlString(
                                '<div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs">' .
                                '<span class="text-slate-700 dark:text-slate-300">Belum punya formatnya? Unduh template Excel resmi terlebih dahulu.</span>' .
                                '<a href="' . e(route('admin.guru.download-template')) . '" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold shadow-xs transition-colors">Download Template (.xlsx)</a>' .
                                '</div>'
                            )),

                        \Filament\Forms\Components\FileUpload::make('file')
                            ->label('Pilih file Excel (.xlsx)')
                            ->disk('local')
                            ->directory('imports')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'])
                            ->required()
                            ->live(),

                        \Filament\Forms\Components\Placeholder::make('preview')
                            ->label('Preview Data')
                            ->hidden(fn (\Filament\Schemas\Components\Utilities\Get $get) => empty($get('file')))
                            ->content(function (\Filament\Schemas\Components\Utilities\Get $get) {
                                $file = $get('file');
                                if (is_array($file)) {
                                    $file = array_values($file)[0] ?? null;
                                }
                                if (!$file) return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">File belum diunggah secara sempurna.</p>');

                                if ($file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
                                    $filePath = $file->getRealPath();
                                } else {
                                    $filePath = storage_path('app/private/' . $file);
                                    if (!file_exists($filePath)) {
                                        $filePath = storage_path('app/' . $file);
                                    }
                                }

                                if (!file_exists($filePath)) {
                                    return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">Mencari file...</p>');
                                }

                                try {
                                    $data = \Maatwebsite\Excel\Facades\Excel::toArray(new \stdClass, $filePath);
                                    if (empty($data[0])) {
                                        return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">File kosong.</p>');
                                    }

                                    $sheet = $data[0];
                                    $headers = $sheet[0] ?? [];
                                    
                                    // Validasi kecocokan header
                                    if (empty($headers) || strtolower(trim((string)($headers[0] ?? ''))) !== 'nama guru') {
                                        return new \Illuminate\Support\HtmlString('<p style="color: #b91c1c; font-weight: 600; padding: 10px; background-color: #fee2e2; border: 1px solid #fca5a5; border-radius: 6px;">⚠️ Berkas yang diunggah bukan template Guru yang valid. Silakan unduh template yang sesuai.</p>');
                                    }

                                    $allRows = array_slice($sheet, 1);

                                    if (empty($headers)) return '';

                                    // Filter baris kosong (di mana nama guru kosong)
                                    $rows = [];
                                    foreach ($allRows as $row) {
                                        $name = trim((string) ($row[0] ?? ''));
                                        if ($name !== '') {
                                            $rows[] = $row;
                                        }
                                    }

                                    if (empty($rows)) {
                                        return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">Tidak ada baris data guru yang terisi.</p>');
                                    }

                                    // Ambil semua NIP untuk validasi duplikat
                                    $existingNips = \App\Models\Guru::whereNotNull('nip')->pluck('name', 'nip')->toArray();

                                    $html = '<div style="overflow-x: auto; overflow-y: auto; max-height: 250px; width: 100%; margin-top: 10px; margin-bottom: 10px; border: 1px solid #e5e7eb; border-radius: 8px;">';
                                    $html .= '<table style="display: table; width: 100%; border-collapse: collapse; font-size: 0.875rem; text-align: left;">';
                                    
                                    // Header
                                    $html .= '<thead style="display: table-header-group; background-color: #f3f4f6; position: sticky; top: 0; z-index: 10;">';
                                    $html .= '<tr style="display: table-row;">';
                                    foreach ($headers as $th) {
                                        $html .= '<th style="display: table-cell; padding: 10px 12px; font-weight: 600; color: #374151; border-bottom: 2px solid #e5e7eb; border-right: 1px solid #e5e7eb; background-color: #f3f4f6;">' . htmlspecialchars((string) $th ?? '') . '</th>';
                                    }
                                    $html .= '</tr></thead>';
                                    $headerMap = [];
                                    foreach ($headers as $colIdx => $th) {
                                        $h = strtolower(trim((string) $th));
                                        if (str_contains($h, 'nama') && !isset($headerMap['name'])) {
                                            $headerMap['name'] = $colIdx;
                                        } elseif ((str_contains($h, 'kelamin') || str_contains($h, 'jk')) && !isset($headerMap['jenis_kelamin'])) {
                                            $headerMap['jenis_kelamin'] = $colIdx;
                                        } elseif (str_contains($h, 'nip') && !isset($headerMap['nip'])) {
                                            $headerMap['nip'] = $colIdx;
                                        } elseif ((str_contains($h, 'hp') || str_contains($h, 'wa') || str_contains($h, 'telepon')) && !isset($headerMap['no_hp'])) {
                                            $headerMap['no_hp'] = $colIdx;
                                        } elseif (str_contains($h, 'email') && !isset($headerMap['email'])) {
                                            $headerMap['email'] = $colIdx;
                                        } elseif (str_contains($h, 'pass') && !isset($headerMap['password'])) {
                                            $headerMap['password'] = $colIdx;
                                        } elseif ((str_contains($h, 'facebook') || str_contains($h, 'fb')) && !isset($headerMap['facebook_url'])) {
                                            $headerMap['facebook_url'] = $colIdx;
                                        } elseif ((str_contains($h, 'instagram') || str_contains($h, 'ig')) && !isset($headerMap['instagram_url'])) {
                                            $headerMap['instagram_url'] = $colIdx;
                                        } elseif (str_contains($h, 'microsite') && !isset($headerMap['microsite_url'])) {
                                            $headerMap['microsite_url'] = $colIdx;
                                        }
                                    }

                                    // Body
                                    $html .= '<tbody style="display: table-row-group; background-color: #ffffff;">';
                                    foreach ($rows as $row) {
                                        $html .= '<tr style="display: table-row; border-bottom: 1px solid #e5e7eb;">';
                                        
                                        $nameVal = trim((string) ($row[$headerMap['name'] ?? 0] ?? ''));

                                        foreach ($headers as $colIdx => $th) {
                                            $cellVal = trim((string) ($row[$colIdx] ?? ''));

                                            if ($colIdx === ($headerMap['name'] ?? 0)) {
                                                // Nama Guru
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; color: #4b5563; border-right: 1px solid #e5e7eb; font-weight: 500;">' . htmlspecialchars($nameVal) . '</td>';
                                            } elseif (isset($headerMap['jenis_kelamin']) && $colIdx === $headerMap['jenis_kelamin']) {
                                                // Jenis Kelamin
                                                $jkBadge = preg_match('/^p/i', $cellVal) ? '<span style="color: #ec4899; font-weight: 500;">Perempuan (P)</span>' : (preg_match('/^l/i', $cellVal) ? '<span style="color: #2563eb; font-weight: 500;">Laki-laki (L)</span>' : ($cellVal !== '' ? htmlspecialchars($cellVal) : '<span style="color: #9ca3af;">—</span>'));
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; border-right: 1px solid #e5e7eb;">' . $jkBadge . '</td>';
                                            } elseif (isset($headerMap['nip']) && $colIdx === $headerMap['nip']) {
                                                // NIP
                                                $nipVal = preg_replace('/\D/', '', $cellVal);
                                                $nipHtml = '';
                                                if ($nipVal !== '' && $nipVal !== '-') {
                                                    if (isset($existingNips[$nipVal])) {
                                                        $dbName = $existingNips[$nipVal];
                                                        if (strtolower($dbName) !== strtolower($nameVal)) {
                                                            $nipHtml = '<span style="display: inline-block; color: #b91c1c; background-color: #fee2e2; border: 1px solid #fca5a5; padding: 2px 8px; border-radius: 4px; font-weight: 600; font-size: 0.75rem;" title="NIP ini sudah terdaftar untuk guru: ' . htmlspecialchars($dbName) . '">⚠️ ' . htmlspecialchars($nipVal) . ' (Milik: ' . htmlspecialchars($dbName) . ')</span>';
                                                        } else {
                                                            $nipHtml = '<span style="color: #4b5563;">✓ ' . htmlspecialchars($nipVal) . ' (Update)</span>';
                                                        }
                                                    } else {
                                                        $nipHtml = '<span style="color: #10b981; font-weight: 500;">✓ ' . htmlspecialchars($nipVal) . '</span>';
                                                    }
                                                } else {
                                                    $nipHtml = '<span style="color: #9ca3af;">—</span>';
                                                }
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; border-right: 1px solid #e5e7eb;">' . $nipHtml . '</td>';
                                            } elseif (isset($headerMap['no_hp']) && $colIdx === $headerMap['no_hp']) {
                                                // No HP
                                                $noHpHtml = $cellVal !== '' ? htmlspecialchars($cellVal) : '<span style="color: #9ca3af;">—</span>';
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; border-right: 1px solid #e5e7eb;">' . $noHpHtml . '</td>';
                                            } elseif (isset($headerMap['email']) && $colIdx === $headerMap['email']) {
                                                // Email
                                                $emailHtml = $cellVal !== '' ? htmlspecialchars($cellVal) : '<span style="color: #6b7280; font-style: italic;">Auto-generate</span>';
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; border-right: 1px solid #e5e7eb;">' . $emailHtml . '</td>';
                                            } elseif (isset($headerMap['password']) && $colIdx === $headerMap['password']) {
                                                // Password
                                                $passHtml = htmlspecialchars($cellVal === '' ? 'password (default)' : $cellVal);
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; color: #6b7280; border-right: 1px solid #e5e7eb;">' . $passHtml . '</td>';
                                            } elseif (isset($headerMap['facebook_url']) && $colIdx === $headerMap['facebook_url']) {
                                                // Link Facebook
                                                $linkHtml = $cellVal !== '' ? '<span style="color: #2563eb; font-size: 0.8rem;">' . htmlspecialchars(\Illuminate\Support\Str::limit($cellVal, 25)) . '</span>' : '<span style="color: #9ca3af;">—</span>';
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; border-right: 1px solid #e5e7eb;">' . $linkHtml . '</td>';
                                            } elseif (isset($headerMap['instagram_url']) && $colIdx === $headerMap['instagram_url']) {
                                                // Link Instagram
                                                $linkHtml = $cellVal !== '' ? '<span style="color: #db2777; font-size: 0.8rem;">' . htmlspecialchars(\Illuminate\Support\Str::limit($cellVal, 25)) . '</span>' : '<span style="color: #9ca3af;">—</span>';
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; border-right: 1px solid #e5e7eb;">' . $linkHtml . '</td>';
                                            } elseif (isset($headerMap['microsite_url']) && $colIdx === $headerMap['microsite_url']) {
                                                // Link Microsite
                                                $linkHtml = $cellVal !== '' ? '<span style="color: #059669; font-size: 0.8rem;">' . htmlspecialchars(\Illuminate\Support\Str::limit($cellVal, 25)) . '</span>' : '<span style="color: #9ca3af;">—</span>';
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; border-right: 1px solid #e5e7eb;">' . $linkHtml . '</td>';
                                            } else {
                                                $html .= '<td style="display: table-cell; padding: 10px 12px; border-right: 1px solid #e5e7eb;">' . htmlspecialchars($cellVal ?: '—') . '</td>';
                                            }
                                        }

                                        $html .= '</tr>';
                                    }
                                    $html .= '</tbody></table></div>';
                                    $html .= '<p style="font-size: 0.75rem; color: #6b7280; margin-top: 4px;">* Menampilkan seluruh data guru yang terisi pada Excel.</p>';

                                    return new \Illuminate\Support\HtmlString($html);
                                } catch (\Exception $e) {
                                    return new \Illuminate\Support\HtmlString('<p class="text-sm text-red-500">Gagal membaca file: ' . $e->getMessage() . '</p>');
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        $filePath = storage_path('app/private/' . $data['file']);
                        if (!file_exists($filePath)) {
                            $filePath = storage_path('app/' . $data['file']);
                        }

                        // Validasi konflik NIP sebelum import
                        try {
                            $parsedData = \Maatwebsite\Excel\Facades\Excel::toArray(new \stdClass, $filePath);
                            if (!empty($parsedData[0])) {
                                $sheet = $parsedData[0];
                                $headers = $sheet[0] ?? [];

                                // Validasi kecocokan header
                                if (empty($headers) || strtolower(trim((string)($headers[0] ?? ''))) !== 'nama guru') {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Import Gagal')
                                        ->body('Format berkas tidak sesuai. Silakan gunakan template Guru yang diunduh dari menu Guru.')
                                        ->danger()
                                        ->persistent()
                                        ->send();
                                    return;
                                }

                                $headerMap = [];
                                foreach ($headers as $colIdx => $th) {
                                    $h = strtolower(trim((string) $th));
                                    if (str_contains($h, 'nama') && !isset($headerMap['name'])) {
                                        $headerMap['name'] = $colIdx;
                                    } elseif (str_contains($h, 'nip') && !isset($headerMap['nip'])) {
                                        $headerMap['nip'] = $colIdx;
                                    }
                                }
                                $nameColIdx = $headerMap['name'] ?? 0;
                                $nipColIdx  = $headerMap['nip'] ?? 1;

                                $rows = array_slice($sheet, 1);
                                
                                $existingNips = \App\Models\Guru::whereNotNull('nip')->pluck('name', 'nip')->toArray();
                                
                                $conflicts = [];
                                foreach ($rows as $row) {
                                    $nameVal = trim((string) ($row[$nameColIdx] ?? ''));
                                    if ($nameVal === '') continue;

                                    $rawNipVal = $row[$nipColIdx] ?? '';
                                    $nipVal = preg_replace('/\D/', '', trim((string) $rawNipVal));
                                    if ($nipVal !== '' && $nipVal !== '-') {
                                        if (isset($existingNips[$nipVal])) {
                                            $dbName = $existingNips[$nipVal];
                                            if (strtolower($dbName) !== strtolower($nameVal)) {
                                                $conflicts[] = "NIP **{$nipVal}** terdaftar sebagai **{$dbName}** (Excel: **{$nameVal}**)";
                                            }
                                        }
                                    }
                                }
                                
                                if (!empty($conflicts)) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Import Gagal')
                                        ->body('Terdapat konflik NIP di file Excel:<br/>' . implode('<br/>', $conflicts))
                                        ->danger()
                                        ->persistent()
                                        ->send();
                                    return;
                                }
                            }
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Import Gagal')
                                ->body('Gagal membaca file Excel untuk validasi NIP.')
                                ->danger()
                                ->send();
                            return;
                        }

                        \Maatwebsite\Excel\Facades\Excel::import(new \App\Imports\GuruImport, $filePath);
                        \App\Models\KelompokGuruWali::syncAllTeachers();

                        \Filament\Notifications\Notification::make()
                            ->title('Import berhasil')
                            ->success()
                            ->send();
                    }),
        ];
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->circular()
                    ->disk('public')
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->name) . '&background=6366f1&color=ffffff'),

                TextColumn::make('name')
                    ->label('Nama Guru')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('mataPelajarans.nama_mapel')
                    ->label('Mata Pelajaran')
                    ->badge()
                    ->color('info')
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->placeholder('Belum diatur'),

                TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable()
                    ->default('—'),

                TextColumn::make('no_hp')
                    ->label('No. HP')
                    ->searchable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('presensiProfile.barcode_code')
                    ->label('Barcode')
                    ->searchable()
                    ->default('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('user.email')
                    ->label('Email Login')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Email disalin')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('microsite_url')
                    ->label('Microsite')
                    ->icon('heroicon-o-globe-alt')
                    ->url(fn ($record) => $record->microsite_url, shouldOpenInNewTab: true)
                    ->formatStateUsing(fn ($state) => $state ? 'Buka Link' : '—')
                    ->color(fn ($state) => $state ? 'primary' : 'gray')
                    ->toggleable(),

                IconColumn::make('user.must_change_password')
                    ->label('Ganti Password?')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('warning')
                    ->falseColor('success'),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('mata_pelajaran_id')
                    ->label('Filter Mata Pelajaran')
                    ->relationship('mataPelajarans', 'nama_mapel')
                    ->searchable()
                    ->preload(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('assign_pembelajaran_guru')
                    ->label('Kelas Mengajar')
                    ->icon('heroicon-o-book-open')
                    ->color('primary')
                    ->iconButton()
                    ->tooltip('Kelas Mengajar')
                    ->modalHeading(fn (Guru $record): string => "Atur Kelas Mengajar — {$record->name}")
                    ->modalDescription('Pilih mata pelajaran dan centang kelas yang diajar pada Tahun Ajaran aktif (langsung mengisi Pembelajaran kelas).')
                    ->modalWidth('lg')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor'))
                    ->form(function (Guru $record): array {
                        $mapelData = \App\Models\Pengajaran::mapelOptionsForTeacher($record);
                        $activeYearId = \App\Models\PengaturanSekolah::current()?->academic_year_id_active
                            ?? \App\Models\TahunAjaran::where('status', 'aktif')->value('id');

                        return [
                            \Filament\Forms\Components\Select::make('mata_pelajaran_id')
                                ->label('Mata Pelajaran')
                                ->options($mapelData['options'])
                                ->default($mapelData['defaultId'])
                                ->searchable()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, \Filament\Schemas\Components\Utilities\Set $set) use ($record, $activeYearId) {
                                    if (!$state || !$activeYearId) {
                                        $set('class_ids', []);
                                        return;
                                    }
                                    $set('class_ids', \App\Models\Pengajaran::assignedClassIdsForTeacherMapel($record->id, (int) $state, $activeYearId));
                                }),

                            \Filament\Forms\Components\CheckboxList::make('class_ids')
                                ->label('Kelas yang Diajar')
                                ->options(\App\Models\Kelas::orderBy('grade_level')->orderBy('name')->pluck('name', 'id')->toArray())
                                ->default(function () use ($record, $mapelData, $activeYearId) {
                                    if (!$mapelData['defaultId'] || !$activeYearId) {
                                        return [];
                                    }
                                    return \App\Models\Pengajaran::assignedClassIdsForTeacherMapel($record->id, (int) $mapelData['defaultId'], $activeYearId);
                                })
                                ->columns(3)
                                ->bulkToggleable(),
                        ];
                    })
                    ->action(function (Guru $record, array $data): void {
                        $activeYearId = \App\Models\PengaturanSekolah::current()?->academic_year_id_active
                            ?? \App\Models\TahunAjaran::where('status', 'aktif')->value('id');

                        if (!$activeYearId) {
                            Notification::make()->title('Gagal')->body('Tidak ada tahun ajaran aktif.')->danger()->send();
                            return;
                        }

                        \App\Models\Pengajaran::syncClassesForTeacher(
                            $record->id,
                            (int) $data['mata_pelajaran_id'],
                            $data['class_ids'] ?? [],
                            $activeYearId
                        );

                        Notification::make()
                            ->title('Pembelajaran guru tersimpan')
                            ->body("Kelas mengajar untuk {$record->name} berhasil diperbarui.")
                            ->success()
                            ->send();
                    }),

                ViewAction::make()
                    ->iconButton()
                    ->tooltip('Lihat Detail'),
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Edit Guru')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor')),

                // Blokir hapus jika guru masih menjadi wali kelas
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Hapus Guru')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor'))
                    ->before(function (Guru $record, DeleteAction $action) {
                        if ($record->kelasAjarans()->exists()) {
                            Notification::make()
                                ->title('Tidak Bisa Dihapus')
                                ->body('Guru ini masih bertugas sebagai Wali Kelas. Lepaskan penugasannya sebagai wali kelas terlebih dahulu.')
                                ->danger()
                                ->send();
                            $action->cancel();
                        }
                    }),
                // Custom Action: Reset Password
                Action::make('resetPassword')
                    ->label('Reset Password')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->iconButton()
                    ->tooltip('Reset Password')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor'))
                    ->form([
                        TextInput::make('password')
                            ->label('Password Baru')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(6)
                            ->same('password_confirmation')
                            ->helperText('Minimal 6 karakter. Guru dapat langsung login tanpa diarahkan ke halaman ganti password.'),
                        TextInput::make('password_confirmation')
                            ->label('Konfirmasi Password Baru')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(6),
                    ])
                    ->modalHeading(fn (Guru $record): string => "Reset Password Guru: {$record->name}")
                    ->modalSubmitActionLabel('Simpan Password')
                    ->action(function (Guru $record, array $data): void {
                        $newPassword = $data['password'];

                        $user = $record->user;
                        if (!$user) {
                            $email = UsernameHelper::generateForGuru($record->name, $record->nip) . '@' . config('school.email_domain');
                            $user = User::firstOrCreate(
                                ['email' => $email],
                                [
                                    'name'                 => $record->name,
                                    'password'             => $newPassword,
                                    'must_change_password' => false,
                                    'teacher_id'           => $record->id,
                                ]
                            );
                            if (!$user->hasRole('wali_kelas')) {
                                $user->assignRole('wali_kelas');
                            }
                            $record->update(['user_id' => $user->id]);
                        } else {
                            $user->update([
                                'password'             => $newPassword,
                                'must_change_password' => false,
                            ]);
                        }

                        Notification::make()
                            ->title('Password berhasil diperbarui')
                            ->body("Password untuk guru **{$record->name}** ({$user->email}) berhasil diubah dan langsung aktif untuk login.")
                            ->success()
                            ->send();
                    }),
                
                // Custom Action: Generate Barcode
                Action::make('generateBarcode')
                    ->label(fn (Guru $record) => $record->presensiProfile && $record->presensiProfile->barcode_code ? 'Regenerate Barcode' : 'Generate Barcode')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->iconButton()
                    ->tooltip(fn (Guru $record) => $record->presensiProfile && $record->presensiProfile->barcode_code ? 'Regenerate Barcode' : 'Generate Barcode')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor'))
                    ->requiresConfirmation()
                    ->modalHeading('Generate Barcode Guru')
                    ->modalDescription(fn (Guru $record): string => "Sistem akan meng-generate Barcode berdasarkan NIP. Jika NIP kosong, angka acak akan digunakan.")
                    ->action(function (Guru $record): void {
                        $code = $record->nip;
                        if (empty($code) || $code === '-') {
                            // Generate random 10 digit string starting with 2 for teachers
                            $code = '2' . mt_rand(100000000, 999999999);
                        }
                        
                        $profile = $record->presensiProfile()->firstOrCreate(
                            ['teacher_id' => $record->id],
                            ['id' => (string) Str::uuid()]
                        );
                        
                        $profile->update(['barcode_code' => $code]);
                        
                        Notification::make()
                            ->title('Barcode berhasil di-generate')
                            ->body("Barcode: **{$code}**")
                            ->success()
                            ->send();
                    }),

                RestoreAction::make()
                    ->iconButton()
                    ->tooltip('Pulihkan Guru')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor')),

                // ─── CBT: Reset Password ke Default ───────────────────────
                Action::make('cbt_reset_password')
                    ->label('Reset Password CBT')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->iconButton()
                    ->tooltip('Reset Password CBT')
                    ->requiresConfirmation()
                    ->modalHeading('Reset Password CBT Guru')
                    ->modalDescription(fn (Guru $record): string => implode(PHP_EOL, [
                        'Password guru di ZenCBT akan direset ke format default:',
                        '• Punya NIP  : NIP@03 (contoh: ' . ($record->nip ? trim($record->nip) . '@03' : 'NIP@03') . ')',
                        '• Tanpa NIP  : Nama tanpa spasi (contoh: ' . str_replace(' ', '', $record->name) . ')',
                    ]))
                    ->visible(fn () => \Filament\Facades\Filament::getCurrentPanel()?->getId() !== 'akademik' && (auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor')))
                    ->action(function (Guru $record): void {
                        try {
                            $result = app(CbtServiceInterface::class)->resetTeacherPassword($record->id);
                            Notification::make()
                                ->title('Password CBT Direset')
                                ->body('Password guru ' . $record->name . ' berhasil direset ke format default.')
                                ->success()->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal Reset Password CBT')
                                ->body($e->getMessage())
                                ->danger()->send();
                        }
                    }),

                // ─── CBT: Set Password Manual ─────────────────────────────
                Action::make('cbt_set_password')
                    ->label('Set Password CBT')
                    ->icon('heroicon-o-pencil-square')
                    ->color('info')
                    ->iconButton()
                    ->tooltip('Set Password CBT')
                    ->fillForm(fn (Guru $record) => ['email_info' => $record->user?->email ?? '-'])
                    ->form([
                        TextInput::make('email_info')
                            ->label('Email Guru di ZenCBT')
                            ->readOnly()
                            ->helperText('Email ini digunakan sebagai identifier akun guru di ZenCBT.'),
                        TextInput::make('password')
                            ->label('Password Baru')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(6)
                            ->helperText('Minimal 6 karakter. Guru akan login menggunakan password ini.'),
                        TextInput::make('password_confirmation')
                            ->label('Konfirmasi Password')
                            ->password()
                            ->revealable()
                            ->required()
                            ->same('password'),
                    ])
                    ->visible(fn () => \Filament\Facades\Filament::getCurrentPanel()?->getId() !== 'akademik' && (auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor')))
                    ->action(function (Guru $record, array $data): void {
                        try {
                            app(CbtServiceInterface::class)->updateTeacherPassword($record->id, $data['password']);
                            Notification::make()
                                ->title('Password CBT Diperbarui')
                                ->body('Password CBT guru ' . $record->name . ' berhasil diubah.')
                                ->success()->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal Update Password CBT')
                                ->body($e->getMessage())
                                ->danger()->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor')),
                    RestoreBulkAction::make()
                        ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_akademik_editor') || auth()->user()?->hasRole('admin_master_editor')),
                ]),
            ])
            ->defaultSort('name');
    }
}
