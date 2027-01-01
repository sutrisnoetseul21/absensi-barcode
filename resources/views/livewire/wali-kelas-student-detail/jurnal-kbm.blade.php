<div class="space-y-6 mb-8">
    @if(!$enablePresensiKbm)
        <div class="bg-white rounded-3xl border border-slate-200 p-10 text-center text-slate-500">
            Fitur Jurnal Mengajar (KBM) sedang dinonaktifkan di pengaturan sekolah.
        </div>
    @else
        <!-- Filter Periode & Ringkasan -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Rekap Kehadiran &amp; Jurnal Mengajar (KBM)</h2>
                <p class="text-xs text-slate-500">Memantau keikutsertaan siswa di tiap mata pelajaran beserta materi &amp; catatan guru pengampu.</p>
            </div>
            <div class="inline-flex p-1 rounded-xl bg-slate-200/70 shrink-0">
                <button type="button" wire:click="$set('jurnalPeriod', 'all')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $jurnalPeriod === 'all' ? 'bg-white text-brand-primary shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua TA Aktif
                </button>
                <button type="button" wire:click="$set('jurnalPeriod', 'month')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $jurnalPeriod === 'month' ? 'bg-white text-brand-primary shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Bulan Terpilih
                </button>
            </div>
        </div>

        <!-- Ringkasan Angka -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 text-center">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Total Sesi</p>
                <p class="text-2xl font-black text-slate-900 mt-0.5">{{ $jurnalKbmSummary['total'] ?? 0 }}</p>
            </div>
            <div class="bg-emerald-50 rounded-2xl border border-emerald-200 p-4 text-center">
                <p class="text-[11px] font-bold text-emerald-700 uppercase">Hadir</p>
                <p class="text-2xl font-black text-emerald-700 mt-0.5">{{ $jurnalKbmSummary['hadir'] ?? 0 }}</p>
            </div>
            <div class="bg-purple-50 rounded-2xl border border-purple-200 p-4 text-center">
                <p class="text-[11px] font-bold text-purple-700 uppercase">Sakit</p>
                <p class="text-2xl font-black text-purple-700 mt-0.5">{{ $jurnalKbmSummary['sakit'] ?? 0 }}</p>
            </div>
            <div class="bg-blue-50 rounded-2xl border border-blue-200 p-4 text-center">
                <p class="text-[11px] font-bold text-blue-700 uppercase">Izin</p>
                <p class="text-2xl font-black text-blue-700 mt-0.5">{{ $jurnalKbmSummary['izin'] ?? 0 }}</p>
            </div>
            <div class="bg-rose-50 rounded-2xl border border-rose-200 p-4 text-center">
                <p class="text-[11px] font-bold text-rose-700 uppercase">Alpa / Tdk Ikut</p>
                <p class="text-2xl font-black text-rose-700 mt-0.5">{{ ($jurnalKbmSummary['alpa'] ?? 0) + ($jurnalKbmSummary['tidak_mengikuti'] ?? 0) }}</p>
            </div>
            <div class="bg-indigo-50 rounded-2xl border border-indigo-200 p-4 text-center">
                <p class="text-[11px] font-bold text-indigo-700 uppercase">% Hadir</p>
                <p class="text-2xl font-black text-indigo-700 mt-0.5">{{ $jurnalKbmSummary['persentase_hadir'] ?? 0 }}%</p>
            </div>
        </div>

        <!-- Rekap Per Mata Pelajaran -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="text-sm font-extrabold text-slate-900">Rekap per Mata Pelajaran</h3>
            </div>
            @if(!empty($jurnalKbmByMapel))
                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left">
                        <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3">Mata Pelajaran</th>
                                <th class="px-4 py-3">Guru Pengampu</th>
                                <th class="px-3 py-3 text-center">Sesi</th>
                                <th class="px-3 py-3 text-center text-emerald-700">H</th>
                                <th class="px-3 py-3 text-center text-purple-700">S</th>
                                <th class="px-3 py-3 text-center text-blue-700">I</th>
                                <th class="px-3 py-3 text-center text-rose-700">A/TI</th>
                                <th class="px-4 py-3 text-center">% Hadir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($jurnalKbmByMapel as $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 font-bold text-slate-900">{{ $row['mapel'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $row['guru'] }}</td>
                                    <td class="px-3 py-3 text-center font-semibold">{{ $row['total'] }}</td>
                                    <td class="px-3 py-3 text-center font-bold text-emerald-700">{{ $row['hadir'] }}</td>
                                    <td class="px-3 py-3 text-center font-bold text-purple-700">{{ $row['sakit'] }}</td>
                                    <td class="px-3 py-3 text-center font-bold text-blue-700">{{ $row['izin'] }}</td>
                                    <td class="px-3 py-3 text-center font-bold text-rose-700">{{ $row['alpa'] + $row['tidak_mengikuti'] }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-extrabold {{ $row['persentase_hadir'] >= 90 ? 'bg-emerald-50 text-emerald-700' : ($row['persentase_hadir'] >= 75 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                            {{ $row['persentase_hadir'] }}%
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-8 text-center text-sm text-slate-400">Belum ada catatan jurnal mengajar untuk periode ini.</div>
            @endif
        </div>

        <!-- Riwayat Pertemuan Terbaru -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-900">Riwayat Pertemuan KBM Terbaru</h3>
                <span class="text-xs text-slate-400">Maks. 50 sesi terbaru</span>
            </div>
            @if(!empty($jurnalKbmList))
                <div class="divide-y divide-slate-100">
                    @foreach($jurnalKbmList as $j)
                        @php
                            $badgeClass = match($j['status']) {
                                'hadir'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'sakit'  => 'bg-purple-50 text-purple-700 border-purple-200',
                                'izin'   => 'bg-blue-50 text-blue-700 border-blue-200',
                                default  => 'bg-rose-50 text-rose-700 border-rose-200',
                            };
                        @endphp
                        <div class="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hover:bg-slate-50/70">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-extrabold text-sm text-slate-900">{{ $j['mapel'] }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600">{{ $j['jam_label'] }}</span>
                                    <span class="text-xs text-slate-500">{{ $j['hari'] ? $j['hari'] . ', ' : '' }}{{ $j['tanggal'] }}</span>
                                </div>
                                <p class="text-xs text-slate-600"><strong>Guru:</strong> {{ $j['guru'] }}</p>
                                <p class="text-xs text-slate-700"><strong>Materi:</strong> {{ $j['materi'] }}</p>
                                @if($j['keterangan'])
                                    <p class="text-xs text-rose-700 bg-rose-50 border border-rose-100 rounded-lg px-2.5 py-1 inline-block">
                                        <strong>Catatan:</strong> {{ $j['keterangan'] }}
                                    </p>
                                @endif
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-extrabold border shrink-0 self-start {{ $badgeClass }}">
                                {{ $j['status_label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-sm text-slate-400">Belum ada riwayat sesi KBM tercatat.</div>
            @endif
        </div>
    @endif
</div>
