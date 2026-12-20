<div class="space-y-6 max-w-5xl mx-auto">
    {{-- Header --}}
    <div>
        <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Notifikasi WA</h2>
        <p class="text-sm text-slate-500 mt-1">Kelola pengaturan otomatis pengiriman pesan WhatsApp untuk presensi siswa dan laporan wali kelas.</p>
    </div>

    {{-- Scheduler Status Banner --}}
    @if($schedulerActive)
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 space-y-3">
        <div class="flex items-start gap-4">
            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center border border-emerald-200">
                <svg class="w-6 h-6 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
            <div class="flex-1">
                <p class="font-black text-emerald-900 text-lg">Scheduler Aktif</p>
                <p class="text-sm text-emerald-700 mt-0.5">
                    Terakhir berjalan: <strong class="font-bold">{{ $schedulerLastRun }}</strong> ({{ $schedulerAgeLabel }})
                </p>
                <p class="text-sm text-emerald-600 mt-1.5 flex items-center gap-1.5 font-medium">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    Laporan otomatis terjadwal oleh sistem.
                </p>
            </div>
            <button wire:click="testSchedulerRun" class="flex-shrink-0 px-3 py-1.5 bg-white border border-emerald-200 text-emerald-700 rounded-lg text-xs font-bold hover:bg-emerald-50 transition-colors shadow-sm">
                Refresh Status
            </button>
        </div>

        {{-- Status Kalender --}}
        @if($isHariSekolah)
            <div class="pt-2.5 border-t border-emerald-200/80 text-xs font-medium text-emerald-800 flex items-center gap-2">
                <span>📅</span> Status Kalender: <strong>Hari Efektif Belajar ({{ $workDaysLabel }})</strong> — Laporan otomatis aktif.
            </div>
        @else
            <div class="pt-2.5 border-t border-amber-300 text-xs font-medium text-amber-800 flex items-center gap-2">
                <span>🏖️</span> Status Kalender: <strong>Hari Libur Sekolah ({{ $holidayReason }} / {{ $workDaysLabel }})</strong> — Laporan harian otomatis dijeda &amp; tidak dikirim.
            </div>
        @endif
    </div>
    @else
    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 space-y-4">
        <div class="flex items-start gap-4">
            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center border border-rose-200">
                <svg class="w-6 h-6 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            </div>
            <div class="flex-1">
                <p class="font-black text-rose-900 text-lg">Scheduler Tidak Terdeteksi</p>
                <p class="text-sm text-rose-700 mt-0.5">
                    @if($schedulerLastRun)
                        Terakhir terdeteksi: <strong>{{ $schedulerLastRun }}</strong> ({{ $schedulerAgeLabel }})
                    @else
                        Belum pernah terdeteksi sejak instalasi.
                    @endif
                </p>
                <p class="text-sm text-rose-800 mt-1.5 font-bold">⚠️ Laporan otomatis TIDAK akan berjalan sampai scheduler diaktifkan.</p>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-rose-100 p-4 space-y-2">
            <p class="text-xs font-black text-slate-800 uppercase tracking-wider">📋 Panduan Mengaktifkan Scheduler (HestiaCP)</p>
            <ol class="text-sm text-slate-600 space-y-1.5 list-decimal list-inside ml-2">
                <li>Login ke <strong>HestiaCP</strong> → menu <strong>Cron Jobs</strong></li>
                <li>Klik tombol <strong>Add Cron Job</strong></li>
                <li>Set semua kolom waktu ke <strong>*</strong> (setiap menit)</li>
                <li>Isi kolom <strong>Command</strong> dengan perintah di bawah ini:</li>
            </ol>
            <div class="bg-slate-900 text-emerald-400 text-xs font-mono rounded-lg p-3 break-all select-all shadow-inner mt-2">
                /usr/bin/php8.4 {{ base_path('artisan') }} schedule:run >> /dev/null 2>&1
            </div>
        </div>
        <div>
            <button wire:click="testSchedulerRun" wire:loading.attr="disabled" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold rounded-xl bg-slate-900 hover:bg-slate-800 text-white transition-colors shadow-md disabled:opacity-50">
                <span wire:loading.remove wire:target="testSchedulerRun" class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    Test Jalankan Sekarang
                </span>
                <span wire:loading wire:target="testSchedulerRun" class="flex items-center gap-2">
                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    Menjalankan...
                </span>
            </button>
        </div>
    </div>
    @endif

    {{-- Tabs Navigation --}}
    <div class="border-b border-slate-200">
        <nav class="-mb-px flex space-x-6 overflow-x-auto" aria-label="Tabs">
            <button wire:click="setActiveTab('siswa')" class="{{ $activeTab === 'siswa' ? 'border-brand-primary text-brand-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                Notifikasi Kehadiran Siswa
            </button>
            <button wire:click="setActiveTab('belum')" class="{{ $activeTab === 'belum' ? 'border-brand-primary text-brand-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                Notifikasi Belum Hadir
            </button>
            <button wire:click="setActiveTab('sholat')" class="{{ $activeTab === 'sholat' ? 'border-brand-primary text-brand-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                Notifikasi Sholat Dhuhur
            </button>
            <button wire:click="setActiveTab('ekskul')" class="{{ $activeTab === 'ekskul' ? 'border-brand-primary text-brand-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                Notifikasi Ekstrakurikuler
            </button>
            <button wire:click="setActiveTab('ijin')" class="{{ $activeTab === 'ijin' ? 'border-brand-primary text-brand-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                Notifikasi Ijin Online
            </button>
            <button wire:click="setActiveTab('harian')" class="{{ $activeTab === 'harian' ? 'border-brand-primary text-brand-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" /></svg>
                Laporan Harian Kelas
            </button>
            <button wire:click="setActiveTab('sekolah')" class="{{ $activeTab === 'sekolah' ? 'border-brand-primary text-brand-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }} whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm flex items-center gap-2 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                Rekap Seluruh Sekolah
            </button>
        </nav>
    </div>

    {{-- Form Content --}}
    <form wire:submit.prevent="save" class="space-y-6">
        
        {{-- TAB 1: KEHADIRAN SISWA --}}
        <div class="{{ $activeTab === 'siswa' ? 'block' : 'hidden' }} space-y-6">
            {{-- Terlambat --}}
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Aturan Notifikasi: Terlambat</h3>
                    <p class="text-sm text-slate-500 mt-1">Sistem akan otomatis mendeteksi ketika siswa berstatus Telat dan mengirimkan pesan WA sesuai template di bawah ini.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="telat_notif_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Notifikasi Terlambat</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: {{ json_encode($recipientOptions) }},
                                selected: @entangle('telat_notif_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <p class="text-xs text-slate-500 mt-1.5 italic">💡 Pilihan Guru BK/BP otomatis difilter hanya ke Guru BK pembina kelas siswa terkait (sesuai Manajemen Akses Portal).</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan Terlambat</label>
                        <textarea wire:model="telat_notif_template_pesan" rows="5" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors"></textarea>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Placeholder: {nama_siswa}, {kelas}, {tanggal}, {jam}, {nama_wali_kelas}, {nama_sekolah}</p>
                    </div>
                </div>
            </div>

            {{-- Sakit/Izin/Alpa --}}
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Aturan Notifikasi: Sakit / Izin / Alpa</h3>
                    <p class="text-sm text-slate-500 mt-1">Sistem akan otomatis mendeteksi ketika siswa berstatus Sakit, Izin, atau Alpa dan mengirimkan pesan WA sesuai template di bawah ini.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="student_notif_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Notifikasi (Sakit / Izin / Alpa)</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: {{ json_encode($recipientOptions) }},
                                selected: @entangle('student_notif_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <p class="text-xs text-slate-500 mt-1.5 italic">💡 Pilihan Guru BK/BP otomatis difilter hanya ke Guru BK pembina kelas siswa terkait (sesuai Manajemen Akses Portal).</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan Sakit/Izin/Alpa</label>
                        <textarea wire:model="student_notif_template_pesan" rows="5" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors"></textarea>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Placeholder {status_kehadiran} akan terisi dinamis (Sakit/Izin/Alpa). Placeholder lain: {nama_siswa}, {kelas}, {tanggal}, {jam}, {nama_wali_kelas}, {nama_sekolah}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB: BELUM HADIR --}}
        <div class="{{ $activeTab === 'belum' ? 'block' : 'hidden' }} space-y-6">
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Pengaturan Notifikasi Belum Presensi Pagi</h3>
                    <p class="text-sm text-slate-500 mt-1">Notifikasi konfirmasi kehadiran dikirim otomatis oleh sistem sesuai jam cut-off atau secara manual kepada orang tua siswa yang belum presensi pagi di Kiosk atau Portal Presensi.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model="belum_notif_is_active" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                                <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Fitur Notifikasi Belum Presensi</span>
                            </label>
                        </div>

                        <div class="flex items-center gap-3">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model="belum_notif_is_auto_send" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                                <span class="ml-3 text-sm font-bold text-slate-700">Kirim Otomatis Notifikasi Belum Presensi</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Jam Pengiriman (Cut-off Time)</label>
                        <input type="time" wire:model="belum_notif_auto_send_time" class="w-48 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-2 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors">
                        <p class="text-xs text-slate-500 mt-1">Contoh: 07:30. Sistem otomatis mengirim WA ke orang tua siswa yang belum absen saat jam cut-off tercapai pada hari efektif sekolah.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: {{ json_encode($recipientOptions) }},
                                selected: @entangle('belum_notif_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan Belum Hadir</label>
                        <textarea wire:model="belum_notif_template_pesan" rows="7" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors font-mono"></textarea>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Placeholder: {nama_siswa}, {kelas}, {tanggal}, {nama_wali_kelas}, {nama_sekolah}</p>
                    </div>
                </div>
            </div>

            {{-- Kirim Manual Notifikasi Belum Hadir --}}
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex items-center gap-3">
                    <div class="p-2 bg-brand-primary/10 rounded-lg">
                        <svg class="w-5 h-5 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Kirim Manual Notifikasi Belum Hadir</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Kirim notifikasi ke orang tua siswa yang belum hadir hari ini secara manual. Maksimal 5x per hari.</p>
                    </div>
                </div>
                <div class="p-6">
                    @if(!$isHariSekolah)
                    <div class="space-y-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800">
                            🏖️ Status: Hari Libur Sekolah ({{ $holidayReason }})
                        </span>
                        <p class="text-sm text-slate-500 font-medium">Hari ini adalah hari libur sekolah. Pengiriman notifikasi belum hadir dinonaktifkan demi mencegah terkirimnya pesan di hari libur.</p>
                        <button disabled class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-200 text-slate-400 text-sm font-bold cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                            Kirim Notifikasi Belum Hadir Sekarang
                        </button>
                    </div>
                    @elseif($canSendBelumManual)
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <span>Tanggal hari ini: <strong class="font-bold text-slate-900">{{ date('d M Y') }}</strong></span>
                            @if($belumManualSendCount > 0)
                            <span class="ml-2 inline-flex items-center px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-blue-100 text-blue-700">Terkirim {{ $belumManualSendCount }} dari 5x</span>
                            @else
                            <span class="ml-2 inline-flex items-center px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-700">Belum dikirim (Maks 5x)</span>
                            @endif
                        </div>
                        <button type="button" wire:click="confirmSendBelumManual" wire:confirm="Yakin ingin mengirim notifikasi WA ke orang tua dari semua siswa yang belum hadir sekarang? (Pengiriman ke-{{ $belumManualSendCount + 1 }} dari maksimal 5x hari ini)" class="inline-flex items-center gap-2 px-5 py-2.5 bg-brand-primary hover:bg-indigo-700 text-white rounded-xl text-sm font-bold transition-all shadow-md shadow-brand-primary/20">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                            Kirim Notifikasi Belum Hadir Sekarang ({{ $belumManualSendCount }}/5)
                        </button>
                    </div>
                    @else
                    <div class="space-y-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            Batas pengiriman tercapai: 5 dari 5x hari ini
                        </span>
                        <p class="text-sm text-slate-500 font-medium">Pengiriman manual sudah mencapai batas maksimal 5x hari ini. Tersedia kembali besok.</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- TAB: SHOLAT DHUHUR --}}
        <div class="{{ $activeTab === 'sholat' ? 'block' : 'hidden' }} space-y-6">
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Aturan Notifikasi: Presensi Sholat Dhuhur</h3>
                    <p class="text-sm text-slate-500 mt-1">Format pesan WA yang dikirimkan ke orang tua untuk siswa Muslim yang belum tercatat presensi Sholat Dhuhur berjamaah di sekolah.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="sholat_dhuhur_notif_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Notifikasi Sholat Dhuhur</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: {{ json_encode($recipientOptions) }},
                                selected: @entangle('sholat_dhuhur_notif_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan Sholat Dhuhur</label>
                        <textarea wire:model="sholat_dhuhur_notif_template_pesan" rows="7" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors font-mono"></textarea>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Placeholder: {nama_siswa}, {kelas}, {tanggal}, {nama_wali_kelas}, {nama_sekolah}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm border border-amber-200 rounded-2xl overflow-hidden">
                <div class="bg-amber-50/70 px-6 py-4 border-b border-amber-200">
                    <h3 class="text-lg font-bold text-slate-900">Aturan Notifikasi: Presensi Sholat Dhuha</h3>
                    <p class="text-sm text-slate-500 mt-1">Format pesan WA yang dikirimkan ke orang tua siswa Muslim yang belum tercatat presensi Sholat Dhuha pada hari jadwal aktif.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex flex-wrap items-center gap-6">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model.live="sholat_dhuha_notif_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-600"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Notifikasi Sholat Dhuha</span>
                        </label>

                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model.live="sholat_dhuha_notif_is_auto_send" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-600"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Kirim Otomatis (Scheduler)</span>
                        </label>

                        @if($sholat_dhuha_notif_is_auto_send)
                            <div class="flex items-center gap-2">
                                <label class="text-xs font-bold text-slate-600">Jam Cutoff (WIB):</label>
                                <input type="time" wire:model="sholat_dhuha_notif_auto_send_time" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm font-bold text-slate-800">
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan Sholat Dhuha</label>
                        <textarea wire:model="sholat_dhuha_notif_template_pesan" rows="7" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition-colors font-mono"></textarea>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Placeholder: {nama_siswa}, {kelas}, {tanggal}, {nama_wali_kelas}, {nama_sekolah}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB: EKSTRAKURIKULER (OPSI A) --}}
        <div class="{{ $activeTab === 'ekskul' ? 'block' : 'hidden' }} space-y-6">
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Aturan Notifikasi: Presensi Ekstrakurikuler (Per Sesi Pertemuan)</h3>
                    <p class="text-sm text-slate-500 mt-1">Format pesan WA yang dikirimkan secara manual per pertemuan kepada orang tua anggota aktif yang belum tercatat Hadir/Izin/Sakit.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="ekskul_notif_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Notifikasi Ekstrakurikuler</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: { 'ortu': 'Orang Tua Siswa', 'wali_kelas': 'Wali Kelas' },
                                selected: @entangle('ekskul_notif_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan Ekstrakurikuler</label>
                        <textarea wire:model="ekskul_notif_template_pesan" rows="7" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors font-mono"></textarea>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Placeholder: {nama_siswa}, {kelas}, {nama_ekskul}, {judul_kegiatan}, {tanggal}, {nama_pembina}, {nama_wali_kelas}, {nama_sekolah}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2: IJIN ONLINE --}}
        <div class="{{ $activeTab === 'ijin' ? 'block' : 'hidden' }} space-y-6">
            {{-- Pengajuan Ijin --}}
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Aturan Notifikasi: Pengajuan Ijin (Oleh Siswa)</h3>
                    <p class="text-sm text-slate-500 mt-1">Sistem akan mengirim pesan WA saat siswa membuat pengajuan Ijin/Sakit melalui Portal Siswa.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="leave_request_notif_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Notifikasi Pengajuan Ijin</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: {{ json_encode($recipientOptions) }},
                                selected: @entangle('leave_request_notif_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan Pengajuan Ijin</label>
                        <textarea wire:model="leave_request_notif_template_pesan" rows="5" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors"></textarea>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Placeholder: {nama_siswa}, {kelas}, {jenis_ijin}, {tanggal_mulai}, {tanggal_selesai}, {alasan}, {nama_wali_kelas}, {link_detail}, {link_konfirmasi}</p>
                    </div>
                </div>
            </div>

            {{-- Persetujuan Ijin --}}
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Aturan Notifikasi: Persetujuan Ijin (Oleh Guru)</h3>
                    <p class="text-sm text-slate-500 mt-1">Sistem akan mengirim pesan WA saat guru (Wali Kelas) memberikan persetujuan atau menolak pengajuan ijin.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="leave_approval_notif_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Notifikasi Persetujuan Ijin</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: {{ json_encode($recipientOptions) }},
                                selected: @entangle('leave_approval_notif_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan Persetujuan Ijin</label>
                        <textarea wire:model="leave_approval_notif_template_pesan" rows="5" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors"></textarea>
                        <p class="text-xs text-slate-500 mt-2 font-medium">Placeholder: {nama_siswa}, {jenis_ijin}, {tanggal_mulai}, {tanggal_selesai}, {status_persetujuan}, {nama_guru}, {alasan_penolakan}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3: HARIAN KELAS --}}
        <div class="{{ $activeTab === 'harian' ? 'block' : 'hidden' }} space-y-6">
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Pengaturan Laporan Harian Wali Kelas</h3>
                    <p class="text-sm text-slate-500 mt-1">Laporan harian dikirim otomatis oleh sistem sesuai jam cutoff pada Hari Efektif Sekolah. Toleransi pengiriman: 1 jam setelah jam cutoff.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="daily_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Laporan Harian</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Jam Pengiriman (Cut-off Time)</label>
                        <input type="time" wire:model="daily_cutoff_time" class="w-48 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-2 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: {{ json_encode($dailyRecipientOptions) }},
                                selected: @entangle('daily_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Pesan</label>
                        <textarea wire:model="daily_template_pesan" rows="7" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors"></textarea>
                        <div class="space-y-1.5 text-xs text-slate-600 bg-slate-50 p-3.5 rounded-xl border border-slate-200 mt-2 font-medium">
                            <p class="font-bold text-slate-800">📌 Daftar Placeholder Tersedia:</p>
                            <p>• <strong>Statistik Angka:</strong> <code>{nama_kelas}</code>, <code>{tanggal}</code>, <code>{total_siswa}</code>, <code>{jumlah_hadir}</code>, <code>{jumlah_terlambat}</code>, <code>{jumlah_sakit}</code>, <code>{jumlah_izin}</code>, <code>{jumlah_alpa}</code></p>
                            <p>• <strong>Format Baris Koma (Segaris):</strong> <code>{nama_sakit}</code>, <code>{nama_izin}</code>, <code>{nama_alpa}</code>, <code>{nama_terlambat}</code>, <code>{nama_belum_presensi}</code><br><span class="italic text-slate-500">Contoh hasil: Budi Santoso, Ani Wijaya (atau "-" jika tidak ada).</span></p>
                            <p>• <strong>Format Daftar Baris per Baris:</strong> <code>{daftar_sakit}</code>, <code>{daftar_izin}</code>, <code>{daftar_alpa}</code>, <code>{daftar_terlambat}</code>, <code>{daftar_belum_presensi}</code><br><span class="italic text-slate-500">Contoh hasil:<br>- Budi Santoso<br>- Ani Wijaya<br>(atau "Tidak ada" jika tidak ada).</span></p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kirim Manual --}}
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex items-center gap-3">
                    <div class="p-2 bg-brand-primary/10 rounded-lg">
                        <svg class="w-5 h-5 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Kirim Manual Laporan Harian</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Kirim laporan harian hari ini secara manual. Maksimal 5x per hari.</p>
                    </div>
                </div>
                <div class="p-6">
                    @if(!$isHariSekolah)
                    <div class="space-y-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800">
                            🏖️ Status: Hari Libur Sekolah ({{ $holidayReason }})
                        </span>
                        <p class="text-sm text-slate-500 font-medium">Hari ini adalah hari libur sekolah. Pengiriman laporan harian dinonaktifkan demi mencegah terkirimnya pesan di hari libur.</p>
                        <button disabled class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-200 text-slate-400 text-sm font-bold cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                            Kirim Laporan Harian Sekarang
                        </button>
                    </div>
                    @elseif($canSendDailyManual)
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <span>Tanggal hari ini: <strong class="font-bold text-slate-900">{{ date('d M Y') }}</strong></span>
                            @if($dailyManualSendCount > 0)
                            <span class="ml-2 inline-flex items-center px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-blue-100 text-blue-700">Terkirim {{ $dailyManualSendCount }} dari 5x</span>
                            @else
                            <span class="ml-2 inline-flex items-center px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-700">Belum dikirim (Maks 5x)</span>
                            @endif
                        </div>
                        <button type="button" wire:click="confirmSendDailyManual" wire:confirm="Yakin ingin kirim laporan harian presensi ke semua wali kelas sekarang? (Pengiriman ke-{{ $dailyManualSendCount + 1 }} dari maksimal 5x hari ini)" class="inline-flex items-center gap-2 px-5 py-2.5 bg-brand-primary hover:bg-indigo-700 text-white rounded-xl text-sm font-bold transition-all shadow-md shadow-brand-primary/20">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                            Kirim Laporan Harian Sekarang ({{ $dailyManualSendCount }}/5)
                        </button>
                    </div>
                    @else
                    <div class="space-y-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            Batas pengiriman tercapai: 5 dari 5x hari ini
                        </span>
                        <p class="text-sm text-slate-500 font-medium">Pengiriman manual sudah mencapai batas maksimal 5x hari ini. Tersedia kembali besok.</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- TAB 4: REKAP SEKOLAH --}}
        <div class="{{ $activeTab === 'sekolah' ? 'block' : 'hidden' }} space-y-6">
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">Pengaturan Rekap Seluruh Sekolah</h3>
                    <p class="text-sm text-slate-500 mt-1">Rekap presensi seluruh kelas sekaligus (Helicopter View) untuk Manajemen Sekolah pada Hari Efektif Sekolah. Toleransi pengiriman: 1 jam setelah jam cutoff.</p>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-center gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="school_is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                            <span class="ml-3 text-sm font-bold text-slate-700">Aktifkan Laporan Rekap Sekolah</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Jam Pengiriman (Cut-off Time)</label>
                        <input type="time" wire:model="school_cutoff_time" class="w-48 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-2 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Kirim Ke (Penerima)</label>
                        <div x-data="{
                                options: {{ json_encode($schoolRecipientOptions) }},
                                selected: @entangle('school_recipients'),
                                open: false,
                                toggle(key) {
                                    if (this.selected.includes(key)) {
                                        this.selected = this.selected.filter(i => i !== key);
                                    } else {
                                        this.selected.push(key);
                                    }
                                }
                            }" class="relative">
                            <div @click="open = !open" class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-3 py-2 cursor-pointer flex flex-wrap gap-2 items-center focus-within:ring-2 focus-within:ring-brand-primary focus-within:border-brand-primary transition-colors">
                                <template x-if="selected.length === 0">
                                    <span class="text-slate-500">Pilih satu atau beberapa penerima...</span>
                                </template>
                                <template x-for="item in selected" :key="item">
                                    <span class="inline-flex items-center gap-1 bg-brand-primary/10 text-brand-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                        <span x-text="options[item] || item"></span>
                                        <svg @click.stop="toggle(item)" class="w-3 h-3 cursor-pointer hover:text-brand-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" :class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div x-show="open" @click.away="open = false" x-transition.opacity.duration.200ms class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1">
                                <template x-for="[key, label] in Object.entries(options)" :key="key">
                                    <div @click="toggle(key)" class="px-3 py-2 text-sm rounded-lg cursor-pointer flex items-center justify-between hover:bg-slate-50 transition-colors" :class="selected.includes(key) ? 'text-brand-primary font-bold bg-brand-primary/5' : 'text-slate-700'">
                                        <span x-text="label"></span>
                                        <svg x-show="selected.includes(key)" class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Header</label>
                        <textarea wire:model="school_template_header" rows="3" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors"></textarea>
                        <p class="text-xs text-slate-500 mt-1 font-medium">Placeholder: {nama_sekolah}, {hari}, {tanggal}, {angkatan}, {tingkat}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Baris per Kelas</label>
                        <textarea wire:model="school_template_row" rows="9" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors"></textarea>
                        <div class="space-y-1 text-xs text-slate-600 bg-slate-50 p-3.5 rounded-xl border border-slate-200 mt-2 font-medium">
                            <p>Pesan otomatis dikirim terpisah per angkatan (Kelas 7, 8, 9). Template diulang untuk setiap kelas pada angkatan bersangkutan.</p>
                            <p><strong>Placeholder Tersedia:</strong> <code>{nama_kelas}</code>, <code>{total_siswa}</code>, <code>{jumlah_hadir}</code>, <code>{jumlah_terlambat}</code>, <code>{nama_terlambat}</code>, <code>{jumlah_sakit}</code>, <code>{nama_sakit}</code>, <code>{jumlah_izin}</code>, <code>{nama_izin}</code>, <code>{jumlah_alpa}</code>, <code>{nama_alpa}</code>, <code>{jumlah_belum_presensi}</code>, <code>{nama_belum_presensi}</code></p>
                            <p class="italic text-slate-500">Keterangan: <code>{nama_sakit}</code>, <code>{nama_izin}</code>, <code>{nama_alpa}</code>, <code>{nama_belum_presensi}</code> otomatis terisi format tanda kurung <code>(Budi, Ani)</code> jika ada siswa, dan kosong jika 0.</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Template Footer</label>
                        <textarea wire:model="school_template_footer" rows="3" class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 text-sm px-4 py-3 focus:ring-2 focus:ring-brand-primary focus:border-brand-primary outline-none transition-colors"></textarea>
                    </div>
                </div>
            </div>

            {{-- Kirim Manual --}}
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex items-center gap-3">
                    <div class="p-2 bg-brand-primary/10 rounded-lg">
                        <svg class="w-5 h-5 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Kirim Manual Rekap Sekolah</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Kirim rekap seluruh sekolah hari ini secara manual. Maksimal 5x per hari.</p>
                    </div>
                </div>
                <div class="p-6">
                    @if(!$isHariSekolah)
                    <div class="space-y-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800">
                            🏖️ Status: Hari Libur Sekolah ({{ $holidayReason }})
                        </span>
                        <p class="text-sm text-slate-500 font-medium">Hari ini adalah hari libur sekolah. Pengiriman rekap presensi seluruh sekolah dinonaktifkan demi mencegah terkirimnya pesan di hari libur.</p>
                        <button disabled class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-200 text-slate-400 text-sm font-bold cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                            Kirim Rekap Sekolah Sekarang
                        </button>
                    </div>
                    @elseif($canSendSchoolManual)
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <span>Tanggal hari ini: <strong class="font-bold text-slate-900">{{ date('d M Y') }}</strong></span>
                            @if($schoolManualSendCount > 0)
                            <span class="ml-2 inline-flex items-center px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-blue-100 text-blue-700">Terkirim {{ $schoolManualSendCount }} dari 5x</span>
                            @else
                            <span class="ml-2 inline-flex items-center px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-700">Belum dikirim (Maks 5x)</span>
                            @endif
                        </div>
                        <button type="button" wire:click="confirmSendSchoolManual" wire:confirm="Yakin ingin kirim rekap presensi seluruh sekolah sekarang? (Pengiriman ke-{{ $schoolManualSendCount + 1 }} dari maksimal 5x hari ini)" class="inline-flex items-center gap-2 px-5 py-2.5 bg-brand-primary hover:bg-indigo-700 text-white rounded-xl text-sm font-bold transition-all shadow-md shadow-brand-primary/20">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                            Kirim Rekap Sekolah Sekarang ({{ $schoolManualSendCount }}/5)
                        </button>
                    </div>
                    @else
                    <div class="space-y-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            Batas pengiriman tercapai: 5 dari 5x hari ini
                        </span>
                        <p class="text-sm text-slate-500 font-medium">Pengiriman manual sudah mencapai batas maksimal 5x hari ini. Tersedia kembali besok.</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Evolution API Disclaimer --}}
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1">
            <p class="font-bold text-slate-800">ℹ️ Pemberitahuan Lisensi &amp; Sanggahan (Attribution &amp; Trademark Notice):</p>
            <p>• Layanan notifikasi ini didukung oleh infrastruktur open-source <strong>Evolution API</strong> (Apache License 2.0 / Evolution Foundation).</p>
            <p>• <em>Disclaimer:</em> Sistem ERP ini merupakan perangkat lunak independen dan tidak berafiliasi, diawasi, atau didukung secara resmi oleh WhatsApp maupun Meta Platforms, Inc. WhatsApp® adalah merek dagang terdaftar milik Meta Platforms, Inc.</p>
        </div>

        {{-- Sticky Footer Save Button --}}
        <div class="sticky bottom-6 z-30 pt-6">
            <div class="bg-white/80 backdrop-blur-md shadow-lg border border-slate-200 rounded-2xl p-4 flex items-center justify-between">
                <p class="text-xs text-slate-500 font-medium px-2">Pastikan pengaturan sudah benar sebelum menyimpan.</p>
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-sm font-bold transition-colors shadow-md">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    Simpan Pengaturan
                </button>
            </div>
        </div>
    </form>
</div>
