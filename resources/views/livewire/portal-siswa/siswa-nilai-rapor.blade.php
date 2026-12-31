<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Nilai Rapor</h1>
            <p class="mt-1 text-sm text-slate-500">
                Nilai akhir mata pelajaran hasil e-Rapor untuk <strong>{{ $siswa->name }}</strong> ({{ $siswa->nisn }}).
            </p>
        </div>

        @if ($avgScore !== null)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-right">
                <div class="text-xs font-medium text-amber-700">Rata-Rata Semester</div>
                <div class="text-2xl font-extrabold text-amber-900">{{ number_format($avgScore, 2) }}</div>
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

        {{-- Tabel Nilai Rapor --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 text-left font-semibold">No</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Mata Pelajaran</th>
                            <th class="px-5 py-3.5 text-center font-semibold">Nilai Akhir</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Capaian Kompetensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($nilais as $idx => $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 text-slate-500">{{ $idx + 1 }}</td>
                                <td class="px-5 py-4 font-semibold text-slate-900">
                                    {{ $item->mataPelajaran?->nama_mapel ?? '-' }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex rounded-xl bg-amber-100 px-3 py-1 text-base font-extrabold text-amber-800">
                                        {{ $item->nilai_akhir !== null ? rtrim(rtrim(number_format((float) $item->nilai_akhir, 2), '0'), '.') : '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600 space-y-1.5">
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
        </div>
    @endif
</div>
