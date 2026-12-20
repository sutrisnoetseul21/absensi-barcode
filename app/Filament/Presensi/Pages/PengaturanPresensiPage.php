<?php

namespace App\Filament\Presensi\Pages;

use App\Models\PengaturanSekolah;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use App\Filament\Traits\HasSimplePageRoleAccess;
use Filament\Support\Exceptions\Halt;

use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;

class PengaturanPresensiPage extends Page implements HasForms
{
    use HasSimplePageRoleAccess;

    protected static function getModuleRolePrefix(): string
    {
        return 'presensi';
    }

    protected static function requiresEditorRole(): bool
    {
        return true;
    }

    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected string $view = 'filament.pages.school-settings';

    protected static ?string $navigationLabel = 'Pengaturan Presensi';

    protected static ?string $slug = 'pengaturan-presensi';

    protected static ?string $title = 'Pengaturan Presensi';

    protected static string|\UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?int $navigationSort = 9;

    public ?array $data = [];

    public function mount(): void
    {
        // Load data singleton pengaturan sekolah
        $settings = PengaturanSekolah::current();
        $data = $settings ? $settings->toArray() : [];
        $data['enable_checkout'] = $settings ? (bool)($settings->enable_checkout ?? true) : true;
        $data['enable_sholat_dhuhur'] = $settings ? (bool)($settings->enable_sholat_dhuhur ?? true) : true;
        $data['enable_sholat_jumat'] = $settings ? (bool)($settings->enable_sholat_jumat ?? false) : false;
        $data['sholat_dhuhur_start_time'] = $settings?->sholat_dhuhur_start_time
            ? substr((string) $settings->sholat_dhuhur_start_time, 0, 5)
            : null;
        $data['sholat_dhuhur_end_time'] = $settings?->sholat_dhuhur_end_time
            ? substr((string) $settings->sholat_dhuhur_end_time, 0, 5)
            : null;
        $data['sholat_dhuhur_sync_time'] = substr((string) ($settings?->sholat_dhuhur_sync_time ?? '11:00:00'), 0, 5);
        $data['enable_sholat_dhuha'] = $settings ? (bool)($settings->enable_sholat_dhuha ?? false) : false;
        $data['sholat_dhuha_days'] = $settings
            ? array_map('strval', $settings->getSholatDhuhaDaysNormalized())
            : [];
        $data['sholat_dhuha_sync_time'] = substr((string) ($settings?->sholat_dhuha_sync_time ?? '09:00:00'), 0, 5);
        $data['sholat_dhuha_start_time'] = $settings?->sholat_dhuha_start_time
            ? substr((string) $settings->sholat_dhuha_start_time, 0, 5)
            : null;
        $data['sholat_dhuha_end_time'] = $settings?->sholat_dhuha_end_time
            ? substr((string) $settings->sholat_dhuha_end_time, 0, 5)
            : null;
        $data['enable_presensi_kbm'] = $settings ? (bool)($settings->enable_presensi_kbm ?? true) : true;
        $data['enable_ekstrakurikuler'] = $settings ? (bool)($settings->enable_ekstrakurikuler ?? true) : true;

        // Load data WhatsApp Settings (Koneksi API saja)
        $wa = \App\Models\WhatsAppSetting::current();
        $data['wa_is_active'] = $wa->is_active;
        $data['wa_base_url'] = $wa->base_url;
        $data['wa_api_key'] = $wa->api_key;
        $data['wa_instance_name'] = $wa->instance_name;
        $data['wa_sender_number'] = $wa->sender_number;
        $data['wa_delay_between_messages_seconds'] = $wa->delay_between_messages_seconds;
        $data['wa_send_window_start'] = $wa->send_window_start;
        $data['wa_send_window_end'] = $wa->send_window_end;

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Waktu Kehadiran')
                    ->schema([
                        TimePicker::make('checkin_time')
                            ->label('Jam Masuk (Check-in)')
                            ->required()
                            ->seconds(false)
                            ->helperText('Jam normal siswa masuk sekolah.'),

                        TextInput::make('late_threshold_minutes')
                            ->label('Batas Toleransi Terlambat (Menit)')
                            ->numeric()
                            ->default(15)
                            ->required()
                            ->helperText('Jumlah menit toleransi setelah jam masuk.'),

                        TimePicker::make('batas_scan_datang_time')
                            ->label('Batas Jam Absen Datang (Kiosk)')
                            ->required()
                            ->seconds(false)
                            ->helperText('Maksimal jam siswa bisa absen datang lewat mesin scanner. Lewat dari ini ditolak otomatis.'),

                        Toggle::make('enable_checkout')
                            ->label('Aktifkan Presensi Pulang (Check-out)')
                            ->helperText('Jika dinonaktifkan, Kiosk Scanner dan menu presensi hanya mencatat kedatangan, dan kolom pulang disembunyikan.')
                            ->default(true)
                            ->reactive()
                            ->columnSpanFull(),

                        TimePicker::make('start_scan_out_time')
                            ->label('Jam Mulai Absen Pulang (Kiosk)')
                            ->required(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_checkout'))
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_checkout'))
                            ->seconds(false)
                            ->helperText('Mesin scanner akan menganggap tap kartu setelah jam ini sebagai absen pulang.'),

                        Toggle::make('enable_sholat_dhuhur')
                            ->label('Aktifkan Presensi Sholat Dhuhur')
                            ->helperText('Jika dinonaktifkan, menu dan halaman rekap Sholat Dhuhur akan disembunyikan dari portal siswa dan guru.')
                            ->default(true)
                            ->reactive()
                            ->columnSpanFull(),

                        Toggle::make('enable_sholat_jumat')
                            ->label('Aktifkan Presensi Sholat pada Hari Jumat')
                            ->helperText('Jika diaktifkan, presensi sholat tetap berjalan di hari Jumat (bukan hari libur otomatis). Jika dinonaktifkan (default), hari Jumat otomatis ditandai sebagai libur sholat.')
                            ->default(false)
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuhur'))
                            ->columnSpanFull(),

                        TimePicker::make('sholat_dhuhur_start_time')
                            ->label('Jam Mulai Scan Sholat Dhuhur (Opsional)')
                            ->helperText('Kosongkan jika bebas jam mulai. Contoh: 11:30 WIB.')
                            ->seconds(false)
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuhur')),

                        TimePicker::make('sholat_dhuhur_end_time')
                            ->label('Jam Akhir Scan Sholat Dhuhur (Opsional)')
                            ->helperText('Kosongkan jika bebas jam akhir. Contoh: 13:30 WIB.')
                            ->seconds(false)
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuhur')),

                        TimePicker::make('sholat_dhuhur_sync_time')
                            ->label('Jam Sinkronisasi Otomatis Sholat Dhuhur (WIB)')
                            ->helperText('Scheduler otomatis menyalin Alpa/Izin/Sakit dari presensi pagi ke Sholat Dhuhur pada jam ini di hari pelaksanaan aktif.')
                            ->seconds(false)
                            ->default('11:00')
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuhur'))
                            ->required(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuhur')),

                        Toggle::make('enable_sholat_dhuha')
                            ->label('Aktifkan Presensi Sholat Dhuha')
                            ->helperText('Jika diaktifkan, menu, halaman rekap, dan Kiosk Scanner Sholat Dhuha akan tampil sesuai hari jadwal mingguan yang dipilih.')
                            ->default(false)
                            ->reactive()
                            ->columnSpanFull(),

                        CheckboxList::make('sholat_dhuha_days')
                            ->label('Jadwal Hari Pelaksanaan Sholat Dhuha (Mingguan)')
                            ->helperText('Centang hari pelaksanaan setiap minggu (bisa 1×, 2×, dst.). Hari yang tidak dicentang tidak dihitung alpa/belum presensi.')
                            ->options(fn () => collect(PengaturanSekolah::sholatDhuhaDayOptions())
                                ->mapWithKeys(fn (string $label, int $val) => [(string) $val => $label])
                                ->all())
                            ->columns(3)
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuha'))
                            ->required(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuha'))
                            ->minItems(1)
                            ->validationMessages([
                                'required' => 'Pilih minimal 1 hari pelaksanaan Sholat Dhuha.',
                                'min'      => 'Pilih minimal 1 hari pelaksanaan Sholat Dhuha.',
                            ])
                            ->columnSpanFull(),

                        TimePicker::make('sholat_dhuha_start_time')
                            ->label('Jam Mulai Scan Sholat Dhuha (Opsional)')
                            ->helperText('Kosongkan jika bebas jam mulai. Contoh: 07:00 WIB.')
                            ->seconds(false)
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuha')),

                        TimePicker::make('sholat_dhuha_end_time')
                            ->label('Jam Akhir Scan Sholat Dhuha (Opsional)')
                            ->helperText('Kosongkan jika bebas jam akhir. Contoh: 10:00 WIB.')
                            ->seconds(false)
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuha')),

                        TimePicker::make('sholat_dhuha_sync_time')
                            ->label('Jam Sinkronisasi Otomatis Sholat Dhuha (WIB)')
                            ->helperText('Scheduler otomatis menyalin Alpa/Izin/Sakit dari presensi pagi ke Sholat Dhuha pada jam ini di hari jadwal aktif.')
                            ->seconds(false)
                            ->default('09:00')
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuha'))
                            ->required(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('enable_sholat_dhuha')),

                        Toggle::make('enable_presensi_kbm')
                            ->label('Aktifkan Rekapitulasi Presensi KBM di Portal Siswa')
                            ->helperText('Jika diaktifkan, siswa dapat melihat rekapitulasi kehadiran per mata pelajaran dari jurnal mengajar guru di aplikasi mobile. Jika dinonaktifkan, tab KBM disembunyikan.')
                            ->default(true)
                            ->columnSpanFull(),

                        Toggle::make('enable_ekstrakurikuler')
                            ->label('Aktifkan Presensi Ekstrakurikuler')
                            ->helperText('Jika dinonaktifkan, menu dan halaman Ekstrakurikuler beserta Kiosk Scanner-nya disembunyikan dari Portal Presensi, Portal Guru, dan Portal Siswa.')
                            ->default(true)
                            ->columnSpanFull(),

                        Select::make('barcode_scan_mode')
                            ->label('Mode Kios Scanner Barcode')
                            ->options([
                                'nisn' => 'Gunakan NISN (Default)',
                                'nis' => 'Gunakan NIS',
                            ])
                            ->default('nisn')
                            ->required()
                            ->helperText('Menentukan jenis barcode yang akan dipindai oleh mesin presensi.'),
                    ])->columns(2),

                Section::make('Otomatisasi Alpa')
                    ->description('Tandai Alpa secara otomatis untuk siswa yang belum absen pada jam tertentu.')
                    ->schema([
                        Toggle::make('auto_alpa_active')
                            ->label('Aktifkan Otomatisasi Alpa')
                            ->reactive()
                            ->helperText('Jika diaktifkan, sistem akan otomatis menandai alpa siswa yang belum absen hari ini (kecuali hari libur).'),

                        TimePicker::make('auto_alpa_time')
                            ->label('Jam Proses Otomatis')
                            ->seconds(false)
                            ->required(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('auto_alpa_active'))
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('auto_alpa_active'))
                            ->helperText('Sistem akan mulai mengecek pada jam ini.'),
                    ])->columns(2),

                Section::make('Koneksi API WhatsApp (Evolution API)')
                    ->schema([
                        Toggle::make('wa_is_active')
                            ->label('Aktifkan Notifikasi WhatsApp')
                            ->reactive(),
                        TextInput::make('wa_base_url')
                            ->hidden()
                            ->dehydrated(false),
                        TextInput::make('wa_api_key')
                            ->hidden()
                            ->dehydrated(false),
                        \Filament\Forms\Components\Placeholder::make('wa_env_credentials_info')
                            ->hiddenLabel()
                            ->content(new \Illuminate\Support\HtmlString('
                                <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
                                    <span class="text-base">🔒</span>
                                    <div><strong>Kredensial Terproteksi</strong></div>
                                </div>
                            '))
                            ->columnSpanFull(),
                        TextInput::make('wa_instance_name')
                            ->label('Nama Instance/Session'),
                        TextInput::make('wa_sender_number')
                            ->label('Nomor Pengirim')
                            ->disabled()
                            ->helperText('Nomor sender yang terkoneksi di Evolution API (readonly).'),
                        TextInput::make('wa_delay_between_messages_seconds')
                            ->label('Jeda antar pesan (detik)')
                            ->numeric()
                            ->default(4),
                        TimePicker::make('wa_send_window_start')
                            ->label('Jam mulai pengiriman (Send Window)'),
                        TimePicker::make('wa_send_window_end')
                            ->label('Jam batas pengiriman (Send Window)'),
                        \Filament\Schemas\Components\Actions::make([
                            \Filament\Actions\Action::make('test_connection')
                                ->label('Test Koneksi')
                                ->icon('heroicon-o-signal')
                                ->color('info')
                                ->action(function (\Filament\Schemas\Components\Utilities\Get $get, \Filament\Schemas\Components\Utilities\Set $set) {
                                    $waSetting = \App\Models\WhatsAppSetting::current();
                                    $baseUrl = $waSetting->base_url;
                                    $apiKey = $waSetting->api_key;
                                    $instanceName = $get('wa_instance_name') ?: $waSetting->instance_name;

                                    if (!$baseUrl || !$apiKey || !$instanceName) {
                                        Notification::make()
                                            ->title('Harap konfirmasi Base URL/API Key di .env dan Nama Instance terlebih dahulu.')
                                            ->danger()
                                            ->send();
                                        return;
                                    }

                                    try {
                                        $endpoint = rtrim($baseUrl, '/') . '/instance/connectionState/' . $instanceName;
                                        $response = \Illuminate\Support\Facades\Http::withHeaders([
                                            'apikey' => $apiKey
                                        ])->timeout(5)->get($endpoint);

                                        if ($response->successful()) {
                                            $data = $response->json();
                                            $state = $data['instance']['state'] ?? 'unknown';

                                            if ($state === 'open') {
                                                Notification::make()
                                                    ->title('Koneksi Berhasil! WhatsApp siap digunakan.')
                                                    ->success()
                                                    ->send();
                                            } else {
                                                Notification::make()
                                                    ->title('Instance ditemukan, tapi status: ' . strtoupper($state) . '. Silakan pastikan sudah Scan QR.')
                                                    ->warning()
                                                    ->send();
                                            }
                                        } else {
                                            $errorMsg = $response->json('message') ?? $response->body();
                                            Notification::make()
                                                ->title('Gagal terhubung (Status ' . $response->status() . ')')
                                                ->body(substr($errorMsg, 0, 100))
                                                ->danger()
                                                ->send();
                                        }
                                    } catch (\Exception $e) {
                                        Notification::make()
                                            ->title('Koneksi Error')
                                            ->body($e->getMessage())
                                            ->danger()
                                            ->send();
                                    }
                                })
                        ]),
                        \Filament\Forms\Components\Placeholder::make('evolution_api_disclaimer')
                                    ->hiddenLabel()
                                    ->content(new \Illuminate\Support\HtmlString('
                                        <div class="p-4 rounded-lg bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-400 space-y-1">
                                            <p class="font-semibold text-gray-700 dark:text-gray-300">ℹ️ Pemberitahuan Lisensi & Sanggahan (Attribution & Trademark Notice):</p>
                                            <p>• Infrastruktur gateway pengiriman pesan sistem ini didukung oleh layanan open-source <strong>Evolution API</strong> (Apache License 2.0 / Evolution Foundation).</p>
                                            <p>• <em>Disclaimer:</em> Sistem ERP ini merupakan perangkat lunak independen dan tidak berafiliasi, diawasi, atau didukung secara resmi oleh WhatsApp maupun Meta Platforms, Inc. WhatsApp® adalah merek dagang terdaftar milik Meta Platforms, Inc.</p>
                                        </div>
                                    '))
                                    ->columnSpanFull()
                            ])->columns(2),

            ])
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();

            if (isset($data['sholat_dhuha_days']) && is_array($data['sholat_dhuha_days'])) {
                $normalizedDays = [];
                foreach ($data['sholat_dhuha_days'] as $dayVal) {
                    $dayInt = (int) $dayVal;
                    if ($dayInt >= 1 && $dayInt <= 6) {
                        $normalizedDays[$dayInt] = $dayInt;
                    }
                }
                ksort($normalizedDays);
                $data['sholat_dhuha_days'] = ! empty($normalizedDays) ? array_values($normalizedDays) : null;
            }

            if (! empty($data['sholat_dhuhur_sync_time'])) {
                $dhuhurSync = (string) $data['sholat_dhuhur_sync_time'];
                $data['sholat_dhuhur_sync_time'] = strlen($dhuhurSync) === 5 ? $dhuhurSync . ':00' : $dhuhurSync;
            } else {
                $data['sholat_dhuhur_sync_time'] = '11:00:00';
            }

            if (! empty($data['sholat_dhuha_sync_time'])) {
                $syncTime = (string) $data['sholat_dhuha_sync_time'];
                $data['sholat_dhuha_sync_time'] = strlen($syncTime) === 5 ? $syncTime . ':00' : $syncTime;
            } else {
                $data['sholat_dhuha_sync_time'] = '09:00:00';
            }

            foreach (['sholat_dhuhur_start_time', 'sholat_dhuhur_end_time', 'sholat_dhuha_start_time', 'sholat_dhuha_end_time'] as $field) {
                if (! empty($data[$field])) {
                    $val = (string) $data[$field];
                    $data[$field] = strlen($val) === 5 ? $val . ':00' : $val;
                } else {
                    $data[$field] = null;
                }
            }

            if (
                $data['sholat_dhuhur_start_time']
                && $data['sholat_dhuhur_end_time']
                && substr($data['sholat_dhuhur_end_time'], 0, 5) <= substr($data['sholat_dhuhur_start_time'], 0, 5)
            ) {
                Notification::make()
                    ->title('Jam akhir scan Sholat Dhuhur harus lebih besar dari jam mulai.')
                    ->danger()
                    ->send();
                return;
            }

            if (
                $data['sholat_dhuha_start_time']
                && $data['sholat_dhuha_end_time']
                && substr($data['sholat_dhuha_end_time'], 0, 5) <= substr($data['sholat_dhuha_start_time'], 0, 5)
            ) {
                Notification::make()
                    ->title('Jam akhir scan Sholat Dhuha harus lebih besar dari jam mulai.')
                    ->danger()
                    ->send();
                return;
            }

            // Simpan PengaturanSekolah
            $settings = PengaturanSekolah::first();
            if ($settings) {
                $settings->update($data);
            } else {
                PengaturanSekolah::create($data);
            }
            \Illuminate\Support\Facades\Cache::forget('public_pengaturan_sekolah');

            // Simpan WhatsAppSetting (Koneksi API)
            $wa = \App\Models\WhatsAppSetting::current();
            $wa->update([
                'is_active' => $data['wa_is_active'] ?? false,
                'base_url' => $data['wa_base_url'] ?? null,
                'api_key' => $data['wa_api_key'] ?? null,
                'instance_name' => $data['wa_instance_name'] ?? null,
                'delay_between_messages_seconds' => $data['wa_delay_between_messages_seconds'] ?? 4,
                'send_window_start' => $data['wa_send_window_start'] ?? null,
                'send_window_end' => $data['wa_send_window_end'] ?? null,
            ]);

            Notification::make()
                ->title('Pengaturan presensi berhasil disimpan')
                ->success()
                ->send();
        } catch (Halt $exception) {
            return;
        }
    }
}
