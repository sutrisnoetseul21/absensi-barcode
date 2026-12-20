<div class="min-h-full bg-slate-50 flex flex-col font-jakarta"
    x-data="{
        selectedMonthYear: @entangle('selectedMonthYear').live,
        showCardModal: false,
        get monthName() {
            if (!this.selectedMonthYear) return '';
            const parts = this.selectedMonthYear.split('-');
            const months = {
                '01':'Januari','02':'Februari','03':'Maret','04':'April','05':'Mei','06':'Juni',
                '07':'Juli','08':'Agustus','09':'September','10':'Oktober','11':'November','12':'Desember'
            };
            return (months[parts[0]] || '') + ' ' + (parts[1] || '');
        }
    }">

    <!-- Banner Pengumuman -->
    @if(isset($pengumuman) && $pengumuman->count() > 0)
    <div class="bg-amber-50 border-b border-amber-200 shadow-sm relative overflow-hidden z-20">
        <div class="max-w-7xl mx-auto flex items-center">
            <div class="bg-amber-500 text-white px-4 py-3 font-bold flex items-center z-10 whitespace-nowrap">
                INFORMASI
            </div>
            <div class="overflow-hidden flex-1 py-3 px-4">
                <div class="whitespace-nowrap inline-block animate-[shimmer_25s_linear_infinite]">
                    @foreach($pengumuman as $p)
                        <span class="text-amber-800 font-medium mx-4">
                            {{ $p->judul }} &mdash; {{ $p->isi }}
                        </span>
                        @if(!$loop->last) <span class="text-amber-300 mx-2">|</span> @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

        <!-- Header Profil Siswa (Tema Amber Sholat Dhuha) -->
        <div class="relative bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 rounded-3xl overflow-hidden shadow-xl border border-amber-400/40 mb-8">
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-white/15 filter blur-3xl pointer-events-none"></div>

            <div class="relative z-10 p-6 sm:p-8 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex flex-col sm:flex-row items-center gap-5 text-center sm:text-left">
                    <div class="relative shrink-0">
                        <svg class="w-28 h-28 transform -rotate-90">
                            <circle cx="56" cy="56" r="48" stroke="currentColor" stroke-width="8" fill="transparent" class="text-amber-900/30" />
                            <circle cx="56" cy="56" r="48" stroke="currentColor" stroke-width="8" fill="transparent"
                                    :stroke-dasharray="2 * Math.PI * 48"
                                    :stroke-dashoffset="(2 * Math.PI * 48) * (1 - ({{ $isNonMuslim ? 0 : $attendancePercentage }} / 100))"
                                    class="text-white transition-all duration-700 ease-out" stroke-linecap="round" />
                        </svg>
                        <div class="absolute inset-0 p-3">
                            @if($student->photo_path)
                                <img src="{{ asset('storage/'.$student->photo_path) }}" alt="Foto Siswa" class="w-full h-full rounded-full border-4 border-white shadow-lg object-cover">
                            @else
                                <div class="w-full h-full rounded-full border-4 border-white shadow-lg bg-amber-100 flex items-center justify-center text-amber-700 text-3xl font-bold">
                                    {{ substr($student->name, 0, 1) }}
                                </div>
                            @endif
                        </div>
                        <div class="absolute -bottom-1 -right-1 bg-white text-amber-700 text-xs font-extrabold px-2.5 py-1 rounded-full shadow-md">
                            {{ $isNonMuslim ? 'N/A' : $attendancePercentage . '%' }}
                        </div>
                    </div>

                    <div class="text-white">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $student->name }}</h1>
                        <p class="text-amber-50 font-medium text-sm sm:text-base mt-0.5">NISN: {{ $student->nisn ?? '-' }}</p>

                        <div class="flex items-center justify-center sm:justify-start gap-2 mt-3 flex-wrap">
                            @if($enrollment)
                                <span class="px-3.5 py-1 bg-white/20 rounded-full text-xs font-bold border border-white/25">
                                    Kelas: {{ $enrollment->kelas->name ?? '-' }} | {{ $enrollment->tahunAjaran->name ?? '-' }}
                                </span>
                            @endif
                            <span class="px-3.5 py-1 bg-black/15 rounded-full text-xs font-bold border border-white/20">
                                Presensi Sholat Dhuha
                            </span>
                            @if(!empty($scheduledDays))
                                <span class="px-3.5 py-1 bg-white/20 rounded-full text-xs font-bold border border-white/25">
                                    Jadwal: {{ implode(', ', $scheduledDays) }}
                                </span>
                            @endif
                            <button type="button" @click="showCardModal = true"
                                class="px-3.5 py-1 bg-white text-amber-700 hover:bg-amber-50 rounded-full text-xs font-extrabold shadow-sm cursor-pointer">
                                Cetak Kartu Siswa
                            </button>
                        </div>
                    </div>
                </div>

                <div class="w-full md:w-52 shrink-0">
                    <select wire:model.live="selectedMonthYear" class="block w-full px-4 py-2.5 text-slate-800 text-sm rounded-xl shadow-lg bg-white font-bold cursor-pointer">
                        @foreach($availableMonths as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @if(!$enrollment)
            <div class="bg-amber-50 border border-amber-200 p-6 rounded-2xl text-amber-800">
                <h3 class="text-lg font-bold">Akun Belum Aktif di Kelas Manapun</h3>
                <p class="mt-1 text-sm">Silakan hubungi wali kelas atau admin sekolah.</p>
            </div>
        @elseif($isNonMuslim)
            <div class="bg-indigo-50 border border-indigo-200 p-6 rounded-2xl text-indigo-900">
                <h3 class="text-lg font-bold">Informasi Sholat Dhuha</h3>
                <p class="mt-1 text-sm">Presensi Sholat Dhuha hanya diperuntukkan bagi siswa Muslim. Akun Anda tercatat beragama <strong>{{ $student->religion }}</strong>, sehingga tidak diwajibkan mengikuti presensi ini.</p>
            </div>
        @else
            <!-- Ringkasan Statistik -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-gradient-to-br from-emerald-50 to-emerald-100 rounded-2xl border border-emerald-200 p-5 text-center">
                    <p class="text-xs font-bold text-slate-500 uppercase">Hadir Dhuha</p>
                    <p class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $monthlyStats['hadir'] ?? 0 }}</p>
                </div>
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-2xl border border-blue-200 p-5 text-center">
                    <p class="text-xs font-bold text-slate-500 uppercase">Ijin / Halangan</p>
                    <p class="text-3xl font-extrabold text-blue-700 mt-1">{{ $monthlyStats['ijin'] ?? 0 }}</p>
                </div>
                <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-2xl border border-red-200 p-5 text-center">
                    <p class="text-xs font-bold text-slate-500 uppercase">Tidak Hadir</p>
                    <p class="text-3xl font-extrabold text-red-700 mt-1">{{ $monthlyStats['tidak_hadir'] ?? 0 }}</p>
                </div>
                <div class="bg-gradient-to-br from-amber-50 to-amber-100 rounded-2xl border border-amber-200 p-5 text-center">
                    <p class="text-xs font-bold text-slate-500 uppercase">Hari Efektif</p>
                    <p class="text-3xl font-extrabold text-amber-700 mt-1">{{ $effectiveDays }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8" wire:loading.class="opacity-50">
                <!-- Kalender Grid -->
                <div class="lg:col-span-2 bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
                    <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
                        <h2 class="text-xl font-bold text-slate-800">
                            Kalender <span x-text="monthName"></span>
                        </h2>
                        <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-slate-500">
                            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-emerald-500 mr-1.5"></span> Hadir</span>
                            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-blue-500 mr-1.5"></span> Ijin/Haid</span>
                            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-red-500 mr-1.5"></span> Tidak Hadir</span>
                            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-slate-300 mr-1.5"></span> Libur/Non-Jadwal</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-7 gap-2 sm:gap-3">
                        @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                            <div class="text-center text-xs font-bold text-slate-400 uppercase pb-2 border-b border-slate-100">{{ $dayName }}</div>
                        @endforeach

                        @for($i = 0; $i < $startOfMonthOffset; $i++)
                            <div class="aspect-square bg-slate-50/50 rounded-xl"></div>
                        @endfor

                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $data = $attendanceData[$d] ?? null;
                                $st = $data['status'] ?? null;
                                $isToday = (($data['date'] ?? '') === $todayDate);

                                [$bg, $txt, $code] = match($st) {
                                    'hadir'       => ['bg-emerald-100 border-emerald-200', 'text-emerald-700 font-bold', 'H'],
                                    'ijin'        => ['bg-blue-100 border-blue-200', 'text-blue-700 font-bold', 'I'],
                                    'tidak_hadir' => ['bg-red-100 border-red-200', 'text-red-700 font-bold', 'TH'],
                                    'libur'       => ['bg-slate-100 border-slate-200', 'text-slate-400', 'L'],
                                    default       => ['bg-slate-50 border-slate-100', 'text-slate-400', null],
                                };
                            @endphp
                            <div title="{{ $data['keterangan'] ?? '' }}"
                                 class="aspect-square rounded-xl border {{ $bg }} flex flex-col items-center justify-center {{ $isToday ? 'ring-2 ring-amber-500 ring-offset-1' : '' }}">
                                <span class="text-xs sm:text-sm {{ $txt }}">{{ $d }}</span>
                                @if($code)
                                    <span class="mt-0.5 text-[10px] font-black {{ $txt }}">{{ $code }}</span>
                                @endif
                            </div>
                        @endfor
                    </div>
                </div>

                <!-- Aktivitas Terbaru -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 flex flex-col">
                    <h2 class="text-xl font-bold text-slate-800 mb-5">Aktivitas Terbaru</h2>
                    <div class="space-y-4">
                        @forelse($recentActivity as $activity)
                            @php
                                $st = strtolower($activity->status);
                                [$color, $title] = match($st) {
                                    'hadir'       => ['bg-emerald-100 text-emerald-700', 'Hadir Sholat Dhuha'],
                                    'ijin'        => ['bg-blue-100 text-blue-700', 'Ijin / Halangan'],
                                    'tidak_hadir' => ['bg-red-100 text-red-700', 'Tidak Hadir'],
                                    default       => ['bg-slate-100 text-slate-600', 'Presensi Dhuha'],
                                };
                            @endphp
                            <div class="flex items-start gap-3">
                                <span class="w-9 h-9 rounded-full {{ $color }} flex items-center justify-center text-xs font-black shrink-0">
                                    {{ strtoupper(substr($st, 0, 1)) }}
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-slate-800">{{ $title }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ \Carbon\Carbon::parse($activity->date)->locale('id')->translatedFormat('l, d M Y') }}
                                        @if(!empty($activity->keterangan))
                                            &bull; {{ $activity->keterangan }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-10 text-slate-400 text-sm">
                                Belum ada aktivitas Sholat Dhuha di bulan ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>

    <x-modal-cetak-kartu-siswa :student="$student" />
</div>
