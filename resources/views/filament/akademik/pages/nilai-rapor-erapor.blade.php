<x-filament-panels::page>
    @php
        $summary = $this->summaryStats;
        $rows = $this->nilaiRows;
    @endphp

    {{-- Ringkasan Statistik --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Baris Nilai</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['total_rows']) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Jumlah Siswa</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['total_students']) }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Rata-Rata Nilai Akhir</div>
            <div class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">
                {{ $summary['average_score'] !== null ? number_format($summary['average_score'], 2) : '-' }}
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Cari Siswa (Nama / NISN / NIS)</label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Ketik nama siswa atau NISN..."
                    class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Semester</label>
                <select
                    wire:model.live="semesterFilter"
                    class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                    <option value="">Semua Semester</option>
                    @foreach ($this->semesterOptions as $sid => $label)
                        <option value="{{ $sid }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Kelas</label>
                <select
                    wire:model.live="classFilter"
                    class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                    <option value="">Semua Kelas</option>
                    @foreach ($this->classOptions as $cId => $cName)
                        <option value="{{ $cId }}">{{ $cName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Mata Pelajaran</label>
                <select
                    wire:model.live="mapelFilter"
                    class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                    <option value="">Semua Mapel</option>
                    @foreach ($this->mapelOptions as $mId => $mName)
                        <option value="{{ $mId }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($search !== '' || $semesterFilter !== '' || $classFilter !== '' || $mapelFilter !== '')
            <div class="mt-3 flex justify-end">
                <x-filament::button size="xs" color="gray" wire:click="resetFilters">
                    Reset Filter
                </x-filament::button>
            </div>
        @endif
    </div>

    {{-- Tabel Nilai Rapor --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        @if ($rows->isEmpty())
            <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                Belum ada data nilai rapor yang cocok dengan filter.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800/60">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Siswa</th>
                            <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Kelas</th>
                            <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Semester</th>
                            <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Mata Pelajaran</th>
                            <th class="px-4 py-3 text-center font-semibold uppercase text-gray-500">Nilai Akhir</th>
                            <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Deskripsi Capaian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($rows as $row)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $row->student?->name ?? '-' }}</div>
                                    <div class="font-mono text-[11px] text-gray-500">{{ $row->student?->nisn ?? '-' }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-700 dark:text-gray-300">
                                    {{ $row->kelas?->name ?? $row->nama_rombel ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $row->semester_label }}
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-200">
                                    {{ $row->mataPelajaran?->nama_mapel ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span class="inline-flex rounded-lg bg-amber-100 px-2.5 py-1 text-sm font-bold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                        {{ $row->nilai_akhir !== null ? rtrim(rtrim(number_format((float) $row->nilai_akhir, 2), '0'), '.') : '-' }}
                                    </span>
                                </td>
                                <td class="max-w-md px-4 py-3 text-[11px] text-gray-600 dark:text-gray-300 space-y-1">
                                    @if ($row->deskripsi_tertinggi)
                                        <div><span class="font-semibold text-emerald-700 dark:text-emerald-400">Capaian:</span> {{ \Illuminate\Support\Str::limit($row->deskripsi_tertinggi, 140) }}</div>
                                    @endif
                                    @if ($row->deskripsi_bimbingan)
                                        <div><span class="font-semibold text-amber-700 dark:text-amber-400">Bimbingan:</span> {{ \Illuminate\Support\Str::limit($row->deskripsi_bimbingan, 140) }}</div>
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

            <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
