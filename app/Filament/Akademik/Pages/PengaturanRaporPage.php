<?php

namespace App\Filament\Akademik\Pages;

use App\Filament\Traits\HasSimplePageRoleAccess;
use App\Models\MataPelajaran;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class PengaturanRaporPage extends Page
{
    use HasSimplePageRoleAccess;

    protected static function getModuleRolePrefix(): string
    {
        return 'akademik';
    }

    protected static function requiresEditorRole(): bool
    {
        return true;
    }

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected string $view = 'filament.akademik.pages.pengaturan-rapor';

    protected static ?string $navigationLabel = 'Pengaturan Rapor';

    protected static ?string $slug = 'pengaturan-rapor';

    protected static ?string $title = 'Pengaturan Rapor';

    protected static string|\UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 8;

    public string $search = '';

    /** @var array<string, string> */
    public array $labels = [];

    /** @var array<string, string|int|null> */
    public array $orders = [];

    public function mount(): void
    {
        $this->loadSettings();
    }

    public function loadSettings(): void
    {
        $this->labels = [];
        $this->orders = [];

        MataPelajaran::query()
            ->select(['id', 'dapodik_id', 'nama_mapel', 'kode_mapel', 'singkatan_rapor', 'urutan_rapor'])
            ->orderedForRapor()
            ->get()
            ->each(function (MataPelajaran $mapel): void {
                $key = (string) $mapel->id;
                $this->labels[$key] = (string) ($mapel->singkatan_rapor ?? '');
                $this->orders[$key] = $mapel->urutan_rapor !== null ? (string) $mapel->urutan_rapor : '';
            });
    }

    public function getMapelRowsProperty(): Collection
    {
        $term = mb_strtolower(trim($this->search));

        $rows = MataPelajaran::query()
            ->select(['id', 'dapodik_id', 'nama_mapel', 'kode_mapel', 'singkatan_rapor', 'urutan_rapor'])
            ->get();

        if ($term !== '') {
            $rows = $rows->filter(function (MataPelajaran $m) use ($term): bool {
                $key = (string) $m->id;
                $labelInput = mb_strtolower((string) ($this->labels[$key] ?? ''));

                return str_contains(mb_strtolower($m->nama_mapel), $term)
                    || str_contains(mb_strtolower((string) ($m->kode_mapel ?? '')), $term)
                    || str_contains(mb_strtolower((string) ($m->singkatan_rapor ?? '')), $term)
                    || str_contains($labelInput, $term)
                    || str_contains(mb_strtolower((string) ($m->dapodik_id ?? '')), $term);
            });
        }

        return $rows->sort(function (MataPelajaran $a, MataPelajaran $b): int {
            $oa = $this->effectiveOrderValue((string) $a->id, $a->urutan_rapor);
            $ob = $this->effectiveOrderValue((string) $b->id, $b->urutan_rapor);

            if ($oa !== $ob) {
                return $oa <=> $ob;
            }

            return strcmp($a->nama_mapel, $b->nama_mapel);
        })->values();
    }

    private function effectiveOrderValue(string $key, ?int $dbValue): int
    {
        $raw = array_key_exists($key, $this->orders) ? trim((string) $this->orders[$key]) : '';
        if ($raw !== '' && ctype_digit($raw)) {
            return (int) $raw;
        }

        return $dbValue ?? 9999;
    }

    /**
     * @return array<int, string> Daftar ID mapel terurut berdasarkan nilai urutan saat ini.
     */
    private function currentSortedIds(): array
    {
        $mapels = MataPelajaran::query()
            ->select(['id', 'nama_mapel', 'urutan_rapor'])
            ->get();

        return $mapels->sort(function (MataPelajaran $a, MataPelajaran $b): int {
            $oa = $this->effectiveOrderValue((string) $a->id, $a->urutan_rapor);
            $ob = $this->effectiveOrderValue((string) $b->id, $b->urutan_rapor);

            if ($oa !== $ob) {
                return $oa <=> $ob;
            }

            return strcmp($a->nama_mapel, $b->nama_mapel);
        })->pluck('id')->map(fn ($id): string => (string) $id)->values()->all();
    }

    public function moveUp(int $mapelId): void
    {
        $ids = $this->currentSortedIds();
        $pos = array_search((string) $mapelId, $ids, true);
        if ($pos === false || $pos === 0) {
            return;
        }

        [$ids[$pos - 1], $ids[$pos]] = [$ids[$pos], $ids[$pos - 1]];

        foreach ($ids as $idx => $id) {
            $this->orders[$id] = (string) ($idx + 1);
        }
    }

    public function moveDown(int $mapelId): void
    {
        $ids = $this->currentSortedIds();
        $pos = array_search((string) $mapelId, $ids, true);
        if ($pos === false || $pos >= count($ids) - 1) {
            return;
        }

        [$ids[$pos], $ids[$pos + 1]] = [$ids[$pos + 1], $ids[$pos]];

        foreach ($ids as $idx => $id) {
            $this->orders[$id] = (string) ($idx + 1);
        }
    }

    /**
     * Deteksi singkatan efektif yang duplikat antar mata pelajaran.
     *
     * @return array<string, int>
     */
    public function getDuplicateCodesProperty(): array
    {
        $counts = [];

        $mapels = MataPelajaran::query()
            ->select(['id', 'dapodik_id', 'nama_mapel', 'kode_mapel', 'singkatan_rapor'])
            ->get();

        foreach ($mapels as $mapel) {
            $raw = trim((string) ($this->labels[(string) $mapel->id] ?? ''));
            $effective = $raw !== ''
                ? mb_strtoupper($raw)
                : (MataPelajaran::defaultSingkatanRapor($mapel->nama_mapel, $mapel->dapodik_id) ?? $mapel->getLabelSingkatRapor());

            $counts[$effective] = ($counts[$effective] ?? 0) + 1;
        }

        return array_filter($counts, fn (int $c): bool => $c > 1);
    }

    public function resetRow(int $mapelId): void
    {
        $mapel = MataPelajaran::select(['id', 'dapodik_id', 'nama_mapel'])->find($mapelId);
        if (! $mapel) {
            return;
        }

        $key = (string) $mapel->id;
        $this->labels[$key] = MataPelajaran::defaultSingkatanRapor($mapel->nama_mapel, $mapel->dapodik_id) ?? '';
        $defaultOrder = MataPelajaran::defaultUrutanRapor($mapel->nama_mapel, $mapel->dapodik_id);
        $this->orders[$key] = $defaultOrder !== null ? (string) $defaultOrder : '';
    }

    public function fillDefaults(): void
    {
        $mapels = MataPelajaran::query()
            ->select(['id', 'dapodik_id', 'nama_mapel'])
            ->orderBy('nama_mapel')
            ->get();

        foreach ($mapels as $mapel) {
            $key = (string) $mapel->id;
            $defaultLabel = MataPelajaran::defaultSingkatanRapor($mapel->nama_mapel, $mapel->dapodik_id);
            if ($defaultLabel !== null) {
                $this->labels[$key] = $defaultLabel;
            }

            $defaultOrder = MataPelajaran::defaultUrutanRapor($mapel->nama_mapel, $mapel->dapodik_id);
            if ($defaultOrder !== null) {
                $this->orders[$key] = (string) $defaultOrder;
            }
        }

        Notification::make()
            ->title('Isian default dimuat')
            ->body('Silakan periksa kembali singkatan & urutan lalu klik Simpan Pengaturan untuk menerapkan.')
            ->info()
            ->send();
    }

    public function save(): void
    {
        $this->validate([
            'labels.*' => ['nullable', 'string', 'max:12'],
            'orders.*' => ['nullable', 'integer', 'min:1', 'max:999'],
        ], [
            'labels.*.max'     => 'Singkatan rapor maksimal 12 karakter.',
            'orders.*.integer' => 'Urutan harus berupa angka.',
            'orders.*.min'     => 'Urutan minimal 1.',
            'orders.*.max'     => 'Urutan maksimal 999.',
        ]);

        $mapels = MataPelajaran::query()
            ->select(['id', 'singkatan_rapor', 'urutan_rapor'])
            ->get()
            ->keyBy(fn (MataPelajaran $m): string => (string) $m->id);

        $updated = 0;

        foreach ($mapels as $key => $mapel) {
            $changes = [];

            if (array_key_exists($key, $this->labels)) {
                $cleanLabel = trim((string) $this->labels[$key]);
                $normalizedLabel = $cleanLabel !== '' ? mb_strtoupper($cleanLabel) : null;
                if ($mapel->singkatan_rapor !== $normalizedLabel) {
                    $changes['singkatan_rapor'] = $normalizedLabel;
                }
                $this->labels[$key] = $normalizedLabel ?? '';
            }

            if (array_key_exists($key, $this->orders)) {
                $cleanOrder = trim((string) $this->orders[$key]);
                $normalizedOrder = $cleanOrder !== '' ? (int) $cleanOrder : null;
                if ($mapel->urutan_rapor !== $normalizedOrder) {
                    $changes['urutan_rapor'] = $normalizedOrder;
                }
                $this->orders[$key] = $normalizedOrder !== null ? (string) $normalizedOrder : '';
            }

            if (! empty($changes)) {
                $mapel->update($changes);
                $updated++;
            }
        }

        $duplicates = $this->duplicateCodes;
        if (! empty($duplicates)) {
            Notification::make()
                ->title('Pengaturan disimpan dengan catatan duplikat')
                ->body('Kode singkatan yang dipakai lebih dari 1 mapel: ' . implode(', ', array_keys($duplicates)) . '. Di tabel leger akan diberi angka pembeda otomatis.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title('Pengaturan Rapor berhasil disimpan')
            ->body($updated > 0 ? "{$updated} mata pelajaran diperbarui (singkatan & urutan)." : 'Tidak ada perubahan baru.')
            ->success()
            ->send();
    }
}
