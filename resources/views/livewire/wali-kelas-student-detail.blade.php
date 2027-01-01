<div class="min-h-full bg-slate-50 flex flex-col font-jakarta"
    x-data="{
        selectedMonthYear: @entangle('selectedMonthYear').live,

        get monthName() {
            if (!this.selectedMonthYear) return '';
            const parts = this.selectedMonthYear.split('-');
            const monthStr = parts[0];
            const yearStr = parts[1];

            const months = {
                '01':'Januari','02':'Februari','03':'Maret','04':'April','05':'Mei','06':'Juni',
                '07':'Juli','08':'Agustus','09':'September','10':'Oktober','11':'November','12':'Desember'
            };
            return (months[monthStr] || '') + ' ' + yearStr;
        }
    }">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

        @include('livewire.wali-kelas-student-detail.profile')

        @if(!$enrollment)
            <!-- State Tidak Ada Enrollment -->
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-2xl flex items-start shadow-sm">
                <div class="flex-shrink-0 bg-yellow-100 p-3 rounded-full">
                    <svg class="h-8 w-8 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                </div>
                <div class="ml-4">
                    <h3 class="text-xl font-bold text-yellow-800">Siswa Belum Aktif</h3>
                    <p class="mt-2 text-yellow-700 text-sm">Sistem mendeteksi bahwa siswa ini saat ini tidak didaftarkan (di-*enroll*) pada kelas manapun untuk tahun ajaran yang sedang berlangsung.</p>
                </div>
            </div>
        @else

        <!-- Navigasi Tab Perkembangan Siswa -->
        <div class="mb-6 bg-white rounded-2xl p-1.5 border border-slate-200 shadow-xs overflow-x-auto">
            <nav class="flex items-center gap-1 min-w-max" aria-label="Tab Detail Siswa">
                @php
                    $tabs = [
                        ['key' => 'presensi', 'label' => 'Presensi Harian', 'count' => null],
                        ['key' => 'jurnal_kbm', 'label' => 'Jurnal Mengajar', 'count' => $jurnalKbmCount],
                        ['key' => 'rapor', 'label' => 'Nilai e-Rapor', 'count' => $raporCount],
                        ['key' => 'sholat_ekskul', 'label' => 'Ibadah & Ekskul', 'count' => $ekskulCount > 0 ? $ekskulCount : null],
                        ['key' => 'pendampingan', 'label' => 'Jurnal Wali & BK', 'count' => $jurnalWaliCount],
                        ['key' => 'biodata', 'label' => 'Biodata & Kontak', 'count' => null],
                    ];
                @endphp
                @foreach($tabs as $tab)
                    @php $isActive = $activeTab === $tab['key']; @endphp
                    <button type="button"
                            wire:click="setTab('{{ $tab['key'] }}')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap transition-all cursor-pointer {{ $isActive ? 'bg-brand-primary text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <span>{{ $tab['label'] }}</span>
                        @if($tab['count'] !== null && $tab['count'] > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $isActive ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700' }}">
                                {{ $tab['count'] }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </nav>
        </div>

        <div wire:loading.class="opacity-60 pointer-events-none" class="transition-opacity">
            @if($activeTab === 'presensi')
                @include('livewire.wali-kelas-student-detail.stats')

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
                    @include('livewire.wali-kelas-student-detail.calendar')
                    @include('livewire.wali-kelas-student-detail.activity')
                </div>
            @elseif($activeTab === 'biodata')
                @include('livewire.wali-kelas-student-detail.biodata')
            @elseif($activeTab === 'jurnal_kbm')
                @include('livewire.wali-kelas-student-detail.jurnal-kbm')
            @elseif($activeTab === 'rapor')
                @include('livewire.wali-kelas-student-detail.rapor')
            @elseif($activeTab === 'sholat_ekskul')
                @include('livewire.wali-kelas-student-detail.sholat-ekskul')
            @elseif($activeTab === 'pendampingan')
                @include('livewire.wali-kelas-student-detail.pendampingan')
            @endif
        </div>

        @endif
    </div>

    <style>
        .font-jakarta { font-family: 'Plus Jakarta Sans', sans-serif; }

        @keyframes blob {
            0% { transform: translate(0px, 0px) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
            100% { transform: translate(0px, 0px) scale(1); }
        }
        .animate-blob { animation: blob 7s infinite; }
        .animation-delay-2000 { animation-delay: 2s; }
        .animation-delay-4000 { animation-delay: 4s; }
    </style>
</div>
