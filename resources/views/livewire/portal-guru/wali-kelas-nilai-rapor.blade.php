@php
    $classifyScore = function ($score): array {
        if ($score === null) {
            return [
                'label' => '-',
                'card'  => 'bg-slate-50 border-slate-200 hover:bg-slate-100/80',
                'score' => 'text-slate-500',
                'pred'  => 'text-slate-500',
                'badge' => 'bg-slate-100 text-slate-600 ring-slate-200',
            ];
        }

        $num = (float) $score;

        if ($num >= 90) {
            return [
                'label' => 'Sangat Baik',
                'card'  => 'bg-emerald-50 border-emerald-200 hover:bg-emerald-100/70',
                'score' => 'text-emerald-700',
                'pred'  => 'text-emerald-700/90',
                'badge' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            ];
        }

        if ($num >= 85) {
            return [
                'label' => 'Baik',
                'card'  => 'bg-blue-50 border-blue-200 hover:bg-blue-100/70',
                'score' => 'text-blue-700',
                'pred'  => 'text-blue-700/90',
                'badge' => 'bg-blue-100 text-blue-800 ring-blue-200',
            ];
        }

        return [
            'label' => 'Cukup',
            'card'  => 'bg-amber-50 border-amber-200 hover:bg-amber-100/70',
            'score' => 'text-amber-700',
            'pred'  => 'text-amber-700/90',
            'badge' => 'bg-amber-100 text-amber-800 ring-amber-200',
        ];
    };

    $formatScore = fn ($score): string => $score !== null
        ? rtrim(rtrim(number_format((float) $score, 2), '0'), '.')
        : '-';

    $avgStyle = $classifyScore($avgScore);
    $hasActiveFilter = $search !== '' || $selectedMapelId !== '';
    $smtCount = max(count($semesterMeta), 1);
@endphp

<div
    class="space-y-6"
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
    {{-- Header & Kartu Rata-Rata --}}
    <div class="flex flex-wrap items-center justify-between gap-4 md:flex-nowrap md:justify-start md:gap-8 lg:gap-10">
        <div class="md:max-w-lg">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold text-slate-900">Nilai Rapor Kelas</h1>
                @if ($activeYearName)
                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-0.5 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                        TA {{ $activeYearName }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-500">
                Leger nilai akhir e-Rapor siswa di kelas perwalian Anda ({{ $studentCount }} siswa).
            </p>
        </div>

        @if ($avgScore !== null)
            <div class="w-full sm:w-auto min-w-[190px] md:min-w-[270px] rounded-2xl bg-gradient-to-br from-brand-secondary to-brand-primary px-6 py-4 md:px-7 md:py-4 text-center sm:text-right md:text-left text-white shadow-lg shadow-brand-primary/25">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-white/85">Rata-Rata Kelas</div>
                <div class="mt-0.5 md:mt-1 md:flex md:items-center md:justify-between md:gap-4">
                    <div class="text-3xl md:text-4xl font-extrabold leading-tight tracking-tight">{{ number_format($avgScore, 2) }}</div>
                    <div class="mt-1 md:mt-0 text-xs font-semibold text-white/95 md:inline-flex md:items-center md:rounded-xl md:bg-white/20 md:px-3.5 md:py-1.5 md:text-sm md:font-bold md:text-white md:whitespace-nowrap md:ring-1 md:ring-inset md:ring-white/25">{{ $avgStyle['label'] }}</div>
                </div>
            </div>
        @endif
    </div>

    {{-- Filter Bar (Tanpa Dropdown Semester — semua semester TA aktif langsung tampil sebagai kolom!) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-5">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">Cari Siswa (Nama / NISN / NIS)</label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" /></svg>
                    </div>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Ketik nama siswa atau NISN..."
                        class="h-10 w-full rounded-xl border border-slate-300 bg-white pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                    />
                </div>
            </div>

            <div class="lg:col-span-3">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">Kelas Perwalian</label>
                <select
                    wire:model.live="selectedClassId"
                    class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-xs transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                >
                    @foreach ($classes as $cId => $cName)
                        <option value="{{ $cId }}">{{ $cName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-4">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">Mata Pelajaran</label>
                <select
                    wire:model.live="selectedMapelId"
                    class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-xs transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                >
                    <option value="">Semua Mapel (Tampilan Leger)</option>
                    @foreach ($mapels as $mId => $mName)
                        <option value="{{ $mId }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
            <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                <span class="font-semibold text-slate-600">Keterangan:</span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> ≥ 90 Sangat Baik
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span> 85–89 Baik
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> &lt; 85 Cukup
                </span>
                <span class="hidden sm:inline text-slate-400">• Klik angka nilai untuk detail capaian</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($hasActiveFilter)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition"
                    >
                        Reset Filter
                    </button>
                @endif

                <div class="relative" x-data="{ openExport: false }" @click.outside="openExport = false">
                    <button
                        type="button"
                        @click="openExport = !openExport"
                        wire:loading.attr="disabled"
                        wire:target="exportExcel"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:opacity-60"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        <span wire:loading.remove wire:target="exportExcel">Cetak Excel</span>
                        <span wire:loading wire:target="exportExcel">Menyiapkan...</span>
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>

                    <div
                        x-show="openExport"
                        x-cloak
                        x-transition
                        class="absolute right-0 z-30 mt-1.5 w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg"
                    >
                        @foreach ($this->exportSemesterOptions as $sid => $label)
                            <button
                                type="button"
                                @click="openExport = false; $wire.exportExcel('{{ $sid }}')"
                                class="flex w-full flex-col rounded-lg px-3 py-2 text-left text-xs transition hover:bg-emerald-50"
                            >
                                <span class="font-semibold text-slate-900">1 Semester: {{ $label }}</span>
                                <span class="text-[11px] text-slate-500">Tanpa label semester di bawah mapel</span>
                            </button>
                        @endforeach
                        <div class="my-1 border-t border-slate-100"></div>
                        <button
                            type="button"
                            @click="openExport = false; $wire.exportExcel(null)"
                            class="flex w-full flex-col rounded-lg px-3 py-2 text-left text-xs transition hover:bg-emerald-50"
                        >
                            <span class="font-semibold text-slate-900">Semua Semester</span>
                            <span class="text-[11px] text-slate-500">Seluruh riwayat nilai siswa kelas ini</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (empty($studentRows))
        <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm">
            <p class="text-sm font-medium text-slate-600">Belum ada data nilai rapor untuk kelas ini pada Tahun Ajaran {{ $activeYearName ?? 'aktif' }}.</p>
            <p class="mt-1 text-xs text-slate-400">Nilai rapor akan tampil otomatis setelah sekolah melakukan sinkronisasi e-Rapor.</p>
        </div>
    @else
        {{-- Versi Desktop (>= 768px): Tabel Leger Matriks (No | Nama Siswa | Mapel + TA/Semester | ... | Rata-Rata) --}}
        <div class="hidden md:block space-y-3">
            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                <table class="w-full border-separate border-spacing-0 text-sm">
                    <thead class="text-xs text-slate-600">
                        <tr>
                            <th rowspan="2" class="w-10 border-b border-r border-slate-200 bg-slate-50 px-3 py-3 text-center font-semibold uppercase tracking-wide text-slate-500">
                                No
                            </th>
                            <th rowspan="2" class="sticky left-0 z-20 min-w-[200px] border-b border-r border-slate-200 bg-slate-50 px-4 py-3 text-left font-semibold uppercase tracking-wide text-slate-500 shadow-[2px_0_4px_-2px_rgba(15,23,42,0.06)]">
                                Nama Siswa
                            </th>
                            @foreach ($mapelColumns as $col)
                                <th
                                    colspan="{{ $smtCount }}"
                                    title="{{ $col['name'] }}"
                                    class="border-b border-r border-slate-200 bg-slate-50 px-2 py-2.5 text-center font-bold text-slate-800 {{ $isSingleMapel ? 'min-w-[220px]' : 'min-w-[66px]' }}"
                                >
                                    {{ $isSingleMapel ? $col['name'] : $col['short'] }}
                                </th>
                            @endforeach
                            <th rowspan="2" class="w-20 border-b border-slate-200 bg-indigo-50/70 px-3 py-3 text-center font-bold uppercase tracking-wide text-indigo-700">
                                Rata-Rata
                            </th>
                        </tr>
                        <tr>
                            @foreach ($mapelColumns as $col)
                                @foreach ($semesterMeta as $sid => $meta)
                                    <th class="border-b border-r border-slate-200 bg-slate-50/80 px-2 py-1.5 text-center text-[10px] font-semibold text-slate-500 whitespace-nowrap">
                                        {{ $isSingleMapel ? $meta['full'] : $meta['short'] }}
                                    </th>
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($studentRows as $sIdx => $sRow)
                            @php
                                $rowBg = $sIdx % 2 === 0 ? 'bg-white' : 'bg-slate-50/50';
                                $rowAvgStyle = $classifyScore($sRow['avg']);
                            @endphp
                            <tr class="{{ $rowBg }} hover:bg-slate-100/70 transition-colors">
                                <td class="border-b border-r border-slate-100 px-3 py-2.5 text-center text-xs text-slate-500">
                                    {{ $sIdx + 1 }}
                                </td>
                                <td class="sticky left-0 z-10 border-b border-r border-slate-200 {{ $rowBg }} px-4 py-2.5 shadow-[2px_0_4px_-2px_rgba(15,23,42,0.06)]">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-semibold text-slate-900 leading-snug">{{ $sRow['name'] }}</span>
                                        @if ($sRow['status'] === 'lulus')
                                            <span class="inline-flex rounded-full bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">Lulus</span>
                                        @elseif (in_array($sRow['status'], ['mutasi', 'mutasi_keluar'], true))
                                            <span class="inline-flex rounded-full bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">Mutasi</span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-[11px] text-slate-400">
                                        {{ $sRow['nisn'] }}
                                        @if ($sRow['nis'])
                                            <span>/ {{ $sRow['nis'] }}</span>
                                        @endif
                                    </div>
                                </td>

                                @foreach ($mapelColumns as $col)
                                    @foreach ($semesterMeta as $sid => $meta)
                                        @php
                                            $cell = $sRow['cells']["{$col['id']}|{$sid}"] ?? null;
                                            $style = $classifyScore($cell?->nilai_akhir);
                                        @endphp
                                        <td class="border-b border-r border-slate-100 px-1.5 py-2 text-center">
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
                                                <span class="text-slate-300 text-xs">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                @endforeach

                                <td class="border-b border-slate-100 px-2 py-2 text-center">
                                    <span class="inline-flex w-[56px] justify-center rounded-lg px-2 py-1 text-xs font-extrabold ring-1 ring-inset {{ $rowAvgStyle['badge'] }}">
                                        {{ $sRow['avg'] !== null ? number_format($sRow['avg'], 1) : '-' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 font-semibold">
                            <td class="border-r border-slate-200 px-3 py-3"></td>
                            <td class="sticky left-0 z-10 border-r border-slate-200 bg-slate-50 px-4 py-3 text-xs font-bold uppercase tracking-wider text-slate-600 shadow-[2px_0_4px_-2px_rgba(15,23,42,0.06)]">
                                Rata-Rata Kelas
                            </td>
                            @foreach ($mapelColumns as $col)
                                @foreach ($semesterMeta as $sid => $meta)
                                    @php
                                        $cAvg = $columnAverages["{$col['id']}|{$sid}"] ?? null;
                                        $cStyle = $classifyScore($cAvg);
                                    @endphp
                                    <td class="border-r border-slate-200 px-1.5 py-2.5 text-center">
                                        <span class="inline-flex w-[52px] justify-center rounded-lg px-1 py-1 text-xs font-extrabold ring-1 ring-inset {{ $cStyle['badge'] }}">
                                            {{ $cAvg !== null ? number_format($cAvg, 1) : '-' }}
                                        </span>
                                    </td>
                                @endforeach
                            @endforeach
                            <td class="px-2 py-2.5 text-center">
                                <span class="inline-flex w-[56px] justify-center rounded-lg bg-gradient-to-br from-brand-secondary to-brand-primary px-2 py-1 text-xs font-extrabold text-white shadow-xs">
                                    {{ $avgScore !== null ? number_format($avgScore, 1) : '-' }}
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Legenda Singkatan Mata Pelajaran --}}
            @if (! $isSingleMapel)
                <div class="rounded-xl border border-slate-200/80 bg-white px-4 py-3 text-[11px] text-slate-600">
                    <span class="font-bold text-slate-700 mr-2">Kode Mapel:</span>
                    <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1">
                        @foreach ($mapelColumns as $col)
                            <span><strong class="font-mono text-slate-800">{{ $col['short'] }}</strong> = {{ $col['name'] }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Versi Mobile (< 768px): Kartu per Siswa dengan Grid Mini 2 Kolom Mapel (di bawah mapel ada TA/Semester) --}}
        <div class="md:hidden space-y-3.5">
            <p class="text-xs text-slate-500">
                Ketuk angka mata pelajaran untuk melihat capaian kompetensi.
            </p>

            @foreach ($studentRows as $sIdx => $sRow)
                @php $rowAvgStyle = $classifyScore($sRow['avg']); @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs space-y-3">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-semibold text-slate-400">{{ $sIdx + 1 }}.</span>
                                <span class="truncate text-sm font-bold text-slate-900">{{ $sRow['name'] }}</span>
                                @if ($sRow['status'] === 'lulus')
                                    <span class="inline-flex rounded-full bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">Lulus</span>
                                @elseif (in_array($sRow['status'], ['mutasi', 'mutasi_keluar'], true))
                                    <span class="inline-flex rounded-full bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">Mutasi</span>
                                @endif
                            </div>
                            <div class="mt-0.5 font-mono text-[11px] text-slate-400 pl-4">{{ $sRow['nisn'] }}</div>
                        </div>
                        <div class="shrink-0 text-right">
                            <div class="text-[10px] font-medium uppercase text-slate-400">Rata-Rata</div>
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
                                        <div class="text-[11px] font-semibold leading-snug text-slate-800 line-clamp-2">
                                            {{ $col['name'] }}
                                        </div>
                                        <div class="mt-0.5 text-[10px] font-medium text-slate-500">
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
        </div>

        {{-- 1 Modal / Bottom Sheet Dinamis (Lazy-load + Cache Alpine) --}}
        <div
            x-show="open"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-0 sm:p-4"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click.self="close()"
        >
            <div
                class="w-full max-w-lg rounded-t-3xl sm:rounded-2xl bg-white shadow-2xl overflow-hidden max-h-[85dvh] flex flex-col"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="translate-y-4 sm:translate-y-0 sm:scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
                x-transition:leave-end="translate-y-4 sm:translate-y-0 sm:scale-95 opacity-0"
            >
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 p-5">
                    <div class="min-w-0">
                        <template x-if="detail">
                            <div>
                                <div class="text-xs font-medium text-slate-500">
                                    <span x-text="detail.student"></span> (<span x-text="detail.nisn"></span>) • <span x-text="detail.semester"></span>
                                </div>
                                <h3 class="mt-0.5 text-base sm:text-lg font-bold leading-snug text-slate-900" x-text="detail.mapel"></h3>
                                <div class="mt-2 inline-flex items-center gap-2 rounded-xl px-3 py-1 ring-1 ring-inset" :class="detail.badge">
                                    <span class="text-lg font-extrabold leading-none" x-text="detail.score"></span>
                                    <span class="text-xs font-semibold" x-text="detail.label"></span>
                                </div>
                            </div>
                        </template>
                        <template x-if="!detail">
                            <h3 class="text-base font-bold text-slate-900">Detail Capaian Kompetensi</h3>
                        </template>
                    </div>
                    <button
                        type="button"
                        @click="close()"
                        class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition"
                        aria-label="Tutup detail"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="overflow-y-auto p-5 space-y-4 text-sm text-slate-700">
                    <div x-show="loading" class="flex flex-col items-center justify-center gap-3 py-8 text-slate-500">
                        <span class="h-7 w-7 animate-spin rounded-full border-2 border-slate-200 border-t-brand-primary"></span>
                        <span class="text-xs font-medium">Memuat capaian kompetensi...</span>
                    </div>

                    <div x-show="!loading && error" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs sm:text-sm text-rose-700" x-text="error"></div>

                    <template x-if="!loading && !error && detail">
                        <div class="space-y-4">
                            <div x-show="detail.tinggi" class="rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-4">
                                <div class="text-xs font-bold text-emerald-800">Capaian Tertinggi:</div>
                                <p class="mt-1 text-xs sm:text-sm leading-relaxed text-slate-700" x-text="detail.tinggi"></p>
                            </div>

                            <div x-show="detail.bimbing" class="rounded-xl border border-amber-200/80 bg-amber-50/70 p-4">
                                <div class="text-xs font-bold text-amber-800">Perlu Bimbingan:</div>
                                <p class="mt-1 text-xs sm:text-sm leading-relaxed text-slate-700" x-text="detail.bimbing"></p>
                            </div>

                            <p x-show="!detail.tinggi && !detail.bimbing" class="py-4 text-center text-xs text-slate-400">
                                Belum ada catatan capaian kompetensi.
                            </p>
                        </div>
                    </template>
                </div>

                <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-3.5 text-right">
                    <button
                        type="button"
                        @click="close()"
                        class="w-full sm:w-auto rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
