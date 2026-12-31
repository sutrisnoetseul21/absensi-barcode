<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Nilai Rapor Kelas (Wali Kelas)</h1>
            <p class="mt-1 text-sm text-slate-500">
                Riwayat nilai akhir e-Rapor khusus siswa di kelas perwalian Anda.
            </p>
        </div>

        @if ($avgScore !== null)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-right">
                <div class="text-xs font-medium text-amber-700">Rata-Rata Terfilter</div>
                <div class="text-2xl font-extrabold text-amber-900">{{ number_format($avgScore, 2) }}</div>
            </div>
        @endif
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600">Cari Siswa (Nama / NISN)</label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Ketik nama atau NISN..."
                    class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600">Kelas Perwalian</label>
                <select
                    wire:model.live="selectedClassId"
                    class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                >
                    @foreach ($classes as $cId => $cName)
                        <option value="{{ $cId }}">{{ $cName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600">Semester</label>
                <select
                    wire:model.live="selectedSemester"
                    class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                >
                    <option value="">Semua Semester</option>
                    @foreach ($semesters as $sid => $label)
                        <option value="{{ $sid }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600">Mata Pelajaran</label>
                <select
                    wire:model.live="selectedMapelId"
                    class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                >
                    <option value="">Semua Mapel</option>
                    @foreach ($mapels as $mId => $mName)
                        <option value="{{ $mId }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Tabel Nilai --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($rows->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">
                Belum ada data nilai rapor untuk filter ini.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3.5 text-left font-semibold">Siswa</th>
                            <th class="px-4 py-3.5 text-left font-semibold">Semester</th>
                            <th class="px-4 py-3.5 text-left font-semibold">Mata Pelajaran</th>
                            <th class="px-4 py-3.5 text-center font-semibold">Nilai Akhir</th>
                            <th class="px-4 py-3.5 text-left font-semibold">Capaian Kompetensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $row->student?->name ?? '-' }}</div>
                                    <div class="font-mono text-xs text-slate-400">{{ $row->student?->nisn ?? '-' }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                    {{ $row->semester_label }}
                                </td>
                                <td class="px-4 py-3.5 font-medium text-slate-800">
                                    {{ $row->mataPelajaran?->nama_mapel ?? '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex rounded-xl bg-amber-100 px-3 py-1 text-sm font-extrabold text-amber-800">
                                        {{ $row->nilai_akhir !== null ? rtrim(rtrim(number_format((float) $row->nilai_akhir, 2), '0'), '.') : '-' }}
                                    </span>
                                </td>
                                <td class="max-w-md px-4 py-3.5 text-xs text-slate-600 space-y-1">
                                    @if ($row->deskripsi_tertinggi)
                                        <div><span class="font-semibold text-emerald-700">Capaian:</span> {{ \Illuminate\Support\Str::limit($row->deskripsi_tertinggi, 130) }}</div>
                                    @endif
                                    @if ($row->deskripsi_bimbingan)
                                        <div><span class="font-semibold text-amber-700">Bimbingan:</span> {{ \Illuminate\Support\Str::limit($row->deskripsi_bimbingan, 130) }}</div>
                                    @endif
                                    @if (! $row->deskripsi_tertinggi && ! $row->deskripsi_bimbingan)
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-4 py-3">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</div>
