<div class="space-y-6 mb-8">
    <!-- Presensi Sholat (Bulan Terpilih) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @if($enableSholatDhuhur)
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-extrabold text-slate-900">Presensi Sholat Dhuhur</h2>
                    <span class="px-2.5 py-1 rounded-full text-xs font-extrabold bg-teal-50 text-teal-700 border border-teal-200">
                        {{ $sholatDhuhurData['persentase_hadir'] ?? 0 }}% Hadir
                    </span>
                </div>
                <div class="grid grid-cols-3 gap-2.5 mb-4">
                    <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3 text-center">
                        <p class="text-[10px] font-bold text-emerald-700 uppercase">Hadir</p>
                        <p class="text-xl font-black text-emerald-700">{{ $sholatDhuhurData['hadir'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl bg-blue-50 border border-blue-200 p-3 text-center">
                        <p class="text-[10px] font-bold text-blue-700 uppercase">Ijin / Hal.</p>
                        <p class="text-xl font-black text-blue-700">{{ $sholatDhuhurData['ijin'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3 text-center">
                        <p class="text-[10px] font-bold text-rose-700 uppercase">Tidak Hadir</p>
                        <p class="text-xl font-black text-rose-700">{{ $sholatDhuhurData['tidak_hadir'] ?? 0 }}</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto text-xs">
                    @forelse($sholatDhuhurData['recent'] ?? [] as $r)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div>
                                <span class="font-bold text-slate-800">{{ $r['hari'] ? $r['hari'] . ', ' : '' }}{{ $r['tanggal'] }}</span>
                                @if($r['keterangan'])
                                    <span class="block text-[11px] text-slate-500">{{ $r['keterangan'] }}</span>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $r['status'] === 'hadir' ? 'bg-emerald-50 text-emerald-700' : ($r['status'] === 'ijin' ? 'bg-blue-50 text-blue-700' : 'bg-rose-50 text-rose-700') }}">
                                {{ str_replace('_', ' ', $r['status']) }}
                            </span>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400">Belum ada data sholat dhuhur bulan ini.</p>
                    @endforelse
                </div>
            </div>
        @endif

        @if($enableSholatDhuha)
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-extrabold text-slate-900">Presensi Sholat Dhuha</h2>
                    <span class="px-2.5 py-1 rounded-full text-xs font-extrabold bg-amber-50 text-amber-700 border border-amber-200">
                        {{ $sholatDhuhaData['persentase_hadir'] ?? 0 }}% Hadir
                    </span>
                </div>
                <div class="grid grid-cols-3 gap-2.5 mb-4">
                    <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3 text-center">
                        <p class="text-[10px] font-bold text-emerald-700 uppercase">Hadir</p>
                        <p class="text-xl font-black text-emerald-700">{{ $sholatDhuhaData['hadir'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl bg-blue-50 border border-blue-200 p-3 text-center">
                        <p class="text-[10px] font-bold text-blue-700 uppercase">Ijin / Hal.</p>
                        <p class="text-xl font-black text-blue-700">{{ $sholatDhuhaData['ijin'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3 text-center">
                        <p class="text-[10px] font-bold text-rose-700 uppercase">Tidak Hadir</p>
                        <p class="text-xl font-black text-rose-700">{{ $sholatDhuhaData['tidak_hadir'] ?? 0 }}</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto text-xs">
                    @forelse($sholatDhuhaData['recent'] ?? [] as $r)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div>
                                <span class="font-bold text-slate-800">{{ $r['hari'] ? $r['hari'] . ', ' : '' }}{{ $r['tanggal'] }}</span>
                                @if($r['keterangan'])
                                    <span class="block text-[11px] text-slate-500">{{ $r['keterangan'] }}</span>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $r['status'] === 'hadir' ? 'bg-emerald-50 text-emerald-700' : ($r['status'] === 'ijin' ? 'bg-blue-50 text-blue-700' : 'bg-rose-50 text-rose-700') }}">
                                {{ str_replace('_', ' ', $r['status']) }}
                            </span>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400">Belum ada data sholat dhuha bulan ini.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>

    <!-- Ekstrakurikuler Aktif -->
    @if($enableEkstrakurikuler)
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Keanggotaan &amp; Kehadiran Ekstrakurikuler</h2>
            @if(!empty($ekskulData))
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($ekskulData as $eks)
                        <div class="rounded-2xl border border-slate-200 p-4 bg-slate-50/50">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <h3 class="font-extrabold text-sm text-slate-900 truncate">{{ $eks['nama'] }}</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ $eks['persentase_hadir'] }}% Hadir
                                </span>
                            </div>
                            <div class="grid grid-cols-4 gap-1.5 text-center text-[11px]">
                                <div class="bg-white rounded-xl p-2 border border-slate-100"><span class="block text-emerald-700 font-black">{{ $eks['hadir'] }}</span><span class="text-slate-400">H</span></div>
                                <div class="bg-white rounded-xl p-2 border border-slate-100"><span class="block text-purple-700 font-black">{{ $eks['sakit'] }}</span><span class="text-slate-400">S</span></div>
                                <div class="bg-white rounded-xl p-2 border border-slate-100"><span class="block text-blue-700 font-black">{{ $eks['izin'] }}</span><span class="text-slate-400">I</span></div>
                                <div class="bg-white rounded-xl p-2 border border-slate-100"><span class="block text-rose-700 font-black">{{ $eks['alpa'] }}</span><span class="text-slate-400">A</span></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-400 text-center py-6">Siswa belum terdaftar aktif pada ekstrakurikuler di tahun ajaran ini.</p>
            @endif
        </div>
    @endif
</div>
