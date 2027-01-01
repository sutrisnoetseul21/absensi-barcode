<div class="space-y-6 mb-8">
    <!-- Jurnal Guru Wali -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Riwayat Jurnal Pendampingan Guru Wali</h2>
                <p class="text-xs text-slate-500">Catatan perkembangan siswa dari sesi pendampingan Guru Wali.</p>
            </div>
            @if($isGuruWaliOfStudent)
                <a href="{{ route('portal-guru.guru-wali.jurnal.create', ['student_id' => $student->id]) }}"
                   class="px-3.5 py-2 rounded-xl bg-brand-primary text-white text-xs font-bold hover:bg-brand-secondary transition-colors">
                    + Catat Jurnal Baru
                </a>
            @endif
        </div>

        @if(!empty($jurnalWaliList))
            <div class="divide-y divide-slate-100">
                @foreach($jurnalWaliList as $jw)
                    <div class="p-5 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-brand-primary/10 text-brand-primary">{{ $jw['kategori'] }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600">{{ $jw['jenis'] }}</span>
                                <span class="text-xs text-slate-500">{{ $jw['tanggal'] }} &bull; {{ $jw['guru'] }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $jw['status'] }}</span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $jw['uraian'] }}</p>
                        @if($jw['rencana_tindak_lanjut'])
                            <p class="text-xs text-slate-600 bg-slate-50 border border-slate-200/70 rounded-xl px-3 py-2">
                                <strong>Tindak Lanjut:</strong> {{ $jw['rencana_tindak_lanjut'] }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-8 text-center text-sm text-slate-400">Belum ada catatan jurnal Guru Wali yang dapat ditampilkan.</div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Ringkasan Konseling BK -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Ringkasan Konseling BK</h2>
                <p class="text-xs text-slate-500">Isi sesi rahasia otomatis disamarkan bagi selain Guru BK.</p>
            </div>
            @if(!empty($konselingBkList))
                <div class="divide-y divide-slate-100">
                    @foreach($konselingBkList as $bk)
                        <div class="p-4 sm:px-6 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-800">{{ $bk['tanggal'] }} &bull; {{ $bk['guru'] }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ $bk['status'] }}</span>
                            </div>
                            <p class="text-slate-600 {{ $bk['hide_detail'] ? 'italic text-slate-400' : '' }}">{{ $bk['topik'] }}</p>
                            @if($bk['rekomendasi_untuk_guru_wali'])
                                <p class="text-indigo-800 bg-indigo-50 border border-indigo-100 rounded-lg px-2.5 py-1.5">
                                    <strong>Rekomendasi BK:</strong> {{ $bk['rekomendasi_untuk_guru_wali'] }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-sm text-slate-400">Belum ada catatan konseling BK.</div>
            @endif
        </div>

        <!-- Pinjaman Perpustakaan -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Riwayat Perpustakaan</h2>
                <p class="text-xs text-slate-500">Daftar pinjaman buku aktif &amp; riwayat terbaru.</p>
            </div>
            @if(!empty($peminjamanList))
                <div class="divide-y divide-slate-100">
                    @foreach($peminjamanList as $p)
                        <div class="p-4 sm:px-6 flex items-start justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-800 truncate">{{ $p['judul'] }}</p>
                                <p class="text-slate-500 mt-0.5">Pinjam: {{ $p['pinjam'] }} &bull; Tempo: {{ $p['jatuh_tempo'] }}{{ $p['kembali'] ? ' • Kembali: ' . $p['kembali'] : '' }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $p['status'] === 'dipinjam' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                {{ $p['status'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-sm text-slate-400">Belum ada riwayat peminjaman buku perpustakaan.</div>
            @endif
        </div>
    </div>
</div>
