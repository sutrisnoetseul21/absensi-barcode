<div class="space-y-6 mb-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900">Perkembangan Nilai e-Rapor</h2>
            <p class="text-xs text-slate-500">Matriks nilai akhir per mata pelajaran lintas semester hasil sinkronisasi e-Rapor.</p>
        </div>
        @if($raporOverallAvg !== null)
            <div class="px-4 py-2 rounded-2xl bg-brand-primary/10 border border-brand-primary/20 text-brand-primary text-xs sm:text-sm font-extrabold">
                Rata-rata Keseluruhan: {{ number_format($raporOverallAvg, 2) }}
            </div>
        @endif
    </div>

    @if(!empty($raporMatrixRows))
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5 sticky left-0 bg-slate-50">Mata Pelajaran</th>
                            @foreach($raporSemesterMeta as $sid => $meta)
                                <th class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <div>{{ $meta['year'] }}</div>
                                    <div class="text-[10px] font-semibold text-slate-500">{{ $meta['term'] }}</div>
                                </th>
                            @endforeach
                            <th class="px-4 py-3.5 text-center bg-slate-100/70">Rata-rata</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($raporMatrixRows as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-bold text-slate-900 sticky left-0 bg-white">{{ $row['mapel'] }}</td>
                                @foreach($raporSemesterMeta as $sid => $meta)
                                    @php $cell = $row['scores'][$sid] ?? null; @endphp
                                    <td class="px-4 py-3 text-center">
                                        @if($cell && $cell['nilai_akhir'] !== null)
                                            <span class="font-extrabold text-slate-800">{{ number_format($cell['nilai_akhir'], 0) }}</span>
                                            @if($cell['predikat'])
                                                <span class="ml-1 text-[10px] font-bold text-brand-primary">({{ $cell['predikat'] }})</span>
                                            @endif
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-4 py-3 text-center font-black bg-slate-50/70 text-brand-primary">
                                    {{ $row['avg'] !== null ? number_format($row['avg'], 2) : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100/70 border-t border-slate-200 font-extrabold">
                        <tr>
                            <td class="px-5 py-3 text-slate-800 sticky left-0 bg-slate-100/70">Rata-rata Semester</td>
                            @foreach($raporSemesterMeta as $sid => $meta)
                                <td class="px-4 py-3 text-center text-brand-primary">
                                    {{ isset($raporSemesterAverages[$sid]) && $raporSemesterAverages[$sid] !== null ? number_format($raporSemesterAverages[$sid], 2) : '—' }}
                                </td>
                            @endforeach
                            <td class="px-4 py-3 text-center text-brand-primary">
                                {{ $raporOverallAvg !== null ? number_format($raporOverallAvg, 2) : '—' }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-10 text-center">
            <p class="text-sm font-bold text-slate-600">Belum ada data nilai e-Rapor untuk siswa ini.</p>
            <p class="text-xs text-slate-400 mt-1">Nilai akan tampil otomatis setelah sinkronisasi e-Rapor dijalankan.</p>
        </div>
    @endif
</div>
