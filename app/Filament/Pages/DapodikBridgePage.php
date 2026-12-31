<?php

namespace App\Filament\Pages;

use App\Models\DapodikMissingStudent;
use App\Models\DapodikNisnConflict;
use App\Models\DapodikPendingChange;
use App\Models\DapodikSyncLog;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Services\DapodikBridge\DapodikBridgeAuthService;
use App\Services\DapodikBridge\DapodikConflictResolverService;
use App\Services\DapodikBridge\DapodikReviewActionService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * @property \Filament\Schemas\Schema $form
 */
class DapodikBridgePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected string $view = 'filament.pages.dapodik-bridge';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Sinkron Dapodik Bridge';

    protected static ?string $slug = 'dapodik-bridge';

    protected static ?string $title = 'Integrasi Dapodik Bridge';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan Sistem';

    public ?array $data = [];

    public string $activeTab = 'config';

    public string $changeCategoryFilter = 'all';

    public string $missingFilter = 'all';

    /** @var array<int, string> */
    public array $selectedChangeIds = [];

    /** @var array<int, string> */
    public array $selectedMissingIds = [];

    /**
     * Hanya Super Admin yang bisa mengakses halaman Dapodik Bridge.
     */
    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->isSuperAdmin() ?? false;
    }

    private function currentUserId(): ?string
    {
        $id = Auth::id();

        return $id !== null ? (string) $id : null;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = DapodikNisnConflict::pending()->count()
                + DapodikPendingChange::pending()->count()
                + DapodikMissingStudent::pending()->count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function mount(): void
    {
        $this->fillFormFromSettings();
    }

    private function fillFormFromSettings(): void
    {
        $settings = PengaturanSekolah::first();

        $this->form->fill([
            'dapodik_bridge_enabled' => (bool) ($settings?->dapodik_bridge_enabled ?? false),
            'url_portal'             => rtrim((string) config('app.url'), '/'),
            'school_npsn'            => (string) ($settings?->school_npsn ?? ''),
            'dapodik_bridge_key'     => (string) ($settings?->dapodik_bridge_key ?? ''),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateBridgeKey')
                ->label('Generate / Regenerate Bridge Key')
                ->icon('heroicon-o-key')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Generate Bridge Key Baru?')
                ->modalDescription('Bridge Key baru akan dibuat dan langsung disimpan terenkripsi. Jika sebelumnya sudah ada Bridge Key, key lama tidak lagi berlaku di aplikasi Windows Bridge Client.')
                ->modalSubmitActionLabel('Ya, Generate Key Baru')
                ->action(function (): void {
                    $settings = PengaturanSekolah::first();
                    if (! $settings) {
                        Notification::make()
                            ->title('Pengaturan Sekolah belum ada')
                            ->body('Silakan lengkapi Pengaturan Sekolah terlebih dahulu.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $newKey = app(DapodikBridgeAuthService::class)->generateKey();
                    $settings->update([
                        'dapodik_bridge_key' => $newKey,
                    ]);

                    $this->fillFormFromSettings();

                    Notification::make()
                        ->title('Bridge Key baru berhasil dibuat')
                        ->body("Key baru: {$newKey} — silakan salin ke aplikasi Windows Bridge Client.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konfigurasi Koneksi 4 Kunci (Windows Bridge Client)')
                    ->description('Salin URL Web Portal, NPSN Sekolah, dan Bridge Key ke aplikasi Windows Bridge Client (.exe). Token WebService Dapodik diisi langsung di aplikasi Windows.')
                    ->schema([
                        Toggle::make('dapodik_bridge_enabled')
                            ->label('Aktifkan API Dapodik Bridge')
                            ->helperText('Jika nonaktif, semua request dari aplikasi Windows Bridge Client akan ditolak (HTTP 503).'),

                        TextInput::make('url_portal')
                            ->label('1. URL Web Portal Sekolah')
                            ->disabled()
                            ->dehydrated(false)
                            ->suffixAction($this->makeSafeCopyAction('copyUrlPortal', 'URL Portal disalin'))
                            ->helperText('Tempelkan URL ini pada kolom URL Web Portal di aplikasi Windows Bridge Client.'),

                        TextInput::make('school_npsn')
                            ->label('2. NPSN Sekolah')
                            ->disabled()
                            ->dehydrated(false)
                            ->suffixAction($this->makeSafeCopyAction('copySchoolNpsn', 'NPSN disalin'))
                            ->placeholder('Belum diisi — atur di menu Pengaturan Sekolah')
                            ->helperText('Diambil otomatis dari Pengaturan Sekolah (school_npsn).'),

                        TextInput::make('dapodik_bridge_key')
                            ->label('3. Bridge Key (HMAC-SHA256 Secret)')
                            ->password()
                            ->revealable()
                            ->suffixAction($this->makeSafeCopyAction('copyBridgeKey', 'Bridge Key disalin'))
                            ->maxLength(120)
                            ->placeholder('Klik tombol "Generate / Regenerate Bridge Key" di kanan atas')
                            ->helperText('Disimpan terenkripsi di database. Jangan bagikan key ini ke pihak luar sekolah.'),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    private function makeSafeCopyAction(string $name, string $message): Action
    {
        $messageJs = \Illuminate\Support\Js::from($message);

        return Action::make($name)
            ->label('Salin')
            ->icon('heroicon-o-clipboard-document')
            ->color('gray')
            ->alpineClickHandler(<<<JS
                const input = \$el.closest('.fi-input-wrp')?.querySelector('input');
                const val = input ? input.value : '';
                if (val) {
                    if (window.navigator.clipboard && window.isSecureContext) {
                        window.navigator.clipboard.writeText(val);
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = val;
                        ta.style.position = 'fixed';
                        ta.style.left = '-9999px';
                        document.body.appendChild(ta);
                        ta.focus();
                        ta.select();
                        document.execCommand('copy');
                        document.body.removeChild(ta);
                    }
                    \$tooltip({$messageJs}, { theme: \$store.theme, timeout: 2000 });
                }
            JS);
    }

    public function save(): void
    {
        try {
            $state = $this->form->getState();
            $settings = PengaturanSekolah::first();

            if (! $settings) {
                Notification::make()
                    ->title('Pengaturan Sekolah belum ada')
                    ->body('Silakan isi data dasar di menu Pengaturan Sekolah terlebih dahulu.')
                    ->danger()
                    ->send();

                return;
            }

            $updates = [
                'dapodik_bridge_enabled' => (bool) ($state['dapodik_bridge_enabled'] ?? false),
            ];

            $incomingKey = trim((string) ($state['dapodik_bridge_key'] ?? ''));
            if ($incomingKey !== '') {
                $updates['dapodik_bridge_key'] = $incomingKey;
            }

            $settings->update($updates);
            $this->fillFormFromSettings();

            Notification::make()
                ->title('Pengaturan Dapodik Bridge berhasil disimpan')
                ->success()
                ->send();
        } catch (Halt) {
            return;
        }
    }

    // ─── Tab 2: Review Perubahan & Reaktivasi ─────────────────────────────────

    public function setChangeCategory(string $category): void
    {
        if (! array_key_exists($category, DapodikReviewActionService::CATEGORIES)) {
            $category = 'all';
        }
        $this->changeCategoryFilter = $category;
        $this->selectedChangeIds = [];
    }

    public function approveChange(string $changeId): void
    {
        $change = DapodikPendingChange::find($changeId);
        if (! $change) {
            return;
        }

        try {
            app(DapodikReviewActionService::class)->approvePendingChange(
                $change,
                $this->currentUserId(),
                $this->changeCategoryFilter
            );
            Notification::make()->title('Perubahan disetujui & diterapkan')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal menerapkan perubahan')->body($e->getMessage())->danger()->send();
        }
    }

    public function rejectChange(string $changeId): void
    {
        $change = DapodikPendingChange::find($changeId);
        if (! $change) {
            return;
        }

        app(DapodikReviewActionService::class)->rejectPendingChange(
            $change,
            $this->currentUserId(),
            $this->changeCategoryFilter
        );
        Notification::make()->title('Perubahan ditolak (data ERP dipertahankan)')->success()->send();
    }

    public function approveFilteredCategory(): void
    {
        $cat = $this->changeCategoryFilter;
        $label = DapodikReviewActionService::CATEGORIES[$cat]['label'] ?? 'Semua';
        $count = app(DapodikReviewActionService::class)->approveCategory($cat, $this->currentUserId());
        $this->selectedChangeIds = [];

        Notification::make()
            ->title("{$count} item kategori \"{$label}\" berhasil disetujui")
            ->success()
            ->send();
    }

    public function rejectFilteredCategory(): void
    {
        $cat = $this->changeCategoryFilter;
        $label = DapodikReviewActionService::CATEGORIES[$cat]['label'] ?? 'Semua';
        $count = app(DapodikReviewActionService::class)->rejectCategory($cat, $this->currentUserId());
        $this->selectedChangeIds = [];

        Notification::make()
            ->title("{$count} item kategori \"{$label}\" ditolak (data ERP dipertahankan)")
            ->success()
            ->send();
    }

    public function approveAllFieldUpdates(): void
    {
        $count = app(DapodikReviewActionService::class)->approveAllPendingFieldUpdates($this->currentUserId());
        $this->selectedChangeIds = [];
        Notification::make()
            ->title("{$count} perubahan biodata berhasil disetujui")
            ->success()
            ->send();
    }

    public function rejectAllFieldUpdates(): void
    {
        $count = app(DapodikReviewActionService::class)->rejectAllPendingFieldUpdates($this->currentUserId());
        $this->selectedChangeIds = [];
        Notification::make()
            ->title("{$count} perubahan biodata ditolak (data ERP dipertahankan)")
            ->success()
            ->send();
    }

    public function toggleSelectAllChanges(): void
    {
        $visibleIds = $this->pendingChanges->pluck('id')->all();
        $this->selectedChangeIds = count($this->selectedChangeIds) === count($visibleIds)
            ? []
            : $visibleIds;
    }

    public function approveSelectedChanges(): void
    {
        if (empty($this->selectedChangeIds)) {
            return;
        }
        $count = app(DapodikReviewActionService::class)->approveSelectedPendingChanges(
            $this->selectedChangeIds,
            $this->currentUserId(),
            $this->changeCategoryFilter
        );
        $this->selectedChangeIds = [];
        Notification::make()->title("{$count} perubahan terpilih disetujui")->success()->send();
    }

    public function rejectSelectedChanges(): void
    {
        if (empty($this->selectedChangeIds)) {
            return;
        }
        $count = app(DapodikReviewActionService::class)->rejectSelectedPendingChanges(
            $this->selectedChangeIds,
            $this->currentUserId(),
            $this->changeCategoryFilter
        );
        $this->selectedChangeIds = [];
        Notification::make()->title("{$count} perubahan terpilih ditolak")->success()->send();
    }

    // ─── Tab 3: Siswa Tidak di Dapodik (Lulus / Mutasi) ───────────────────────

    public function setMissingFilter(string $filter): void
    {
        if (! in_array($filter, ['all', 'graduate', 'mutate'], true)) {
            $filter = 'all';
        }
        $this->missingFilter = $filter;
        $this->selectedMissingIds = [];
    }

    public function graduateFilteredMissing(): void
    {
        $count = app(DapodikReviewActionService::class)->graduateAllMissing($this->missingFilter, $this->currentUserId());
        $this->selectedMissingIds = [];
        Notification::make()->title("{$count} siswa berhasil diluluskan")->success()->send();
    }

    public function mutateFilteredMissing(): void
    {
        $count = app(DapodikReviewActionService::class)->mutateAllMissing($this->missingFilter, $this->currentUserId());
        $this->selectedMissingIds = [];
        Notification::make()->title("{$count} siswa berhasil ditandai Mutasi Keluar")->success()->send();
    }

    public function ignoreFilteredMissing(): void
    {
        $count = app(DapodikReviewActionService::class)->ignoreAllMissing($this->missingFilter, $this->currentUserId());
        $this->selectedMissingIds = [];
        Notification::make()->title("{$count} siswa diabaikan (tetap aktif)")->success()->send();
    }

    public function graduateMissing(string $missingId): void
    {
        $missing = DapodikMissingStudent::find($missingId);
        if (! $missing) {
            return;
        }

        try {
            app(DapodikReviewActionService::class)->graduateMissingStudent($missing, $this->currentUserId());
            Notification::make()->title('Siswa berhasil diluluskan')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal meluluskan siswa')->body($e->getMessage())->danger()->send();
        }
    }

    public function mutateMissing(string $missingId): void
    {
        $missing = DapodikMissingStudent::find($missingId);
        if (! $missing) {
            return;
        }

        try {
            app(DapodikReviewActionService::class)->mutateMissingStudent($missing, $this->currentUserId());
            Notification::make()->title('Siswa berhasil ditandai Mutasi Keluar')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal memutasi siswa')->body($e->getMessage())->danger()->send();
        }
    }

    public function ignoreMissing(string $missingId): void
    {
        $missing = DapodikMissingStudent::find($missingId);
        if (! $missing) {
            return;
        }

        app(DapodikReviewActionService::class)->ignoreMissingStudent($missing, $this->currentUserId());
        Notification::make()->title('Baris siswa diabaikan (tetap aktif)')->success()->send();
    }

    public function graduateAllFinalGrade(): void
    {
        $count = app(DapodikReviewActionService::class)->graduateAllFinalGradeMissing($this->currentUserId());
        $this->selectedMissingIds = [];
        Notification::make()
            ->title("{$count} siswa tingkat akhir berhasil diluluskan")
            ->success()
            ->send();
    }

    public function mutateAllNonFinalGrade(): void
    {
        $count = app(DapodikReviewActionService::class)->mutateAllNonFinalGradeMissing($this->currentUserId());
        $this->selectedMissingIds = [];
        Notification::make()
            ->title("{$count} siswa non-tingkat akhir berhasil ditandai Mutasi Keluar")
            ->success()
            ->send();
    }

    public function toggleSelectAllMissing(): void
    {
        $visibleIds = $this->pendingMissingStudents->pluck('id')->all();
        $this->selectedMissingIds = count($this->selectedMissingIds) === count($visibleIds)
            ? []
            : $visibleIds;
    }

    public function graduateSelectedMissing(): void
    {
        if (empty($this->selectedMissingIds)) {
            return;
        }
        $count = app(DapodikReviewActionService::class)->graduateSelectedMissing($this->selectedMissingIds, $this->currentUserId());
        $this->selectedMissingIds = [];
        Notification::make()->title("{$count} siswa terpilih berhasil diluluskan")->success()->send();
    }

    public function mutateSelectedMissing(): void
    {
        if (empty($this->selectedMissingIds)) {
            return;
        }
        $count = app(DapodikReviewActionService::class)->mutateSelectedMissing($this->selectedMissingIds, $this->currentUserId());
        $this->selectedMissingIds = [];
        Notification::make()->title("{$count} siswa terpilih ditandai Mutasi Keluar")->success()->send();
    }

    public function ignoreSelectedMissing(): void
    {
        if (empty($this->selectedMissingIds)) {
            return;
        }
        $count = app(DapodikReviewActionService::class)->ignoreSelectedMissing($this->selectedMissingIds, $this->currentUserId());
        $this->selectedMissingIds = [];
        Notification::make()->title("{$count} siswa terpilih diabaikan (tetap aktif)")->success()->send();
    }

    // ─── Tab 4: Konflik NISN (VervalPD) ───────────────────────────────────────

    public function mergeConflict(string $conflictId): void
    {
        $conflict = DapodikNisnConflict::find($conflictId);
        if (! $conflict) {
            Notification::make()->title('Data konflik tidak ditemukan.')->warning()->send();

            return;
        }

        try {
            $siswa = app(DapodikConflictResolverService::class)->merge($conflict, $this->currentUserId());

            Notification::make()
                ->title('Konflik NISN berhasil digabung')
                ->body("NISN siswa {$siswa->name} diperbarui menjadi {$siswa->nisn} (termasuk barcode presensi & akun sintetis bila sesuai).")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal menggabung konflik NISN')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function ignoreConflict(string $conflictId): void
    {
        $conflict = DapodikNisnConflict::find($conflictId);
        if (! $conflict) {
            return;
        }

        app(DapodikConflictResolverService::class)->ignore($conflict, $this->currentUserId());

        Notification::make()
            ->title('Konflik NISN ditandai diabaikan')
            ->success()
            ->send();
    }

    // ─── Computed Properties ──────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    public function getBridgeStatsProperty(): array
    {
        $settings = PengaturanSekolah::first();

        return [
            'enabled'           => (bool) ($settings?->dapodik_bridge_enabled ?? false),
            'has_key'           => ! empty($settings?->dapodik_bridge_key),
            'has_npsn'          => ! empty($settings?->school_npsn),
            'last_sync_at'      => $settings?->dapodik_bridge_last_sync_at?->diffForHumans() ?? 'Belum pernah',
            'last_sync_exact'   => $settings?->dapodik_bridge_last_sync_at?->format('d M Y H:i:s'),
            'teachers_guru'     => Guru::where('jenis_ptk', '!=', 'tenaga_kependidikan')->count(),
            'teachers_tendik'   => Guru::where('jenis_ptk', 'tenaga_kependidikan')->count(),
            'classes'           => Kelas::count(),
            'ekskul'            => Ekstrakurikuler::where('status_aktif', true)->count(),
            'students_active'   => Siswa::where('status', 'aktif')->count(),
            'mata_pelajarans'   => MataPelajaran::count(),
            'pending_conflicts' => DapodikNisnConflict::pending()->count(),
            'pending_changes'   => DapodikPendingChange::pending()->count(),
            'pending_missing'   => DapodikMissingStudent::pending()->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function getChangeCategoryCountsProperty(): array
    {
        return app(DapodikReviewActionService::class)->getCategoryCounts();
    }

    public function getPendingChangesProperty(): Collection
    {
        $service = app(DapodikReviewActionService::class);
        $cat = $this->changeCategoryFilter;

        $all = DapodikPendingChange::pending()
            ->latest()
            ->get();

        if ($cat !== 'all') {
            $all = $all->filter(fn (DapodikPendingChange $c) => $service->matchesCategory($c, $cat))->values();
        }

        return $all->take(100);
    }

    /**
     * @return array{all: int, graduate: int, mutate: int}
     */
    public function getMissingFilterCountsProperty(): array
    {
        $graduate = DapodikMissingStudent::pending()->where('suggested_action', DapodikMissingStudent::SUGGEST_GRADUATE)->count();
        $mutate = DapodikMissingStudent::pending()->where('suggested_action', DapodikMissingStudent::SUGGEST_MUTATE)->count();

        return [
            'all'      => $graduate + $mutate,
            'graduate' => $graduate,
            'mutate'   => $mutate,
        ];
    }

    public function getPendingMissingStudentsProperty(): Collection
    {
        return DapodikMissingStudent::with('student')
            ->pending()
            ->when($this->missingFilter !== 'all', fn ($q) => $q->where('suggested_action', $this->missingFilter))
            ->orderByDesc('suggested_action')
            ->latest()
            ->get();
    }

    public function getPendingConflictsProperty(): Collection
    {
        return DapodikNisnConflict::with('student')
            ->pending()
            ->latest()
            ->get();
    }

    public function getRecentLogsProperty(): Collection
    {
        return DapodikSyncLog::latest()
            ->limit(50)
            ->get();
    }
}
