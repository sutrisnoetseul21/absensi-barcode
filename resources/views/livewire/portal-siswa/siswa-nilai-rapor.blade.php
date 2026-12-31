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

    $mobileAvgStyle = $classifyScore($avgScore);
    $desktopAvgValue = count($semesterMeta) > 1 ? $overallAvg : $avgScore;
    $desktopAvgLabel = count($semesterMeta) > 1 ? 'Rata-Rata Keseluruhan' : 'Rata-Rata Semester';
    $desktopAvgStyle = $classifyScore($desktopAvgValue);

    $mobileNilais = $nilais->sortByDesc(fn ($n) => $n->nilai_akhir !== null ? (float) $n->nilai_akhir : -1)->values();
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 md:flex-nowrap md:justify-start md:gap-8 lg:gap-10">
        <div class="md:max-w-lg">
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Nilai Rapor</h1>
            <p class="mt-1 text-sm text-slate-500">
                Rekap nilai akhir mata pelajaran hasil e-Rapor untuk <strong>{{ $siswa->name }}</strong> ({{ $siswa->nisn }}).
            </p>
        </div>

        {{-- Kartu Rata-Rata Mobile (< 768px) --}}
        @if ($avgScore !== null)
            <div class="md:hidden w-full sm:w-auto min-w-[190px] rounded-2xl bg-gradient-to-br from-brand-secondary to-brand-primary px-6 py-4 text-center sm:text-right text-white shadow-lg shadow-brand-primary/25">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-white/85">Rata-Rata Semester</div>
                <div class="mt-0.5 text-3xl font-extrabold leading-tight tracking-tight">{{ number_format($avgScore, 2) }}</div>
                <div class="mt-1 text-xs font-semibold text-white/95">{{ $mobileAvgStyle['label'] }}</div>
            </div>
        @endif

        {{-- Kartu Rata-Rata Desktop (>= 768px) --}}
        @if ($desktopAvgValue !== null)
            <div class="hidden md:block min-w-[280px] rounded-2xl bg-gradient-to-br from-brand-secondary to-brand-primary px-7 py-4 text-left text-white shadow-lg shadow-brand-primary/25">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-white/85">{{ $desktopAvgLabel }}</div>
                <div class="mt-1 flex items-center justify-between gap-4">
                    <div class="text-4xl font-extrabold leading-tight tracking-tight">{{ number_format($desktopAvgValue, 2) }}</div>
                    <div class="inline-flex items-center whitespace-nowrap rounded-xl bg-white/20 px-3.5 py-1.5 text-sm font-bold text-white ring-1 ring-inset ring-white/25">{{ $desktopAvgStyle['label'] }}</div>
                </div>
            </div>
        @endif
    </div>

    @if (empty($availableSemesters))
        <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm">
            <p class="text-sm font-medium text-slate-600">Belum ada data nilai rapor yang tersedia untuk akun Anda.</p>
            <p class="mt-1 text-xs text-slate-400">Nilai rapor akan tampil otomatis setelah sekolah melakukan sinkronisasi e-Rapor.</p>
        </div>
    @else
        {{-- Pemilih Semester (Khusus Mobile — di Desktop semua semester langsung tampil dalam 1 tabel matriks!) --}}
        <div class="md:hidden flex flex-wrap items-center gap-2">
            @foreach ($availableSemesters as $sid => $label)
                <button
                    type="button"
                    wire:click="selectSemester('{{ $sid }}')"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition {{ $selectedSemester === $sid ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Versi Mobile (< 768px): Grid Kartu 2 Kolom (Urut Nilai Tertinggi → Terendah) --}}
        <div
            class="md:hidden"
            x-data="{ activeIdx: null }"
            x-on:keydown.escape.window="activeIdx = null"
            wire:key="mobile-rapor-{{ $selectedSemester }}"
        >
            <p class="mb-2.5 text-xs text-slate-500">
                Ketuk kartu mata pelajaran untuk melihat capaian kompetensi.
            </p>

            <div class="grid grid-cols-2 gap-3">
                @foreach ($mobileNilais as $mIdx => $item)
                    @php
                        $style = $classifyScore($item->nilai_akhir);
                        $hasDesc = $item->deskripsi_tertinggi || $item->deskripsi_bimbingan;
                    @endphp
                    <button
                        type="button"
                        @click="activeIdx = {{ $mIdx }}"
                        class="flex flex-col justify-between rounded-2xl border p-3.5 text-left shadow-xs transition active:scale-[0.98] {{ $style['card'] }}"
                    >
                        <div class="text-xs font-semibold leading-snug text-slate-800 line-clamp-2 min-h-[2.1rem]">
                            {{ $item->mataPelajaran?->nama_mapel ?? '-' }}
                        </div>

                        <div class="mt-3">
                            <div class="text-3xl font-extrabold leading-none tracking-tight {{ $style['score'] }}">
                                {{ $formatScore($item->nilai_akhir) }}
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

            {{-- Modal / Bottom Sheet Detail Capaian Kompetensi (Mobile) --}}
            <div
                x-show="activeIdx !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-0 sm:p-4"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click.self="activeIdx = null"
            >
                <div
                    class="w-full max-w-md rounded-t-3xl sm:rounded-2xl bg-white shadow-2xl overflow-hidden max-h-[85dvh] flex flex-col"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-y-8 opacity-0"
                    x-transition:enter-end="translate-y-0 opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-y-0 opacity-100"
                    x-transition:leave-end="translate-y-8 opacity-0"
                >
                    @foreach ($mobileNilais as $mIdx => $item)
                        @php $style = $classifyScore($item->nilai_akhir); @endphp
                        <div x-show="activeIdx === {{ $mIdx }}" class="flex flex-col max-h-[85dvh]">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-5">
                                <div class="min-w-0">
                                    <h3 class="text-base font-bold leading-snug text-slate-900">
                                        {{ $item->mataPelajaran?->nama_mapel ?? '-' }}
                                    </h3>
                                    <div class="mt-2 inline-flex items-center gap-2 rounded-xl px-3 py-1 ring-1 ring-inset {{ $style['badge'] }}">
                                        <span class="text-lg font-extrabold leading-none">{{ $formatScore($item->nilai_akhir) }}</span>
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
                                @if ($item->deskripsi_tertinggi)
                                    <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-3.5">
                                        <div class="text-xs font-bold text-emerald-800">Capaian Tertinggi:</div>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $item->deskripsi_tertinggi }}</p>
                                    </div>
                                @endif

                                @if ($item->deskripsi_bimbingan)
                                    <div class="rounded-xl border border-amber-200/80 bg-amber-50/70 p-3.5">
                                        <div class="text-xs font-bold text-amber-800">Perlu Bimbingan:</div>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $item->deskripsi_bimbingan }}</p>
                                    </div>
                                @endif

                                @if (! $item->deskripsi_tertinggi && ! $item->deskripsi_bimbingan)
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

        {{-- Versi Desktop (>= 768px): Matriks Nilai Lintas Semester (Opsi A — Klik Angka untuk Detail Capaian) --}}
        @php
            $cellItems = [];
        @endphp
        <div
            class="hidden md:block space-y-3"
            x-data="{ activeCell: null }"
            x-on:keydown.escape.window="activeCell = null"
        >
            {{-- Legenda & Petunjuk Klik --}}
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <div class="flex flex-wrap items-center gap-3.5">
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
                <div class="inline-flex items-center gap-1.5 text-slate-500">
                    <svg class="h-4 w-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>Klik angka nilai untuk melihat capaian kompetensi.</span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <table class="w-full border-separate border-spacing-0 text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="sticky top-[63px] z-20 w-12 rounded-tl-2xl border-b border-slate-200 bg-white px-4 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)] before:content-[''] before:pointer-events-none before:absolute before:inset-x-0 before:top-0 before:h-5 before:bg-gray-50 before:-z-10">No</th>
                            <th class="sticky top-[63px] z-20 min-w-[260px] border-b border-slate-200 bg-white px-5 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)]">Mata Pelajaran</th>
                            @foreach ($semesterMeta as $sid => $meta)
                                <th class="sticky top-[63px] z-20 w-36 border-b border-slate-200 bg-white px-3 py-3 text-center font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)] @if ($loop->last && count($semesterMeta) <= 1) rounded-tr-2xl before:content-[''] before:pointer-events-none before:absolute before:inset-x-0 before:top-0 before:h-5 before:bg-gray-50 before:-z-10 @endif">
                                    <div class="text-slate-800">{{ $meta['year'] }}</div>
                                    @if ($meta['term'] !== '')
                                        <div class="mt-0.5 text-[10px] font-medium text-slate-400">{{ $meta['term'] }}</div>
                                    @endif
                                </th>
                            @endforeach
                            @if (count($semesterMeta) > 1)
                                <th class="sticky top-[63px] z-20 w-32 rounded-tr-2xl border-b border-slate-200 bg-white px-4 py-3.5 text-center font-semibold text-indigo-700 shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)] before:content-[''] before:pointer-events-none before:absolute before:inset-x-0 before:top-0 before:h-5 before:bg-gray-50 before:-z-10">Rata-Rata</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($matrixRows as $rIdx => $row)
                            @php
                                $prevScore = null;
                            @endphp
                            <tr class="odd:bg-white even:bg-slate-50/50 hover:bg-slate-100/60 transition-colors">
                                <td class="border-b border-slate-100 px-4 py-3.5 text-slate-500">
                                    {{ $rIdx + 1 }}
                                </td>
                                <td class="border-b border-slate-100 px-5 py-3.5 font-semibold leading-snug text-slate-900">
                                    {{ $row['mapel_name'] }}
                                </td>

                                @foreach ($semesterMeta as $sid => $meta)
                                    @php
                                        $cell = $row['scores'][$sid] ?? null;
                                        $style = $classifyScore($cell?->nilai_akhir);
                                        $delta = null;
                                        if ($cell && $cell->nilai_akhir !== null) {
                                            $currScore = (float) $cell->nilai_akhir;
                                            if ($prevScore !== null) {
                                                if ($currScore > $prevScore) {
                                                    $delta = 'up';
                                                } elseif ($currScore < $prevScore) {
                                                    $delta = 'down';
                                                }
                                            }
                                            $prevScore = $currScore;
                                        }
                                        $cellKey = null;
                                        if ($cell) {
                                            $cellKey = "{$rIdx}-{$sid}";
                                            $cellItems[$cellKey] = [
                                                'mapel'    => $row['mapel_name'],
                                                'semester' => $meta['full'],
                                                'score'    => $formatScore($cell->nilai_akhir),
                                                'style'    => $style,
                                                'tinggi'   => $cell->deskripsi_tertinggi,
                                                'bimbing'  => $cell->deskripsi_bimbingan,
                                            ];
                                        }
                                    @endphp
                                    <td class="border-b border-slate-100 px-3 py-3 text-center">
                                        @if ($cell && $cell->nilai_akhir !== null)
                                            <button
                                                type="button"
                                                @click="activeCell = '{{ $cellKey }}'"
                                                title="Klik untuk melihat capaian kompetensi {{ $row['mapel_name'] }} ({{ $meta['full'] }})"
                                                class="group inline-flex w-[88px] flex-col items-center justify-center rounded-xl px-2 py-1.5 text-center ring-1 ring-inset transition hover:scale-[1.03] hover:shadow-sm cursor-pointer {{ $style['badge'] }}"
                                            >
                                                <span class="flex items-center gap-1 text-base font-extrabold leading-tight">
                                                    <span>{{ $formatScore($cell->nilai_akhir) }}</span>
                                                    @if ($delta === 'up')
                                                        <span class="text-[10px] text-emerald-600" title="Naik dari semester sebelumnya">▲</span>
                                                    @elseif ($delta === 'down')
                                                        <span class="text-[10px] text-rose-500" title="Turun dari semester sebelumnya">▼</span>
                                                    @endif
                                                </span>
                                                <span class="mt-0.5 whitespace-nowrap text-[10px] font-semibold leading-tight opacity-90">
                                                    {{ $style['label'] }}
                                                </span>
                                            </button>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                @endforeach

                                @if (count($semesterMeta) > 1)
                                    @php $rowAvgStyle = $classifyScore($row['avg']); @endphp
                                    <td class="border-b border-slate-100 px-4 py-3 text-center">
                                        <span class="inline-flex w-[72px] justify-center rounded-lg bg-slate-100 px-2 py-1 text-sm font-bold text-slate-800">
                                            {{ $row['avg'] !== null ? number_format($row['avg'], 1) : '-' }}
                                        </span>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 font-semibold">
                            <td class="rounded-bl-2xl px-4 py-3.5"></td>
                            <td class="px-5 py-3.5 text-xs uppercase tracking-wider text-slate-600">
                                Rata-Rata Semester
                            </td>
                            @foreach ($semesterMeta as $sid => $meta)
                                @php
                                    $smtAvg = $semesterAverages[$sid] ?? null;
                                    $smtStyle = $classifyScore($smtAvg);
                                @endphp
                                <td class="px-3 py-3.5 text-center {{ $loop->last && count($semesterMeta) <= 1 ? 'rounded-br-2xl' : '' }}">
                                    <span class="inline-flex w-[88px] justify-center rounded-xl px-2 py-1 text-sm font-extrabold ring-1 ring-inset {{ $smtStyle['badge'] }}">
                                        {{ $smtAvg !== null ? number_format($smtAvg, 1) : '-' }}
                                    </span>
                                </td>
                            @endforeach
                            @if (count($semesterMeta) > 1)
                                <td class="rounded-br-2xl px-4 py-3.5 text-center">
                                    <span class="inline-flex w-[72px] justify-center rounded-xl bg-gradient-to-br from-brand-secondary to-brand-primary px-2 py-1 text-sm font-extrabold text-white shadow-xs">
                                        {{ $overallAvg !== null ? number_format($overallAvg, 1) : '-' }}
                                    </span>
                                </td>
                            @endif
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Modal Detail Capaian Kompetensi Desktop (muncul saat angka nilai diklik) --}}
            <div
                x-show="activeCell !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click.self="activeCell = null"
            >
                <div
                    class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden max-h-[85dvh] flex flex-col"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="scale-95 opacity-0"
                    x-transition:enter-end="scale-100 opacity-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="scale-100 opacity-100"
                    x-transition:leave-end="scale-95 opacity-0"
                >
                    @foreach ($cellItems as $cKey => $detail)
                        <div x-show="activeCell === '{{ $cKey }}'" class="flex flex-col max-h-[85dvh]">
                            <div class="flex items-start justify-between gap-4 border-b border-slate-100 p-5">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-slate-500">{{ $detail['semester'] }}</div>
                                    <h3 class="mt-0.5 text-lg font-bold leading-snug text-slate-900">
                                        {{ $detail['mapel'] }}
                                    </h3>
                                    <div class="mt-2.5 inline-flex items-center gap-2 rounded-xl px-3.5 py-1 ring-1 ring-inset {{ $detail['style']['badge'] }}">
                                        <span class="text-xl font-extrabold leading-none">{{ $detail['score'] }}</span>
                                        <span class="text-xs font-semibold">{{ $detail['style']['label'] }}</span>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="activeCell = null"
                                    class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition"
                                    aria-label="Tutup detail"
                                >
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </div>

                            <div class="overflow-y-auto p-5 space-y-4 text-sm text-slate-700">
                                @if ($detail['tinggi'])
                                    <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-4">
                                        <div class="text-xs font-bold text-emerald-800">Capaian Tertinggi:</div>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $detail['tinggi'] }}</p>
                                    </div>
                                @endif

                                @if ($detail['bimbing'])
                                    <div class="rounded-xl border border-amber-200/80 bg-amber-50/70 p-4">
                                        <div class="text-xs font-bold text-amber-800">Perlu Bimbingan:</div>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $detail['bimbing'] }}</p>
                                    </div>
                                @endif

                                @if (! $detail['tinggi'] && ! $detail['bimbing'])
                                    <p class="py-4 text-center text-xs text-slate-400">Belum ada catatan capaian kompetensi.</p>
                                @endif
                            </div>

                            <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-3.5 text-right">
                                <button
                                    type="button"
                                    @click="activeCell = null"
                                    class="rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition"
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
