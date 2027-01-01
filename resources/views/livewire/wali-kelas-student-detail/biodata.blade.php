<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Data Pribadi -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-brand-primary/10 text-brand-primary flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </span>
            Biodata Pribadi Siswa
        </h2>
        <dl class="divide-y divide-slate-100 text-xs sm:text-sm">
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Nama Lengkap</dt><dd class="font-bold text-slate-900 text-right">{{ $student->name }}</dd></div>
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">NISN / NIS</dt><dd class="font-mono font-semibold text-slate-800 text-right">{{ $student->nisn ?: '—' }} / {{ $student->nis ?: '—' }}</dd></div>
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Jenis Kelamin</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->gender === 'L' ? 'Laki-laki' : ($student->gender === 'P' ? 'Perempuan' : '—') }}</dd></div>
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Tempat, Tgl Lahir</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->birth_place ?: '—' }}, {{ $student->birth_date?->translatedFormat('d M Y') ?? '—' }}</dd></div>
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Agama</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->religion ?: '—' }}</dd></div>
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Status Keluarga / Anak Ke</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->family_status ?: '—' }}{{ $student->child_order ? ' (Anak ke-' . $student->child_order . ')' : '' }}</dd></div>
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Sekolah Asal</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->previous_school ?: '—' }}</dd></div>
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Tanggal &amp; Kelas Masuk</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->admission_date?->translatedFormat('d M Y') ?? '—' }} ({{ $student->admission_class ?: '—' }})</dd></div>
            <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500 shrink-0">Alamat</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->address ?: '—' }}</dd></div>
            <div class="py-2.5 flex items-center justify-between gap-4">
                <dt class="text-slate-500">No. HP Siswa</dt>
                <dd class="font-semibold text-slate-800 text-right flex items-center gap-2">
                    <span>{{ $student->no_hp ?: '—' }}</span>
                    @if($student->no_hp)
                        <a href="https://wa.me/{{ $student->no_hp }}" target="_blank" rel="noopener" class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold hover:bg-emerald-100">WA</a>
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    <div class="space-y-6">
        <!-- Data Orang Tua / Wali -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                Data Orang Tua / Wali
            </h2>
            <dl class="divide-y divide-slate-100 text-xs sm:text-sm">
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Nama Ayah</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->nama_ayah ?: '—' }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Pekerjaan Ayah</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->pekerjaan_ayah ?: '—' }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Nama Ibu</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->nama_ibu ?: '—' }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Pekerjaan Ibu</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->pekerjaan_ibu ?: '—' }}</dd></div>
                @if($student->nama_wali || $student->pekerjaan_wali)
                    <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Nama Wali</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->nama_wali ?: '—' }}</dd></div>
                    <div class="py-2.5 flex justify-between gap-4"><dt class="text-slate-500">Pekerjaan Wali</dt><dd class="font-semibold text-slate-800 text-right">{{ $student->pekerjaan_wali ?: '—' }}</dd></div>
                @endif
                <div class="py-2.5 flex items-center justify-between gap-4">
                    <dt class="text-slate-500">No. HP Orang Tua / Wali</dt>
                    <dd class="font-semibold text-slate-800 text-right flex items-center gap-2">
                        <span>{{ $student->no_hp_orang_tua ?: '—' }}</span>
                        @if($student->no_hp_orang_tua)
                            <a href="https://wa.me/{{ $student->no_hp_orang_tua }}" target="_blank" rel="noopener" class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold hover:bg-emerald-100">WA</a>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        <!-- Riwayat Kelas / Enrollment -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-3">Riwayat Kelas / Rombel</h2>
            @if(!empty($enrollmentHistory))
                <div class="divide-y divide-slate-100 text-xs sm:text-sm">
                    @foreach($enrollmentHistory as $eh)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <span class="font-bold text-slate-800">Kelas {{ $eh['kelas'] }}</span>
                                <span class="text-slate-500 ml-2">TA {{ $eh['tahun_ajaran'] }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $eh['status'] === 'aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                {{ $eh['status'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-400">Belum ada riwayat kelas tercatat.</p>
            @endif
        </div>
    </div>
</div>
