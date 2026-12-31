<x-filament-panels::page>
    @php
        $summary = $this->summaryStats;
        $rows = $this->nilaiRows;

        $classifyScore = function ($score): array {
            if ($score === null) {
                return [
                    'label' => '-',
                    'badge' => 'bg-gray-100 text-gray-600 ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700',
                    'text'  => 'text-gray-500 dark:text-gray-400',
                    'pill'  => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
                ];
            }

            $num = (float) $score;

            if ($num >= 90) {
                return [
                    'label' => 'Sangat Baik',
                    'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-800',
                    'text'  => 'text-emerald-600 dark:text-emerald-400',
                    'pill'  => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300',
                ];
            }

            if ($num >= 85) {
                return [
                    'label' => 'Baik',
                    'badge' => 'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:ring-blue-800',
                    'text'  => 'text-blue-600 dark:text-blue-400',
                    'pill'  => 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300',
                ];
            }

            return [
                'label' => 'Cukup',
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

    <div class="space-y-5">
        {{-- Ringkasan Statistik --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-900">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Total Baris Nilai</div>
                    <div class="mt-1.5 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">{{ number_format($summary['total_rows']) }}</div>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <x-filament::icon icon="heroicon-o-document-text" class="h-6 w-6" />
                </div>
            </div>

            <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-900">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Jumlah Siswa</div>
                    <div class="mt-1.5 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">{{ number_format($summary['total_students']) }}</div>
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
                        <option value="">Semua Kelas</option>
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
                </div>

                @if ($hasActiveFilter)
                    <x-filament::button size="xs" color="gray" icon="heroicon-m-arrow-path" wire:click="resetFilters">
                        Reset Filter
                    </x-filament::button>
                @endif
            </div>
        </div>

        {{-- Tabel Nilai Rapor --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-900">
            @if ($rows->isEmpty())
                <div class="p-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800">
                        <x-filament::icon icon="heroicon-o-academic-cap" class="h-6 w-6" />
                    </div>
                    <p class="mt-3 text-sm font-semibold text-gray-700 dark:text-gray-200">Tidak ada data nilai rapor</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Coba ubah kata kunci pencarian atau filter semester/kelas/mapel.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500 dark:bg-gray-800/80 dark:text-gray-400">
                            <tr>
                                <th class="w-12 px-4 py-3.5 text-left font-semibold">No</th>
                                <th class="min-w-[200px] px-4 py-3.5 text-left font-semibold">Siswa</th>
                                <th class="w-20 px-3 py-3.5 text-center font-semibold">Kelas</th>
                                <th class="w-36 px-3 py-3.5 text-left font-semibold">Semester</th>
                                <th class="min-w-[210px] px-4 py-3.5 text-left font-semibold">Mata Pelajaran</th>
                                <th class="w-32 px-4 py-3.5 text-center font-semibold">Nilai Akhir</th>
                                <th class="min-w-[300px] px-4 py-3.5 text-left font-semibold">Deskripsi Capaian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($rows as $idx => $row)
                                @php
                                    $style = $classifyScore($row->nilai_akhir);
                                    $studentStatus = $row->student?->status ?? 'aktif';
                                @endphp
                                <tr class="odd:bg-white even:bg-gray-50/50 hover:bg-gray-100/60 transition-colors dark:odd:bg-gray-900 dark:even:bg-gray-800/30 dark:hover:bg-gray-800/60">
                                    <td class="px-4 py-3.5 align-top text-xs text-gray-500 dark:text-gray-400">
                                        {{ ($rows->firstItem() ?? 1) + $idx }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-semibold text-gray-900 dark:text-white">{{ $row->student?->name ?? '-' }}</span>
                                            @if ($studentStatus === 'lulus')
                                                <span class="inline-flex rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">
                                                    Lulus
                                                </span>
                                            @elseif (in_array($studentStatus, ['mutasi', 'mutasi_keluar'], true))
                                                <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-900/50 dark:text-rose-300">
                                                    Mutasi
                                                </span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 font-mono text-[11px] text-gray-500 dark:text-gray-400">
                                            {{ $row->student?->nisn ?? '-' }}
                                            @if ($row->student?->nis)
                                                <span class="text-gray-400">/ {{ $row->student->nis }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 align-top text-center">
                                        <span class="inline-flex rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            {{ $row->kelas?->name ?? $row->nama_rombel ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 align-top text-xs text-gray-600 dark:text-gray-300">
                                        {{ $row->semester_label }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-xs font-semibold leading-snug text-gray-800 dark:text-gray-200">
                                        {{ $row->mataPelajaran?->nama_mapel ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 align-top text-center">
                                        <div class="inline-flex w-[96px] flex-col items-center justify-center rounded-xl px-2 py-1.5 text-center ring-1 ring-inset {{ $style['badge'] }}">
                                            <span class="text-base font-extrabold leading-tight">
                                                {{ $formatScore($row->nilai_akhir) }}
                                            </span>
                                            <span class="mt-0.5 whitespace-nowrap text-[10px] font-semibold leading-tight">
                                                {{ $style['label'] }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-xs leading-relaxed text-gray-600 dark:text-gray-300 space-y-1.5">
                                        @if ($row->deskripsi_tertinggi)
                                            <div>
                                                <span class="font-semibold text-emerald-700 dark:text-emerald-400">Capaian Tertinggi:</span>
                                                {{ $row->deskripsi_tertinggi }}
                                            </div>
                                        @endif
                                        @if ($row->deskripsi_bimbingan)
                                            <div>
                                                <span class="font-semibold text-amber-700 dark:text-amber-400">Perlu Bimbingan:</span>
                                                {{ $row->deskripsi_bimbingan }}
                                            </div>
                                        @endif
                                        @if (! $row->deskripsi_tertinggi && ! $row->deskripsi_bimbingan)
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-200 bg-gray-50/50 px-4 py-3 dark:border-gray-700 dark:bg-gray-800/30">
                    {{ $rows->links() }}
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
