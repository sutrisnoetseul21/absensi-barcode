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
@endphp

<div class="space-y-6">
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
                Nilai akhir e-Rapor khusus siswa di kelas perwalian Anda pada Tahun Ajaran aktif ini.
            </p>
        </div>

        @if ($avgScore !== null)
            <div class="w-full sm:w-auto min-w-[190px] md:min-w-[270px] rounded-2xl bg-gradient-to-br from-brand-secondary to-brand-primary px-6 py-4 md:px-7 md:py-4 text-center sm:text-right md:text-left text-white shadow-lg shadow-brand-primary/25">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-white/85">Rata-Rata Terfilter</div>
                <div class="mt-0.5 md:mt-1 md:flex md:items-center md:justify-between md:gap-4">
                    <div class="text-3xl md:text-4xl font-extrabold leading-tight tracking-tight">{{ number_format($avgScore, 2) }}</div>
                    <div class="mt-1 md:mt-0 text-xs font-semibold text-white/95 md:inline-flex md:items-center md:rounded-xl md:bg-white/20 md:px-3.5 md:py-1.5 md:text-sm md:font-bold md:text-white md:whitespace-nowrap md:ring-1 md:ring-inset md:ring-white/25">{{ $avgStyle['label'] }}</div>
                </div>
            </div>
        @endif
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-4">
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

            <div class="lg:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">Semester (TA Ini)</label>
                <select
                    wire:model.live="selectedSemester"
                    class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-xs transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                >
                    @if (count($semesters) > 1)
                        <option value="">Semua Semester TA Ini</option>
                    @endif
                    @forelse ($semesters as $sid => $label)
                        <option value="{{ $sid }}">{{ $label }}</option>
                    @empty
                        <option value="">Belum ada nilai</option>
                    @endforelse
                </select>
            </div>

            <div class="lg:col-span-3">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">Mata Pelajaran</label>
                <select
                    wire:model.live="selectedMapelId"
                    class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-xs transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                >
                    <option value="">Semua Mapel</option>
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
            </div>

            @if ($hasActiveFilter)
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition"
                >
                    Reset Filter
                </button>
            @endif
        </div>
    </div>

    @if ($rows->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm">
            <p class="text-sm font-medium text-slate-600">Belum ada data nilai rapor untuk filter ini pada Tahun Ajaran {{ $activeYearName ?? 'aktif' }}.</p>
            <p class="mt-1 text-xs text-slate-400">Nilai rapor akan tampil otomatis setelah sekolah melakukan sinkronisasi e-Rapor.</p>
        </div>
    @else
        {{-- Versi Desktop (>= 768px): Tabel dengan Sticky Header Putih Solid, Zebra Tipis, & Badge Seragam --}}
        <div class="hidden md:block rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full border-separate border-spacing-0 text-sm">
                <thead class="text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="sticky top-[63px] z-20 w-12 rounded-tl-2xl border-b border-slate-200 bg-white px-4 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)] before:content-[''] before:pointer-events-none before:absolute before:inset-x-0 before:top-0 before:h-5 before:bg-gray-50 before:-z-10">No</th>
                        <th class="sticky top-[63px] z-20 w-52 lg:w-60 border-b border-slate-200 bg-white px-4 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)]">Siswa</th>
                        <th class="sticky top-[63px] z-20 w-32 border-b border-slate-200 bg-white px-3 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)]">Semester</th>
                        <th class="sticky top-[63px] z-20 w-56 lg:w-64 border-b border-slate-200 bg-white px-4 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)]">Mata Pelajaran</th>
                        <th class="sticky top-[63px] z-20 w-36 border-b border-slate-200 bg-white px-4 py-3.5 text-center font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)]">Nilai Akhir</th>
                        <th class="sticky top-[63px] z-20 rounded-tr-2xl border-b border-slate-200 bg-white px-5 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)] before:content-[''] before:pointer-events-none before:absolute before:inset-x-0 before:top-0 before:h-5 before:bg-gray-50 before:-z-10">Capaian Kompetensi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $idx => $row)
                        @php
                            $style = $classifyScore($row->nilai_akhir);
                            $studentStatus = $row->student?->status ?? 'aktif';
                            $isLast = $loop->last;
                        @endphp
                        <tr class="odd:bg-white even:bg-slate-50/50 hover:bg-slate-100/60 transition-colors">
                            <td class="px-4 py-4 align-top text-xs text-slate-500 {{ $isLast ? '' : 'border-b border-slate-100' }}">
                                {{ ($rows->firstItem() ?? 1) + $idx }}
                            </td>
                            <td class="px-4 py-4 align-top {{ $isLast ? '' : 'border-b border-slate-100' }}">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-semibold text-slate-900">{{ $row->student?->name ?? '-' }}</span>
                                    @if ($studentStatus === 'lulus')
                                        <span class="inline-flex rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">Lulus</span>
                                    @elseif (in_array($studentStatus, ['mutasi', 'mutasi_keluar'], true))
                                        <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700">Mutasi</span>
                                    @endif
                                </div>
                                <div class="mt-0.5 font-mono text-[11px] text-slate-400">
                                    {{ $row->student?->nisn ?? '-' }}
                                    @if ($row->student?->nis)
                                        <span>/ {{ $row->student->nis }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-4 align-top text-xs text-slate-600 {{ $isLast ? '' : 'border-b border-slate-100' }}">
                                {{ $row->semester_label }}
                            </td>
                            <td class="px-4 py-4 align-top font-semibold leading-snug text-slate-800 {{ $isLast ? '' : 'border-b border-slate-100' }}">
                                {{ $row->mataPelajaran?->nama_mapel ?? '-' }}
                            </td>
                            <td class="px-4 py-4 align-top text-center {{ $isLast ? '' : 'border-b border-slate-100' }}">
                                <div class="inline-flex w-[104px] flex-col items-center justify-center rounded-xl px-2 py-1.5 text-center ring-1 ring-inset {{ $style['badge'] }}">
                                    <span class="text-base font-extrabold leading-tight">
                                        {{ $formatScore($row->nilai_akhir) }}
                                    </span>
                                    <span class="mt-0.5 whitespace-nowrap text-[10px] font-semibold leading-tight">
                                        {{ $style['label'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-4 align-top text-xs leading-relaxed text-slate-600 space-y-1.5 {{ $isLast ? '' : 'border-b border-slate-100' }}">
                                @if ($row->deskripsi_tertinggi)
                                    <div>
                                        <span class="font-semibold text-emerald-700">Capaian Tertinggi:</span>
                                        {{ $row->deskripsi_tertinggi }}
                                    </div>
                                @endif
                                @if ($row->deskripsi_bimbingan)
                                    <div>
                                        <span class="font-semibold text-amber-700">Perlu Bimbingan:</span>
                                        {{ $row->deskripsi_bimbingan }}
                                    </div>
                                @endif
                                @if (! $row->deskripsi_tertinggi && ! $row->deskripsi_bimbingan)
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="border-t border-slate-200 bg-slate-50/50 rounded-b-2xl px-4 py-3">
                {{ $rows->links() }}
            </div>
        </div>

        {{-- Versi Mobile (< 768px): Grid Kartu 2 Kolom --}}
        <div
            class="md:hidden space-y-4"
            x-data="{ activeIdx: null }"
            x-on:keydown.escape.window="activeIdx = null"
            wire:key="mobile-wali-rapor-{{ $selectedClassId }}-{{ $selectedSemester }}-{{ $rows->currentPage() }}"
        >
            <p class="text-xs text-slate-500">
                Ketuk kartu untuk melihat detail capaian kompetensi.
            </p>

            <div class="grid grid-cols-2 gap-3">
                @foreach ($rows as $mIdx => $row)
                    @php
                        $style = $classifyScore($row->nilai_akhir);
                        $hasDesc = $row->deskripsi_tertinggi || $row->deskripsi_bimbingan;
                    @endphp
                    <button
                        type="button"
                        @click="activeIdx = {{ $mIdx }}"
                        class="flex flex-col justify-between rounded-2xl border p-3.5 text-left shadow-xs transition active:scale-[0.98] {{ $style['card'] }}"
                    >
                        <div>
                            <div class="text-[11px] font-medium text-slate-500 truncate">
                                {{ $row->student?->name ?? '-' }}
                            </div>
                            <div class="mt-0.5 text-xs font-semibold leading-snug text-slate-800 line-clamp-2 min-h-[2.1rem]">
                                {{ $row->mataPelajaran?->nama_mapel ?? '-' }}
                            </div>
                        </div>

                        <div class="mt-3">
                            <div class="text-3xl font-extrabold leading-none tracking-tight {{ $style['score'] }}">
                                {{ $formatScore($row->nilai_akhir) }}
                            </div>
                            <div class="mt-1 flex items-center justify-between gap-1">
                                <span class="text-[11px] font-semibold {{ $style['pred'] }}">
                                    {{ $style['label'] }}
                                </span>
                                @if ($hasDesc)
                                    <span class="text-[10px] font-medium text-slate-400">Detail ›</span>
                                @endif
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="pt-1">
                {{ $rows->links() }}
            </div>

            {{-- Bottom Sheet / Modal Detail Mobile --}}
            <div
                x-show="activeIdx !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 backdrop-blur-[2px]"
                @click.self="activeIdx = null"
            >
                <div class="w-full max-w-md rounded-t-3xl bg-white shadow-2xl overflow-hidden max-h-[85dvh] flex flex-col">
                    @foreach ($rows as $mIdx => $row)
                        @php $style = $classifyScore($row->nilai_akhir); @endphp
                        <div x-show="activeIdx === {{ $mIdx }}" class="flex flex-col max-h-[85dvh]">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-5">
                                <div class="min-w-0">
                                    <div class="text-xs font-medium text-slate-500">{{ $row->student?->name ?? '-' }} • {{ $row->semester_label }}</div>
                                    <h3 class="mt-0.5 text-base font-bold leading-snug text-slate-900">
                                        {{ $row->mataPelajaran?->nama_mapel ?? '-' }}
                                    </h3>
                                    <div class="mt-2 inline-flex items-center gap-2 rounded-xl px-3 py-1 ring-1 ring-inset {{ $style['badge'] }}">
                                        <span class="text-lg font-extrabold leading-none">{{ $formatScore($row->nilai_akhir) }}</span>
                                        <span class="text-xs font-semibold">{{ $style['label'] }}</span>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="activeIdx = null"
                                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition"
                                    aria-label="Tutup detail"
                                >
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </div>

                            <div class="overflow-y-auto p-5 space-y-4 text-sm text-slate-700">
                                @if ($row->deskripsi_tertinggi)
                                    <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-3.5">
                                        <div class="text-xs font-bold text-emerald-800">Capaian Tertinggi:</div>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $row->deskripsi_tertinggi }}</p>
                                    </div>
                                @endif

                                @if ($row->deskripsi_bimbingan)
                                    <div class="rounded-xl border border-amber-200/80 bg-amber-50/70 p-3.5">
                                        <div class="text-xs font-bold text-amber-800">Perlu Bimbingan:</div>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $row->deskripsi_bimbingan }}</p>
                                    </div>
                                @endif

                                @if (! $row->deskripsi_tertinggi && ! $row->deskripsi_bimbingan)
                                    <p class="text-xs text-slate-400 text-center py-4">Belum ada catatan capaian kompetensi.</p>
                                @endif
                            </div>

                            <div class="border-t border-slate-100 p-4">
                                <button
                                    type="button"
                                    @click="activeIdx = null"
                                    class="w-full rounded-xl bg-slate-900 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition"
                                >
                                    Tutup
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
