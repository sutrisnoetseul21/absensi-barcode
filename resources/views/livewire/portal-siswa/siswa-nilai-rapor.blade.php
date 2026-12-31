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

    $formatScore = function ($score): string {
        if ($score === null) {
            return '-';
        }

        return rtrim(rtrim(number_format((float) $score, 2), '0'), '.');
    };

    $avgStyle = $classifyScore($avgScore);
    $mobileNilais = $nilais->sortByDesc(fn ($n) => $n->nilai_akhir !== null ? (float) $n->nilai_akhir : -1)->values();
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 md:flex-nowrap md:justify-start md:gap-8 lg:gap-10">
        <div class="md:max-w-lg">
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Nilai Rapor</h1>
            <p class="mt-1 text-sm text-slate-500">
                Nilai akhir mata pelajaran hasil e-Rapor untuk <strong>{{ $siswa->name }}</strong> ({{ $siswa->nisn }}).
            </p>
        </div>

        @if ($avgScore !== null)
            <div class="w-full sm:w-auto min-w-[190px] md:min-w-[270px] rounded-2xl bg-gradient-to-br from-brand-secondary to-brand-primary px-6 py-4 md:px-7 md:py-4 text-center sm:text-right md:text-left text-white shadow-lg shadow-brand-primary/25">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-white/85">Rata-Rata Semester</div>
                <div class="mt-0.5 md:mt-1 md:flex md:items-center md:justify-between md:gap-4">
                    <div class="text-3xl md:text-4xl font-extrabold leading-tight tracking-tight">{{ number_format($avgScore, 2) }}</div>
                    <div class="mt-1 md:mt-0 text-xs font-semibold text-white/95 md:inline-flex md:items-center md:rounded-xl md:bg-white/20 md:px-3.5 md:py-1.5 md:text-sm md:font-bold md:text-white md:whitespace-nowrap md:ring-1 md:ring-inset md:ring-white/25">{{ $avgStyle['label'] }}</div>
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
        {{-- Pilih Semester --}}
        <div class="flex flex-wrap items-center gap-2">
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
                        @php
                            $style = $classifyScore($item->nilai_akhir);
                        @endphp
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

        {{-- Versi Desktop (>= 768px): Tabel Tetap dengan Sticky Header, Zebra Tipis, Badge Warna, & Kolom Mapel Lebih Lebar --}}
        <div class="hidden md:block rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full border-separate border-spacing-0 text-sm">
                <thead class="text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="sticky top-[63px] z-20 w-12 rounded-tl-2xl border-b border-slate-200 bg-white px-4 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)] before:content-[''] before:pointer-events-none before:absolute before:inset-x-0 before:top-0 before:h-5 before:bg-gray-50 before:-z-10">No</th>
                        <th class="sticky top-[63px] z-20 w-64 lg:w-72 border-b border-slate-200 bg-white px-5 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)]">Mata Pelajaran</th>
                        <th class="sticky top-[63px] z-20 w-36 border-b border-slate-200 bg-white px-4 py-3.5 text-center font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)]">Nilai Akhir</th>
                        <th class="sticky top-[63px] z-20 rounded-tr-2xl border-b border-slate-200 bg-white px-5 py-3.5 text-left font-semibold shadow-[0_3px_6px_-2px_rgba(15,23,42,0.08)] before:content-[''] before:pointer-events-none before:absolute before:inset-x-0 before:top-0 before:h-5 before:bg-gray-50 before:-z-10">Capaian Kompetensi</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @foreach ($nilais as $idx => $item)
                        @php
                            $style = $classifyScore($item->nilai_akhir);
                            $isLast = $loop->last;
                        @endphp
                        <tr class="odd:bg-white even:bg-slate-50/50 hover:bg-slate-100/60 transition-colors">
                            <td class="px-4 py-4 align-top text-slate-500 {{ $isLast ? 'rounded-bl-2xl' : 'border-b border-slate-100' }}">
                                {{ $idx + 1 }}
                            </td>
                            <td class="px-5 py-4 align-top font-semibold text-slate-900 leading-snug {{ $isLast ? '' : 'border-b border-slate-100' }}">
                                {{ $item->mataPelajaran?->nama_mapel ?? '-' }}
                            </td>
                            <td class="px-4 py-4 align-top text-center {{ $isLast ? '' : 'border-b border-slate-100' }}">
                                <div class="inline-flex w-[104px] flex-col items-center justify-center rounded-xl px-2 py-1.5 text-center ring-1 ring-inset {{ $style['badge'] }}">
                                    <span class="text-base font-extrabold leading-tight">
                                        {{ $formatScore($item->nilai_akhir) }}
                                    </span>
                                    <span class="mt-0.5 whitespace-nowrap text-[10px] font-semibold leading-tight">
                                        {{ $style['label'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-4 align-top text-xs leading-relaxed text-slate-600 space-y-1.5 {{ $isLast ? 'rounded-br-2xl' : 'border-b border-slate-100' }}">
                                @if ($item->deskripsi_tertinggi)
                                    <div>
                                        <span class="font-semibold text-emerald-700">Capaian Tertinggi:</span>
                                        {{ $item->deskripsi_tertinggi }}
                                    </div>
                                @endif
                                @if ($item->deskripsi_bimbingan)
                                    <div>
                                        <span class="font-semibold text-amber-700">Perlu Bimbingan:</span>
                                        {{ $item->deskripsi_bimbingan }}
                                    </div>
                                @endif
                                @if (! $item->deskripsi_tertinggi && ! $item->deskripsi_bimbingan)
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
