<div class="min-h-full bg-slate-50 font-jakarta pb-12"
     x-data="{
        showInputModal: @entangle('showInputModal').live,
        showCetakModal: @entangle('showCetakModal').live,
        viewMode: 'harian',
        searchQuery: '',
        showWaModal: false,
        waStudentId: '',
        waStudentName: '',
        waStudentClass: '',
        waStudentNisn: '',
        waRecipientPhone: '',
        waOriginalMessage: '',
        waMessage: '',
        waStatusType: 'sholat_dhuha',
        waStatusLabel: '',
        isSending: false,
        openWaModal(data) {
            this.waStudentId = data.id;
            this.waStudentName = data.name;
            this.waStudentClass = data.className;
            this.waStudentNisn = data.nisn || '-';
            this.waRecipientPhone = data.cleanPhone || data.phone || '';
            this.waOriginalMessage = data.rawText || '';
            this.waMessage = data.rawText || '';
            this.waStatusType = data.type || 'sholat_dhuha';
            this.waStatusLabel = data.statusLabel || 'Belum Presensi Sholat Dhuha';
            this.isSending = false;
            this.showWaModal = true;
        },
        resetTemplate() { this.waMessage = this.waOriginalMessage; },
        submitSend() {
            if (!this.waRecipientPhone.trim()) { alert('Silakan masukkan nomor WhatsApp tujuan!'); return; }
            if (!this.waMessage.trim()) { alert('Isi pesan tidak boleh kosong!'); return; }
            this.isSending = true;
            this.$wire.sendWaDirect(this.waStudentId, this.waRecipientPhone, this.waMessage, this.waStatusType)
                .catch(err => alert('Terjadi kesalahan: ' + (err?.message || err)))
                .finally(() => { this.isSending = false; });
        },
        openWhatsAppWeb() {
            if (!this.waRecipientPhone.trim()) { alert('Silakan masukkan nomor WhatsApp tujuan!'); return; }
            if (!this.waMessage.trim()) { alert('Isi pesan tidak boleh kosong!'); return; }
            let cleanPhone = this.waRecipientPhone.replace(/[^0-9]/g, '');
            if (cleanPhone.startsWith('0')) cleanPhone = '62' + cleanPhone.substring(1);
            else if (cleanPhone.startsWith('8')) cleanPhone = '62' + cleanPhone;
            window.open('https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(this.waMessage), '_blank');
        }
     }" @wa-modal-close.window="showWaModal = false">

    <!-- Header Gradient (Tema Amber Sholat Dhuha) -->
    <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white pt-8 pb-16 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-80 h-80 bg-white/10 rounded-full filter blur-3xl pointer-events-none"></div>
        <div class="max-w-7xl mx-auto relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="bg-white/20 text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                        Portal Guru &bull; Wali Kelas
                    </span>
                    @if(!empty($scheduledDays))
                        <span class="bg-black/15 text-amber-50 text-xs font-bold px-3 py-1 rounded-full border border-white/20">
                            Jadwal Rutin: {{ implode(', ', $scheduledDays) }}
                        </span>
                    @endif
                </div>
                <h1 class="text-2xl sm:text-3xl font-black mt-3 tracking-tight">Presensi Sholat Dhuha Kelas</h1>
                <p class="text-amber-50 text-xs sm:text-sm mt-1">
                    Pantau, input manual, dan cetak rekap pembiasaan Sholat Dhuha siswa kelas binaan Anda.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" wire:click="openInputModal" @disabled(!$selectedClassId)
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white text-amber-700 hover:bg-amber-50 text-xs sm:text-sm font-extrabold shadow-md disabled:opacity-50 transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Input Manual</span>
                </button>
                <button type="button" wire:click="openCetakModal" @disabled(!$selectedClassId)
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-black/20 hover:bg-black/30 text-white border border-white/25 text-xs sm:text-sm font-bold disabled:opacity-50 transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Laporan PDF</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10 space-y-6">

        @if (session()->has('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm font-bold text-emerald-700 shadow-xs">
                {{ session('success') }}
            </div>
        @endif
        @if (session()->has('warning'))
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-xs sm:text-sm font-bold text-amber-800 shadow-xs">
                {{ session('warning') }}
            </div>
        @endif

        <!-- Filter Bar -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Tahun Ajaran</label>
                <select wire:model.live="selectedAcademicYearId" class="w-full rounded-xl border border-slate-300 bg-slate-50 text-slate-800 text-sm font-bold px-3 py-2">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}">{{ $ay->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Kelas Binaan</label>
                <select wire:model.live="selectedClassId" class="w-full rounded-xl border border-slate-300 bg-slate-50 text-slate-800 text-sm font-bold px-3 py-2">
                    @forelse($classes as $cls)
                        <option value="{{ $cls->id }}">Kelas {{ $cls->name }}</option>
                    @empty
                        <option value="">-- Tidak Ada Kelas --</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Bulan &amp; Tahun</label>
                <select wire:model.live="selectedMonthYear" class="w-full rounded-xl border border-slate-300 bg-slate-50 text-slate-800 text-sm font-bold px-3 py-2">
                    @foreach($availableMonths as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if(!$selectedAcademicYearId || !$selectedClassId)
            <div class="bg-white rounded-3xl p-12 text-center border border-slate-200/80 shadow-sm">
                <h3 class="text-base font-bold text-slate-700">Pilih Kelas dan Tahun Ajaran</h3>
                <p class="text-xs text-slate-400 mt-1">Silakan pilih kelas binaan Anda untuk menampilkan presensi Sholat Dhuha.</p>
            </div>
        @else
            <!-- Ringkasan Bulanan & Harian -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Hadir (Bulan Ini)</div>
                    <div class="text-2xl font-black text-emerald-600 mt-1 tabular-nums">{{ $classMonthlyStats['hadir'] ?? 0 }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">Hari efektif jadwal: {{ $classMonthlyStats['effective_days'] ?? 0 }} hari</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Ijin / Halangan</div>
                    <div class="text-2xl font-black text-sky-600 mt-1 tabular-nums">{{ $classMonthlyStats['ijin'] ?? 0 }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">Termasuk halangan/haid</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Tidak Hadir (Alpa)</div>
                    <div class="text-2xl font-black text-rose-600 mt-1 tabular-nums">{{ $classMonthlyStats['tidak_hadir'] ?? 0 }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">Wajib sholat: {{ $classMonthlyStats['total_students'] ?? 0 }} siswa</div>
                </div>
                <div class="bg-amber-600 text-white rounded-2xl p-5 shadow-md shadow-amber-600/20">
                    <div class="text-xs font-bold uppercase tracking-wider text-amber-100">Kepatuhan Kelas</div>
                    <div class="text-2xl font-black mt-1 tabular-nums">{{ $classMonthlyStats['class_percentage'] ?? 0 }}%</div>
                    <div class="text-[11px] text-amber-100 mt-1">
                        @if(!empty($todayStats['is_holiday']))
                            Hari ini bukan jadwal rutin
                        @else
                            Hadir hari ini: {{ $todayStats['hadir'] ?? 0 }} / {{ $todayStats['total'] ?? 0 }}
                        @endif
                    </div>
                </div>
            </div>

            <!-- Tabel Toggle Harian / Matriks Bulanan -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button type="button" @click="viewMode = 'harian'"
                            :class="viewMode === 'harian' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                            Status Hari Ini
                        </button>
                        <button type="button" @click="viewMode = 'bulanan'"
                            :class="viewMode === 'bulanan' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                            Matriks Bulanan
                        </button>
                    </div>

                    <input type="text" x-model="searchQuery" placeholder="Cari nama / NISN..."
                        class="px-3.5 py-2 text-xs bg-white border border-slate-200 rounded-xl font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/30">
                </div>

                <!-- View Harian -->
                <div x-show="viewMode === 'harian'" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-xs font-black text-slate-500 uppercase tracking-wider">
                                <th class="py-3.5 px-4 text-center w-12">No</th>
                                <th class="py-3.5 px-4">Nama Siswa</th>
                                <th class="py-3.5 px-4 text-center">L/P</th>
                                <th class="py-3.5 px-4 text-center">Status Hari Ini</th>
                                <th class="py-3.5 px-4">Keterangan</th>
                                <th class="py-3.5 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($students as $st)
                                @php
                                    $att = $todayAttendances[$st->id] ?? ['status' => 'belum', 'keterangan' => ''];
                                    $rawPhone = $st->no_hp_orang_tua ?: $st->no_hp;
                                    $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone ?? '');
                                    if (str_starts_with($cleanPhone, '0')) $cleanPhone = '62' . substr($cleanPhone, 1);
                                    elseif (str_starts_with($cleanPhone, '8')) $cleanPhone = '62' . $cleanPhone;
                                    $clsName = collect($classes)->firstWhere('id', $selectedClassId)?->name ?? '-';
                                    $waTextRaw = \App\Models\PresensiNotificationSetting::renderTemplate('sholat_dhuha', [
                                        'nama_siswa'       => $st->name,
                                        'kelas'            => $clsName,
                                        'tanggal'          => \Carbon\Carbon::parse($todayDate ?: now('Asia/Jakarta'))->locale('id')->translatedFormat('l, d F Y'),
                                        'status_kehadiran' => ($att['status'] === 'tidak_hadir' ? 'Tidak Hadir Sholat Dhuha' : 'Belum Presensi Sholat Dhuha'),
                                        'nama_wali_kelas'  => auth()->user()?->teacher?->name ?? auth()->user()?->name ?? '-',
                                    ]);
                                @endphp
                                <tr x-show="!searchQuery || '{{ strtolower(addslashes($st->name . ' ' . ($st->nisn ?? ''))) }}'.includes(searchQuery.toLowerCase())"
                                    class="hover:bg-slate-50/70">
                                    <td class="py-3 px-4 text-center font-bold text-slate-400">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-800">{{ $st->name }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $st->nisn ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-center font-bold text-slate-600">{{ $st->gender ?? '-' }}</td>
                                    <td class="py-3 px-4 text-center">
                                        @if($att['status'] === 'hadir')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Hadir</span>
                                        @elseif($att['status'] === 'ijin')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-100 text-sky-800 border border-sky-200">Ijin / Halangan</span>
                                        @elseif($att['status'] === 'tidak_hadir')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">Tidak Hadir</span>
                                        @elseif($att['status'] === 'libur')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-500 border border-slate-200">Libur / Non-Jadwal</span>
                                        @elseif($att['status'] === 'non_muslim')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">Non-Muslim</span>
                                        @else
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">Belum Absen</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-xs text-slate-500">{{ $att['keterangan'] ?: '-' }}</td>
                                    <td class="py-3 px-4 text-center">
                                        @if(in_array($att['status'], ['belum', 'tidak_hadir'], true))
                                            <button type="button"
                                                @click="openWaModal({
                                                    id: '{{ $st->id }}',
                                                    name: '{{ addslashes($st->name) }}',
                                                    className: '{{ addslashes($clsName) }}',
                                                    nisn: '{{ $st->nisn ?? '-' }}',
                                                    cleanPhone: '{{ $cleanPhone }}',
                                                    phone: '{{ $rawPhone ?? '' }}',
                                                    type: 'sholat_dhuha',
                                                    statusLabel: '{{ $att['status'] === 'tidak_hadir' ? 'Tidak Hadir Dhuha' : 'Belum Absen Dhuha' }}',
                                                    rawText: {{ json_encode($waTextRaw) }}
                                                })"
                                                class="px-2.5 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 rounded-lg text-xs font-bold cursor-pointer">
                                                WA Ortu
                                            </button>
                                        @else
                                            <span class="text-xs text-slate-300">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-10 text-center text-slate-400 font-bold">Belum ada siswa di kelas ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- View Matriks Bulanan -->
                <div x-show="viewMode === 'bulanan'" class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-slate-100 border-b border-slate-200">
                                <th class="sticky left-0 z-10 bg-slate-100 px-4 py-3 text-left font-bold text-slate-600 border-r border-slate-200 min-w-[180px]">Nama Siswa</th>
                                @for($d = 1; $d <= $daysInMonth; $d++)
                                    <th class="px-1.5 py-3 text-center font-bold text-slate-500 min-w-[28px]">{{ $d }}</th>
                                @endfor
                                <th class="px-2.5 py-3 text-center font-bold text-emerald-700 border-l border-slate-200">H</th>
                                <th class="px-2.5 py-3 text-center font-bold text-sky-700">I</th>
                                <th class="px-2.5 py-3 text-center font-bold text-rose-700">A</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($students as $student)
                                @php $stat = $monthlyStats[$student->id] ?? []; @endphp
                                <tr x-show="!searchQuery || '{{ strtolower(addslashes($student->name . ' ' . ($student->nisn ?? ''))) }}'.includes(searchQuery.toLowerCase())"
                                    class="hover:bg-slate-50">
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2 border-r border-slate-200">
                                        <div class="font-bold text-slate-800 whitespace-nowrap">{{ $student->name }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $student->nisn ?? '-' }}</div>
                                    </td>
                                    @for($d = 1; $d <= $daysInMonth; $d++)
                                        @php
                                            $code = $stat['daily'][$d] ?? '-';
                                            $cls = match($code) {
                                                'H' => 'text-emerald-600 font-bold',
                                                'I' => 'text-sky-600 font-bold',
                                                'A' => 'text-rose-600 font-bold',
                                                'L' => 'text-slate-400 bg-slate-50',
                                                'NM' => 'text-indigo-400 bg-indigo-50 text-[10px]',
                                                default => 'text-slate-300',
                                            };
                                        @endphp
                                        <td class="px-1.5 py-2 text-center {{ $cls }}">{{ $code }}</td>
                                    @endfor
                                    <td class="px-2.5 py-2 text-center font-bold text-emerald-700 border-l border-slate-200">{{ $stat['hadir'] ?? 0 }}</td>
                                    <td class="px-2.5 py-2 text-center font-bold text-sky-700">{{ $stat['ijin'] ?? 0 }}</td>
                                    <td class="px-2.5 py-2 text-center font-bold text-rose-700">{{ $stat['tidak_hadir'] ?? 0 }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $daysInMonth + 4 }}" class="py-10 text-center text-slate-400 font-bold">Belum ada siswa di kelas ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <!-- MODAL INPUT MANUAL -->
    <div x-show="showInputModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="showInputModal = false" class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-6 py-4 bg-amber-600 text-white flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-extrabold">Input Manual Sholat Dhuha</h2>
                    <p class="text-xs text-amber-100">Jadwal rutin: {{ !empty($scheduledDays) ? implode(', ', $scheduledDays) : 'Belum diatur' }}</p>
                </div>
                <button type="button" @click="showInputModal = false" class="p-1.5 rounded-lg hover:bg-white/20 cursor-pointer">&times;</button>
            </div>

            <div class="p-5 overflow-y-auto flex-1 space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                        <input type="date" wire:model.live="inputDate" class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-bold text-slate-800">
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="tarikDariPresensiPagi"
                            class="px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-bold cursor-pointer">
                            Sinkron Presensi Pagi
                        </button>
                        <select wire:change="applyBulkStatus($event.target.value)"
                            class="rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs font-bold text-slate-800 cursor-pointer">
                            <option value="">Set Massal...</option>
                            <option value="hadir">Semua Hadir Sholat Dhuha</option>
                            <option value="ijin">Semua Ijin</option>
                            <option value="haid">Semua Putri Haid/Halangan</option>
                            <option value="tidak_hadir">Semua Tidak Hadir</option>
                        </select>
                    </div>
                </div>

                @if($isInputDateNonScheduled)
                    <div class="p-3.5 rounded-2xl bg-amber-50 border-2 border-amber-300 text-xs text-amber-900">
                        <strong class="block font-extrabold">Peringatan: Di Luar Jadwal Rutin Sholat Dhuha</strong>
                        <span>{{ $inputDateNotice ?: 'Tanggal ini bukan jadwal rutin Sholat Dhuha.' }} Anda tetap dapat menyimpan presensi ini jika ada jadwal pengganti.</span>
                    </div>
                @endif

                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 font-bold text-slate-600 uppercase">
                                <th class="py-2.5 px-3 w-10 text-center">No</th>
                                <th class="py-2.5 px-3">Nama Siswa</th>
                                <th class="py-2.5 px-3 w-48">Status</th>
                                <th class="py-2.5 px-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($inputStudents as $index => $st)
                                @if(!empty($st['is_non_muslim']))
                                    <tr class="bg-slate-50 text-slate-400">
                                        <td class="py-2 px-3 text-center">{{ $loop->iteration }}</td>
                                        <td class="py-2 px-3 font-bold">{{ $st['name'] }}</td>
                                        <td colspan="2" class="py-2 px-3 italic">{{ $st['keterangan'] }}</td>
                                    </tr>
                                @else
                                    <tr>
                                        <td class="py-2 px-3 text-center text-slate-400">{{ $loop->iteration }}</td>
                                        <td class="py-2 px-3">
                                            <div class="font-bold text-slate-800">{{ $st['name'] }}</div>
                                            <div class="text-[10px] text-slate-400">{{ $st['nisn'] ?? '-' }} &bull; {{ ($st['gender'] ?? '') === 'P' ? 'P' : 'L' }}</div>
                                        </td>
                                        <td class="py-2 px-3">
                                            <select wire:model.live="inputStudents.{{ $index }}.status"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-800">
                                                <option value="">-- Pilih --</option>
                                                <option value="hadir">Hadir Sholat Dhuha</option>
                                                <option value="ijin">Ijin / Sakit</option>
                                                @if(($st['gender'] ?? '') === 'P')
                                                    <option value="haid">Halangan / Haid</option>
                                                @endif
                                                <option value="tidak_hadir">Tidak Hadir (Alpa)</option>
                                            </select>
                                        </td>
                                        <td class="py-2 px-3">
                                            <input type="text" wire:model="inputStudents.{{ $index }}.keterangan" placeholder="Catatan..."
                                                class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-700">
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex justify-end gap-2.5">
                <button type="button" @click="showInputModal = false" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer">Batal</button>
                <button type="button" wire:click="saveInput" wire:loading.attr="disabled"
                    class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                    Simpan Presensi
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL CETAK LAPORAN -->
    <div x-show="showCetakModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="showCetakModal = false" class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-amber-600 text-white flex items-center justify-between">
                <h2 class="text-base font-extrabold">Cetak Laporan Sholat Dhuha</h2>
                <button type="button" @click="showCetakModal = false" class="p-1.5 rounded-lg hover:bg-white/20 cursor-pointer">&times;</button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Laporan</label>
                    <select wire:model.live="cetakJenis" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-bold">
                        <option value="bulanan">Matriks Bulanan</option>
                        <option value="semester">Rekap Semester</option>
                    </select>
                </div>

                @if($cetakJenis === 'bulanan')
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Bulan</label>
                        <select wire:model.live="cetakBulanYear" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-bold">
                            @foreach($availableMonths as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Semester</label>
                        <select wire:model.live="cetakSemester" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-bold">
                            <option value="ganjil">Semester Ganjil</option>
                            <option value="genap">Semester Genap</option>
                        </select>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Koordinator Tanda Tangan</label>
                    <select wire:model.live="selectedKoordinatorId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm">
                        @if(!empty($koordinators['pai']))
                            <optgroup label="Guru PAI">
                                @foreach($koordinators['pai'] as $g)
                                    <option value="{{ $g['id'] }}">{{ $g['name'] }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if(!empty($koordinators['others']))
                            <optgroup label="Guru Lainnya">
                                @foreach($koordinators['others'] as $g)
                                    <option value="{{ $g['id'] }}">{{ $g['name'] }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
            </div>
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" @click="showCetakModal = false" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer">Batal</button>
                <button type="button" wire:click="downloadCetakPdf" wire:loading.attr="disabled"
                    class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold cursor-pointer">
                    Download PDF
                </button>
            </div>
        </div>
    </div>

    <x-portal.wa-ortu-modal
        title="Kirim Pesan WhatsApp Sholat Dhuha"
        subtitle="Kirim via WhatsApp Web/HP atau langsung lewat gateway aplikasi"
        statusHeading="Status Sholat Dhuha"
        :canSendGateway="$isNotifDhuhaActive ?? false"
        :templateNote="'Pesan di atas diambil otomatis dari template presensi Sholat Dhuha ' . (\App\Models\PengaturanSekolah::current()?->school_name ?? 'Sekolah') . '.'"
    />

    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('notify', (event) => {
                const data = event[0] || event;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: data.type || 'success',
                        title: data.message,
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                    });
                }
            });
        });
    </script>
</div>
