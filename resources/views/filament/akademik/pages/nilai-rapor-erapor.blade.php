<x-filament-panels::page>
    @php
        $matrix = $this->matrixData;
        $summary = $matrix['summary'];
        $paginator = $matrix['paginator'];
        $semesterMeta = $matrix['semesterMeta'];
        $mapelColumns = $matrix['mapelColumns'];
        $studentRows = $matrix['studentRows'];
        $columnAverages = $matrix['columnAverages'];
        $isSingleMapel = $matrix['isSingleMapel'];
        $awaitingFilter = $matrix['awaitingFilter'] ?? false;
        $smtCount = max(count($semesterMeta), 1);

        $classifyScore = function ($score): array {
            if ($score === null) {
                return [
                    'label' => '-',
                    'card'  => 'bg-gray-50 border-gray-200 hover:bg-gray-100/80 dark:bg-gray-800/50 dark:border-gray-700',
                    'score' => 'text-gray-500 dark:text-gray-400',
                    'pred'  => 'text-gray-500 dark:text-gray-400',
                    'badge' => 'bg-gray-100 text-gray-600 ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700',
                    'text'  => 'text-gray-500 dark:text-gray-400',
                    'pill'  => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
                ];
            }

            $num = (float) $score;

            if ($num >= 90) {
                return [
                    'label' => 'Sangat Baik',
                    'card'  => 'bg-emerald-50 border-emerald-200 hover:bg-emerald-100/70 dark:bg-emerald-950/30 dark:border-emerald-800/70',
                    'score' => 'text-emerald-700 dark:text-emerald-300',
                    'pred'  => 'text-emerald-700/90 dark:text-emerald-300/90',
                    'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-800',
                    'text'  => 'text-emerald-600 dark:text-emerald-400',
                    'pill'  => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300',
                ];
            }

            if ($num >= 85) {
                return [
                    'label' => 'Baik',
                    'card'  => 'bg-blue-50 border-blue-200 hover:bg-blue-100/70 dark:bg-blue-950/30 dark:border-blue-800/70',
                    'score' => 'text-blue-700 dark:text-blue-300',
                    'pred'  => 'text-blue-700/90 dark:text-blue-300/90',
                    'badge' => 'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:ring-blue-800',
                    'text'  => 'text-blue-600 dark:text-blue-400',
                    'pill'  => 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300',
                ];
            }

            return [
                'label' => 'Cukup',
                'card'  => 'bg-amber-50 border-amber-200 hover:bg-amber-100/70 dark:bg-amber-950/30 dark:border-amber-800/70',
                'score' => 'text-amber-700 dark:text-amber-300',
                'pred'  => 'text-amber-700/90 dark:text-amber-300/90',
                'badge' => 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-800',
                'text'  => 'text-amber-600 dark:text-amber-400',
                'pill'  => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300',
            ];
        };

        $formatScore = fn ($score): string => $score !== null
            ? rtrim(rtrim(number_format((float) $score, 2), '0'), '.')
            : '-';

        $avgStyle = $classifyScore($summary['average_score']);
        $hasActiveFilter = $search !== '' || $semesterFilter !== '' || $classFilter !== '' || $mapelFilter !== '' || $statusFilter !== '';
    @endphp

    <div
        class="space-y-5"
        x-data="{
            open: false,
            activeId: null,
            loading: false,
            error: null,
            detail: null,
            cache: {},
            async openDetail(id) {
                this.activeId = id;
                this.error = null;
                this.open = true;

                if (Object.prototype.hasOwnProperty.call(this.cache, id)) {
                    this.detail = this.cache[id];
                    this.loading = false;
                    return;
                }

                this.detail = null;
                this.loading = true;

                try {
                    const res = await this.$wire.loadNilaiDetail(id);
                    if (this.activeId !== id) return;

                    if (!res) {
                        this.error = 'Data capaian tidak ditemukan atau tidak dapat diakses.';
                        return;
                    }

                    this.cache[id] = res;
                    this.detail = res;
                } catch (e) {
                    if (this.activeId !== id) return;
                    this.error = 'Gagal memuat capaian kompetensi. Silakan coba lagi.';
                } finally {
                    if (this.activeId === id) {
                        this.loading = false;
                    }
                }
            },
            close() {
                this.open = false;
                this.activeId = null;
            }
        }"
        x-on:keydown.escape.window="close()"
    >
        {{-- Ringkasan Statistik --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-900">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Total Baris Nilai</div>
                    <div class="mt-1.5 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">{{ $awaitingFilter ? '-' : number_format($summary['total_rows']) }}</div>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <x-filament::icon icon="heroicon-o-document-text" class="h-6 w-6" />
                </div>
            </div>

            <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-900">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Jumlah Siswa</div>
                    <div class="mt-1.5 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">{{ $awaitingFilter ? '-' : number_format($summary['total_students']) }}</div>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                    <x-filament::icon icon="heroicon-o-users" class="h-6 w-6" />
                </div>
            </div>

            <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-900">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Rata-Rata Nilai Akhir</div>
                    <div class="mt-1.5 flex items-center gap-2.5">
                        <span class="text-3xl font-extrabold tracking-tight {{ $avgStyle['text'] }}">
                            {{ $summary['average_score'] !== null ? number_format($summary['average_score'], 2) : '-' }}
                        </span>
                        @if ($summary['average_score'] !== null)
                            <span class="inline-flex items-center rounded-lg px-2.5 py-0.5 text-xs font-bold {{ $avgStyle['pill'] }}">
                                {{ $avgStyle['label'] }}
                            </span>
                        @endif
                    </div>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400">
                    <x-filament::icon icon="heroicon-o-academic-cap" class="h-6 w-6" />
                </div>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-700 dark:bg-gray-900">
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
                <div class="sm:col-span-2 lg:col-span-4">
                    <label class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">
                        Cari Siswa (Nama / NISN / NIS)
                    </label>
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <x-filament::icon icon="heroicon-m-magnifying-glass" class="h-4 w-4" />
                        </div>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Ketik nama siswa, NISN, atau NIS..."
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-9 pr-3 text-sm text-gray-900 placeholder:text-gray-400 shadow-xs transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Semester</label>
                    <select
                        wire:model.live="semesterFilter"
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 shadow-xs transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="">Semua Semester</option>
                        @foreach ($this->semesterOptions as $sid => $label)
                            <option value="{{ $sid }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Kelas</label>
                    <select
                        wire:model.live="classFilter"
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 shadow-xs transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="">— Pilih Kelas —</option>
                        <option value="__all__">Semua Kelas</option>
                        @foreach ($this->classOptions as $cId => $cName)
                            <option value="{{ $cId }}">{{ $cName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Mata Pelajaran</label>
                    <select
                        wire:model.live="mapelFilter"
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 shadow-xs transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="">Semua Mapel</option>
                        @foreach ($this->mapelOptions as $mId => $mName)
                            <option value="{{ $mId }}">{{ $mName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Status Siswa</label>
                    <select
                        wire:model.live="statusFilter"
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 shadow-xs transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="lulus">Lulus</option>
                        <option value="mutasi">Mutasi</option>
                    </select>
                </div>
            </div>

            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 dark:border-gray-800">
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-gray-500 dark:text-gray-400">
                    <span class="font-semibold text-gray-600 dark:text-gray-300">Keterangan:</span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> ≥ 90 Sangat Baik
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span> 85–89 Baik
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> &lt; 85 Cukup
                    </span>
                    <span class="hidden sm:inline text-gray-400">• Klik angka nilai untuk detail capaian</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($hasActiveFilter)
                        <x-filament::button size="xs" color="gray" icon="heroicon-m-arrow-path" wire:click="resetFilters">
                            Reset Filter
                        </x-filament::button>
                    @endif

                    @if ($classFilter !== '')
                        <div class="relative" x-data="{ openExport: false }" @click.outside="openExport = false">
                            <button
                                type="button"
                                @click="openExport = !openExport"
                                wire:loading.attr="disabled"
                                wire:target="exportExcel"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:opacity-60"
                            >
                                <x-filament::icon icon="heroicon-m-arrow-down-tray" class="h-3.5 w-3.5" />
                                <span wire:loading.remove wire:target="exportExcel">Cetak Excel</span>
                                <span wire:loading wire:target="exportExcel">Menyiapkan...</span>
                                <x-filament::icon icon="heroicon-m-chevron-down" class="h-3.5 w-3.5" />
                            </button>

                            <div
                                x-show="openExport"
                                x-cloak
                                x-transition
                                class="absolute right-0 z-30 mt-1.5 w-64 rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg dark:border-gray-700 dark:bg-gray-900"
                            >
                                @if ($semesterFilter !== '')
                                    <button
                                        type="button"
                                        @click="openExport = false; $wire.exportExcel('filtered')"
                                        class="flex w-full flex-col rounded-lg px-3 py-2 text-left text-xs transition hover:bg-emerald-50 dark:hover:bg-emerald-950/40"
                                    >
                                        <span class="font-semibold text-gray-900 dark:text-white">Cetak 1 Semester (Filter Aktif)</span>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">Header tahun ajaran di atas, tanpa label semester per kolom</span>
                                    </button>
                                @endif
                                <button
                                    type="button"
                                    @click="openExport = false; $wire.exportExcel('all')"
                                    class="flex w-full flex-col rounded-lg px-3 py-2 text-left text-xs transition hover:bg-emerald-50 dark:hover:bg-emerald-950/40"
                                >
                                    <span class="font-semibold text-gray-900 dark:text-white">Cetak Semua Semester</span>
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400">Tabel lintas semester seperti tampilan web</span>
                                </button>
                                @if ($classFilter === '__all__')
                                    <div class="mt-1 border-t border-gray-100 px-3 pt-1.5 pb-1 text-[10px] text-gray-500 dark:border-gray-800 dark:text-gray-400">
                                        Mode Semua Kelas akan menghasilkan 1 sheet Excel per kelas.
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if ($semesterFilter === '' && $classFilter !== '' && $classFilter !== '__all__' && $statusFilter !== 'lulus')
                <div class="mt-2.5 rounded-lg bg-indigo-50/80 px-3 py-2 text-[11px] text-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-200">
                    Menampilkan <strong>riwayat nilai lintas semester</strong> untuk siswa yang berada di kelas terpilih pada Tahun Ajaran aktif (termasuk nilai dari kelas tahun sebelumnya). Pilih semester tertentu jika ingin melihat arsip kelas pada semester tersebut saja.
                </div>
            @endif
        </div>

        @if ($awaitingFilter)
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center shadow-xs dark:border-gray-700 dark:bg-gray-900">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400">
                    <x-filament::icon icon="heroicon-o-funnel" class="h-6 w-6" />
                </div>
                <p class="mt-3 text-sm font-semibold text-gray-800 dark:text-gray-100">Pilih Kelas atau Cari Siswa Terlebih Dahulu</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Untuk menjaga kecepatan halaman, data nilai rapor dimuat setelah Anda memilih <strong>Kelas</strong>, mengetik pencarian <strong>Siswa</strong>, atau memilih filter <strong>Mapel / Status</strong>.
                </p>
            </div>
        @elseif (empty($studentRows))
            <div class="rounded-xl border border-gray-200 bg-white p-12 text-center shadow-xs dark:border-gray-700 dark:bg-gray-900">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800">
                    <x-filament::icon icon="heroicon-o-academic-cap" class="h-6 w-6" />
                </div>
                <p class="mt-3 text-sm font-semibold text-gray-700 dark:text-gray-200">Tidak ada data nilai rapor</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Coba ubah kata kunci pencarian atau filter semester/kelas/mapel.</p>
            </div>
        @else
            {{-- Versi Desktop (>= 768px): Tabel Leger Matriks Ringan (Paginasi 25 siswa/halaman) --}}
            <div class="hidden md:block space-y-3">
                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-900">
                    <table class="w-full border-separate border-spacing-0 text-sm">
                        <thead class="text-xs text-gray-600 dark:text-gray-300">
                            <tr>
                                <th rowspan="2" class="w-10 border-b border-r border-gray-200 bg-gray-50 px-3 py-3 text-center font-semibold uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                    No
                                </th>
                                <th rowspan="2" class="sticky left-0 z-20 min-w-[200px] border-b border-r border-gray-200 bg-gray-50 px-4 py-3 text-left font-semibold uppercase tracking-wide text-gray-500 shadow-[2px_0_4px_-2px_rgba(15,23,42,0.06)] dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                    Siswa
                                </th>
                                <th rowspan="2" class="w-16 border-b border-r border-gray-200 bg-gray-50 px-2.5 py-3 text-center font-semibold uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                    Kelas
                                </th>
                                @foreach ($mapelColumns as $col)
                                    <th
                                        colspan="{{ $smtCount }}"
                                        title="{{ $col['name'] }}"
                                        class="border-b border-r border-gray-200 bg-gray-50 px-2 py-2.5 text-center font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 {{ $isSingleMapel ? 'min-w-[220px]' : 'min-w-[66px]' }}"
                                    >
                                        {{ $isSingleMapel ? $col['name'] : $col['short'] }}
                                    </th>
                                @endforeach
                                <th rowspan="2" class="w-20 border-b border-gray-200 bg-indigo-50/70 px-3 py-3 text-center font-bold uppercase tracking-wide text-indigo-700 dark:border-gray-700 dark:bg-indigo-950/40 dark:text-indigo-300">
                                    Rata-Rata
                                </th>
                            </tr>
                            <tr>
                                @foreach ($mapelColumns as $col)
                                    @foreach ($semesterMeta as $sid => $meta)
                                        <th class="border-b border-r border-gray-200 bg-gray-50/80 px-2 py-1.5 text-center text-[10px] font-semibold text-gray-500 whitespace-nowrap dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-400">
                                            {{ $isSingleMapel ? $meta['full'] : $meta['short'] }}
                                        </th>
                                    @endforeach
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($studentRows as $sIdx => $sRow)
                                @php
                                    $rowBg = $sIdx % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-gray-50/60 dark:bg-gray-800/30';
                                    $rowAvgStyle = $classifyScore($sRow['avg']);
                                @endphp
                                <tr class="{{ $rowBg }} hover:bg-gray-100/70 transition-colors dark:hover:bg-gray-800/60">
                                    <td class="border-b border-r border-gray-100 px-3 py-2.5 text-center text-xs text-gray-500 dark:border-gray-800 dark:text-gray-400">
                                        {{ ($paginator->firstItem() ?? 1) + $sIdx }}
                                    </td>
                                    <td class="sticky left-0 z-10 border-b border-r border-gray-200 {{ $rowBg }} px-4 py-2.5 shadow-[2px_0_4px_-2px_rgba(15,23,42,0.06)] dark:border-gray-700">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-semibold text-gray-900 leading-snug dark:text-white">{{ $sRow['name'] }}</span>
                                            @if ($sRow['status'] === 'lulus')
                                                <span class="inline-flex rounded-full bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">Lulus</span>
                                            @elseif (in_array($sRow['status'], ['mutasi', 'mutasi_keluar'], true))
                                                <span class="inline-flex rounded-full bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-900/50 dark:text-rose-300">Mutasi</span>
                                            @endif
                                        </div>
                                        <div class="font-mono text-[11px] text-gray-400">
                                            {{ $sRow['nisn'] }}
                                            @if ($sRow['nis'])
                                                <span>/ {{ $sRow['nis'] }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap border-b border-r border-gray-100 px-2.5 py-2.5 text-center dark:border-gray-800">
                                        <span class="inline-flex rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            {{ $sRow['kelas'] }}
                                        </span>
                                    </td>

                                    @foreach ($mapelColumns as $col)
                                        @foreach ($semesterMeta as $sid => $meta)
                                            @php
                                                $cell = $sRow['cells']["{$col['id']}|{$sid}"] ?? null;
                                                $style = $classifyScore($cell?->nilai_akhir);
                                            @endphp
                                            <td class="border-b border-r border-gray-100 px-1.5 py-2 text-center dark:border-gray-800">
                                                @if ($cell && $cell->nilai_akhir !== null)
                                                    <button
                                                        type="button"
                                                        @click="openDetail('{{ $cell->id }}')"
                                                        title="Klik untuk detail capaian"
                                                        class="inline-flex {{ $isSingleMapel ? 'w-[96px] flex-col py-1.5' : 'w-[52px] py-1' }} items-center justify-center rounded-lg text-xs font-extrabold ring-1 ring-inset transition hover:scale-105 hover:shadow-xs cursor-pointer {{ $style['badge'] }}"
                                                    >
                                                        <span class="{{ $isSingleMapel ? 'text-sm' : '' }}">{{ $formatScore($cell->nilai_akhir) }}</span>
                                                        @if ($isSingleMapel)
                                                            <span class="text-[10px] font-semibold mt-0.5">{{ $style['label'] }}</span>
                                                        @endif
                                                    </button>
                                                @else
                                                    <span class="text-gray-300 dark:text-gray-600 text-xs">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    @endforeach

                                    <td class="border-b border-gray-100 px-2 py-2 text-center dark:border-gray-800">
                                        <span class="inline-flex w-[56px] justify-center rounded-lg px-2 py-1 text-xs font-extrabold ring-1 ring-inset {{ $rowAvgStyle['badge'] }}">
                                            {{ $sRow['avg'] !== null ? number_format($sRow['avg'], 1) : '-' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-50 font-semibold dark:bg-gray-800/70">
                                <td class="border-r border-gray-200 px-3 py-3 dark:border-gray-700"></td>
                                <td class="sticky left-0 z-10 border-r border-gray-200 bg-gray-50 px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-600 shadow-[2px_0_4px_-2px_rgba(15,23,42,0.06)] dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    Rata-Rata Keseluruhan
                                </td>
                                <td class="border-r border-gray-200 px-2 py-3 dark:border-gray-700"></td>
                                @foreach ($mapelColumns as $col)
                                    @foreach ($semesterMeta as $sid => $meta)
                                        @php
                                            $cAvg = $columnAverages["{$col['id']}|{$sid}"] ?? null;
                                            $cStyle = $classifyScore($cAvg);
                                        @endphp
                                        <td class="border-r border-gray-200 px-1.5 py-2.5 text-center dark:border-gray-700">
                                            <span class="inline-flex w-[52px] justify-center rounded-lg px-1 py-1 text-xs font-extrabold ring-1 ring-inset {{ $cStyle['badge'] }}">
                                                {{ $cAvg !== null ? number_format($cAvg, 1) : '-' }}
                                            </span>
                                        </td>
                                    @endforeach
                                @endforeach
                                <td class="px-2 py-2.5 text-center">
                                    <span class="inline-flex w-[56px] justify-center rounded-lg bg-amber-600 px-2 py-1 text-xs font-extrabold text-white shadow-xs">
                                        {{ $summary['average_score'] !== null ? number_format($summary['average_score'], 1) : '-' }}
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white px-4 py-3 dark:border-gray-700 dark:bg-gray-900">
                    {{ $paginator->links() }}
                </div>

                {{-- Legenda Singkatan Mata Pelajaran --}}
                @if (! $isSingleMapel)
                    <div class="rounded-xl border border-gray-200/80 bg-white px-4 py-3 text-[11px] text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <span class="font-bold text-gray-700 dark:text-gray-200 mr-2">Kode Mapel:</span>
                        <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1">
                            @foreach ($mapelColumns as $col)
                                <span><strong class="font-mono text-gray-900 dark:text-white">{{ $col['short'] }}</strong> = {{ $col['name'] }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Versi Mobile (< 768px): Kartu per Siswa dengan Grid Mini 2 Kolom Mapel --}}
            <div class="md:hidden space-y-3.5">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Ketuk angka mata pelajaran untuk melihat capaian kompetensi.
                </p>

                @foreach ($studentRows as $sIdx => $sRow)
                    @php $rowAvgStyle = $classifyScore($sRow['avg']); @endphp
                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs space-y-3 dark:border-gray-700 dark:bg-gray-900">
                        <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-2.5 dark:border-gray-800">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs font-semibold text-gray-400">{{ ($paginator->firstItem() ?? 1) + $sIdx }}.</span>
                                    <span class="truncate text-sm font-bold text-gray-900 dark:text-white">{{ $sRow['name'] }}</span>
                                    <span class="inline-flex rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $sRow['kelas'] }}</span>
                                    @if ($sRow['status'] === 'lulus')
                                        <span class="inline-flex rounded-full bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">Lulus</span>
                                    @elseif (in_array($sRow['status'], ['mutasi', 'mutasi_keluar'], true))
                                        <span class="inline-flex rounded-full bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-900/50 dark:text-rose-300">Mutasi</span>
                                    @endif
                                </div>
                                <div class="mt-0.5 font-mono text-[11px] text-gray-400 pl-4">{{ $sRow['nisn'] }}</div>
                            </div>
                            <div class="shrink-0 text-right">
                                <div class="text-[10px] font-medium uppercase text-gray-400">Rata-Rata</div>
                                <span class="inline-flex rounded-lg px-2 py-0.5 text-xs font-extrabold ring-1 ring-inset {{ $rowAvgStyle['badge'] }}">
                                    {{ $sRow['avg'] !== null ? number_format($sRow['avg'], 1) : '-' }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($mapelColumns as $col)
                                @foreach ($semesterMeta as $sid => $meta)
                                    @php
                                        $cell = $sRow['cells']["{$col['id']}|{$sid}"] ?? null;
                                        if (! $cell || $cell->nilai_akhir === null) {
                                            continue;
                                        }
                                        $style = $classifyScore($cell->nilai_akhir);
                                    @endphp
                                    <button
                                        type="button"
                                        @click="openDetail('{{ $cell->id }}')"
                                        class="flex flex-col justify-between rounded-xl border p-2.5 text-left transition active:scale-[0.98] {{ $style['card'] }}"
                                    >
                                        <div>
                                            <div class="text-[11px] font-semibold leading-snug text-gray-800 dark:text-gray-100 line-clamp-2">
                                                {{ $col['name'] }}
                                            </div>
                                            <div class="mt-0.5 text-[10px] font-medium text-gray-500 dark:text-gray-400">
                                                {{ $meta['full'] }}
                                            </div>
                                        </div>
                                        <div class="mt-2 flex items-baseline justify-between gap-1">
                                            <span class="text-xl font-extrabold leading-none {{ $style['score'] }}">
                                                {{ $formatScore($cell->nilai_akhir) }}
                                            </span>
                                            <span class="text-[10px] font-semibold {{ $style['pred'] }}">
                                                {{ $style['label'] }}
                                            </span>
                                        </div>
                                    </button>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="rounded-xl border border-gray-200 bg-white px-4 py-3 dark:border-gray-700 dark:bg-gray-900">
                    {{ $paginator->links() }}
                </div>
            </div>

            {{-- 1 Modal / Bottom Sheet Dinamis (Lazy-load + Cache Alpine) --}}
            <div
                x-show="open"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-gray-900/50 backdrop-blur-[2px] p-0 sm:p-4"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click.self="close()"
            >
                <div
                    class="w-full max-w-lg rounded-t-3xl sm:rounded-2xl bg-white shadow-2xl overflow-hidden max-h-[85dvh] flex flex-col dark:bg-gray-900"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="translate-y-4 sm:translate-y-0 sm:scale-95 opacity-0"
                    x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
                    x-transition:leave-end="translate-y-4 sm:translate-y-0 sm:scale-95 opacity-0"
                >
                    <div class="flex items-start justify-between gap-4 border-b border-gray-100 p-5 dark:border-gray-800">
                        <div class="min-w-0">
                            <template x-if="detail">
                                <div>
                                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                        <span x-text="detail.student"></span> (<span x-text="detail.nisn"></span>) • Kelas <span x-text="detail.kelas"></span> • <span x-text="detail.semester"></span>
                                    </div>
                                    <h3 class="mt-0.5 text-base sm:text-lg font-bold leading-snug text-gray-900 dark:text-white" x-text="detail.mapel"></h3>
                                    <div class="mt-2 inline-flex items-center gap-2 rounded-xl px-3 py-1 ring-1 ring-inset" :class="detail.badge">
                                        <span class="text-lg font-extrabold leading-none" x-text="detail.score"></span>
                                        <span class="text-xs font-semibold" x-text="detail.label"></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!detail">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">Detail Capaian Kompetensi</h3>
                            </template>
                        </div>
                        <button
                            type="button"
                            @click="close()"
                            class="rounded-xl p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition dark:hover:bg-gray-800 dark:hover:text-gray-200"
                            aria-label="Tutup detail"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="overflow-y-auto p-5 space-y-4 text-sm text-gray-700 dark:text-gray-300">
                        <div x-show="loading" class="flex flex-col items-center justify-center gap-3 py-8 text-gray-500 dark:text-gray-400">
                            <span class="h-7 w-7 animate-spin rounded-full border-2 border-gray-200 border-t-amber-600 dark:border-gray-700"></span>
                            <span class="text-xs font-medium">Memuat capaian kompetensi...</span>
                        </div>

                        <div x-show="!loading && error" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs sm:text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300" x-text="error"></div>

                        <template x-if="!loading && !error && detail">
                            <div class="space-y-4">
                                <div x-show="detail.tinggi" class="rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-4 dark:border-emerald-800/70 dark:bg-emerald-950/30">
                                    <div class="text-xs font-bold text-emerald-800 dark:text-emerald-300">Capaian Tertinggi:</div>
                                    <p class="mt-1 text-xs sm:text-sm leading-relaxed text-gray-700 dark:text-gray-200" x-text="detail.tinggi"></p>
                                </div>

                                <div x-show="detail.bimbing" class="rounded-xl border border-amber-200/80 bg-amber-50/70 p-4 dark:border-amber-800/70 dark:bg-amber-950/30">
                                    <div class="text-xs font-bold text-amber-800 dark:text-amber-300">Perlu Bimbingan:</div>
                                    <p class="mt-1 text-xs sm:text-sm leading-relaxed text-gray-700 dark:text-gray-200" x-text="detail.bimbing"></p>
                                </div>

                                <p x-show="!detail.tinggi && !detail.bimbing" class="py-4 text-center text-xs text-gray-400">
                                    Belum ada catatan capaian kompetensi.
                                </p>
                            </div>
                        </template>
                    </div>

                    <div class="border-t border-gray-100 bg-gray-50/60 px-5 py-3.5 text-right dark:border-gray-800 dark:bg-gray-800/40">
                        <button
                            type="button"
                            @click="close()"
                            class="w-full sm:w-auto rounded-xl bg-gray-900 px-5 py-2 text-sm font-semibold text-white hover:bg-gray-800 transition dark:bg-gray-700 dark:hover:bg-gray-600"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
