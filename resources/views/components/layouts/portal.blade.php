<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? ('ERP Portal ' . (\App\Models\PengaturanSekolah::current()?->school_name ?? 'Sekolah')) }}</title>
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <!-- Favicon -->
        @php
            $sekolah = \App\Models\PengaturanSekolah::current();
            $favicon = $sekolah?->school_logo_path ? asset('storage/' . $sekolah->school_logo_path) : asset('favicon.ico');
        @endphp
        <link rel="icon" type="image/png" href="{{ $favicon }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            [x-cloak] { display: none !important; }
            .tox-tinymce-aux, .tox-silver-sink { z-index: 99999 !important; }
            trix-toolbar [data-trix-button-group="file-tools"] { display: none; }
            trix-editor { min-height: 150px; background: white; }
            trix-editor ul, .trix-content ul { list-style-type: disc !important; padding-left: 1.5rem !important; margin-top: 0.5rem; margin-bottom: 0.5rem; }
            trix-editor ol, .trix-content ol { list-style-type: decimal !important; padding-left: 1.5rem !important; margin-top: 0.5rem; margin-bottom: 0.5rem; }
            trix-editor a, .trix-content a { color: #2563eb; text-decoration: underline; }
            trix-editor strong, .trix-content strong { font-weight: bold; }
        </style>

        @php
            $themeSettings = \App\Models\PengaturanSekolah::current();
        @endphp

        @if($themeSettings)
            <style>
                :root {
                    @if($themeSettings->theme_primary) --color-brand-primary: {{ $themeSettings->theme_primary }}; @endif
                    @if($themeSettings->theme_secondary) --color-brand-secondary: {{ $themeSettings->theme_secondary }}; @endif
                    @if($themeSettings->theme_accent) --color-brand-accent: {{ $themeSettings->theme_accent }}; @endif
                    @if($themeSettings->theme_warning) --color-brand-warning: {{ $themeSettings->theme_warning }}; @endif
                    @if($themeSettings->theme_danger) --color-brand-danger: {{ $themeSettings->theme_danger }}; @endif
                    @if($themeSettings->theme_info) --color-brand-info: {{ $themeSettings->theme_info }}; @endif
                }
            </style>
        @endif
        <!-- Reset sidebar default for tablet/small screen: always collapse on screens < 1280px unless user explicitly expanded -->
        <script>
            (function() {
                // Force collapse on tablet screens (< 1280px) if sidebar is currently expanded (false) or unset
                var s = localStorage.getItem('portal_sidebar_collapsed');
                var w = window.innerWidth;
                if (w < 1280 && (s === null || s === 'false')) {
                    localStorage.setItem('portal_sidebar_collapsed', 'true');
                }
            })();
        </script>
    </head>
    <body class="font-sans antialiased text-gray-900 bg-gray-50 flex overflow-hidden" style="height: 100dvh; max-height: 100dvh;" x-data="{ sidebarOpen: false, sidebarCollapsed: (() => { const s = localStorage.getItem('portal_sidebar_collapsed'); return s === null ? window.innerWidth < 1280 : s === 'true'; })(), windowWidth: window.innerWidth, get isCollapsed() { return this.sidebarCollapsed && this.windowWidth >= 1024; } }" x-init="window.addEventListener('resize', () => { windowWidth = window.innerWidth; }); $watch('sidebarCollapsed', val => localStorage.setItem('portal_sidebar_collapsed', val));">

        @php
            $user = Auth::guard('web')->user();
            $isPerpusRoute = request()->is('portal-perpustakaan*');
            $isPresensiRoute = request()->is('portal-presensi*') && !request()->is('portal-presensi/scan*');
            $isWebRoute = request()->is('portal-web*');
            $isSetupRoute = request()->is('portal-setup*');
            $isGuruRoute = request()->is('portal-guru*');
            $isSiswaRoute = request()->is('portal-siswa*');

            $isSuper = $user && ($user->isSuperAdmin() || $user->hasRole('super_admin'));

            // Tentukan Judul Portal yang sedang aktif
            if ($isSetupRoute) {
                $currentPortalTitle = 'Portal Setup & Instalasi';
            } elseif ($isWebRoute) {
                $currentPortalTitle = 'Portal Web';
            } elseif ($isPerpusRoute) {
                $currentPortalTitle = 'Portal Perpustakaan';
            } elseif ($isPresensiRoute) {
                $currentPortalTitle = 'Portal Presensi';
            } elseif ($isGuruRoute) {
                $currentPortalTitle = 'Portal Guru';
            } elseif ($isSiswaRoute || ($user && $user->hasRole('siswa'))) {
                $currentPortalTitle = 'Portal Siswa';
            } else {
                $currentPortalTitle = 'Portal ERP';
            }

            // Tentukan Hak Akses Nyata Pengguna
            if ($user && $user->hasRole('siswa')) {
                $userRole = 'Siswa';
                $userName = $user->student?->nama ?? $user->name;
                $logoutRoute = route('portal-siswa.logout');
                $activeDashboard = route('portal-siswa.dashboard');
            } elseif ($isSuper) {
                $userRole = 'Super Admin';
                $userName = $user?->name ?? 'Admin';
                $logoutRoute = $isSetupRoute ? route('portal-setup.logout') : ($isWebRoute ? route('portal-web.logout') : ($isPerpusRoute ? route('portal-perpustakaan.logout') : ($isPresensiRoute ? route('portal-presensi.logout') : ($isGuruRoute ? route('portal-guru.logout') : '/'))));
                $activeDashboard = $isSetupRoute ? route('portal-setup.dashboard') : ($isWebRoute ? route('portal-web.dashboard') : ($isPerpusRoute ? route('portal-perpustakaan.dashboard') : ($isPresensiRoute ? route('portal-presensi.dashboard') : ($isGuruRoute ? route('portal-guru.dashboard') : '/admin'))));
            } elseif ($user && $user->hasRole('admin_portal_setup')) {
                $userRole = 'Admin Setup';
                $userName = $user?->name ?? 'Admin';
                $logoutRoute = route('portal-setup.logout');
                $activeDashboard = route('portal-setup.dashboard');
            } elseif ($user && $user->hasRole('admin_portal_web')) {
                $userRole = 'Admin Web';
                $userName = $user?->name ?? 'Admin';
                $logoutRoute = route('portal-web.logout');
                $activeDashboard = route('portal-web.dashboard');
            } elseif ($user && ($user->hasRole(['wali_kelas', 'guru']) || $user->teacher)) {
                $userRole = 'Guru';
                $userName = $user->teacher?->nama ?? $user->name;
                $logoutRoute = route('portal-guru.logout');
                $activeDashboard = route('portal-guru.dashboard');
            } elseif ($user && ($user->hasRole('petugas_perpustakaan') || $user->hasRole('admin_perpustakaan'))) {
                $userRole = 'Petugas Perpustakaan';
                $userName = $user?->name ?? 'Petugas';
                $logoutRoute = route('portal-perpustakaan.logout');
                $activeDashboard = route('portal-perpustakaan.dashboard');
            } elseif ($user && ($user->hasRole('admin_portal_presensi') || $user->hasRole('petugas_presensi'))) {
                $userRole = $user->hasRole('admin_portal_presensi') ? 'Admin Presensi' : 'Petugas Presensi';
                $userName = $user?->name ?? 'Admin';
                $logoutRoute = route('portal-presensi.logout') ?? '/';
                $activeDashboard = route('portal-presensi.dashboard');
            } else {
                $userRole = 'Staff';
                $userName = $user?->name ?? 'Tamu';
                $logoutRoute = '/';
                $activeDashboard = '/';
            }

            // Akses Multi Portal
            $canAccessGuru = $isSuper || ($user && ($user->hasRole(['wali_kelas', 'guru']) || $user->teacher));
            $canAccessPresensi = $isSuper || ($user && ($user->hasRole(['admin_portal_presensi', 'petugas_presensi']) || $user->roles->contains(fn($r) => str_starts_with($r->name, 'admin_presensi'))));
            $canAccessPerpus = $isSuper || ($user && ($user->hasRole(['petugas_perpustakaan', 'admin_perpustakaan']) || $user->roles->contains(fn($r) => str_contains($r->name, 'admin_perpustakaan'))));
            $canAccessWeb = $isSuper || ($user && $user->hasRole('admin_portal_web'));
            $hasMultiplePortals = $isSuper || collect([$canAccessGuru, $canAccessPresensi, $canAccessPerpus, $canAccessWeb])->filter()->count() > 1;
        @endphp

        <!-- Mobile sidebar backdrop -->
        <div x-show="sidebarOpen" class="fixed inset-0 z-40 bg-gray-900/80 backdrop-blur-sm lg:hidden transition-opacity"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false" style="display: none;"></div>

        <!-- Sidebar -->
        <aside class="fixed inset-y-0 left-0 z-50 bg-white border-r border-slate-200/80 flex flex-col transform transition-all duration-300 lg:translate-x-0 lg:static lg:inset-0 shadow-xl lg:shadow-none h-full"
               :class="{
                   'translate-x-0 pointer-events-auto': sidebarOpen,
                   '-translate-x-full max-lg:pointer-events-none': !sidebarOpen,
                   'w-72 lg:w-72': !isCollapsed,
                   'w-72 lg:w-20': isCollapsed
               }">

            <!-- Sidebar Header (Brand Gradient) -->
            <div class="flex items-center justify-between h-20 bg-gradient-to-r from-brand-primary to-brand-secondary text-white shadow-sm transition-all duration-300"
                 :class="isCollapsed ? 'px-3 justify-center' : 'px-6'">
                <div class="flex items-center gap-3 overflow-hidden">
                    @if($sekolah?->school_logo_path)
                        <div class="h-10 w-10 min-w-10 bg-white p-1 rounded-xl shadow-md flex items-center justify-center">
                            <img src="{{ asset('storage/' . $sekolah->school_logo_path) }}" alt="Logo" class="h-full w-full object-contain">
                        </div>
                    @else
                        <div class="h-10 w-10 min-w-10 bg-white/20 backdrop-blur-md rounded-xl flex items-center justify-center text-white border border-white/30 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        </div>
                    @endif
                    <div class="flex flex-col" x-show="!isCollapsed" x-transition.opacity>
                        <span class="font-extrabold text-white text-base leading-tight truncate w-36 tracking-tight">{{ $sekolah?->school_name ?? 'ERP Sekolah' }}</span>
                        <span class="text-[10px] text-white/80 font-bold tracking-widest uppercase opacity-90 truncate">{{ $currentPortalTitle }}</span>
                    </div>
                </div>

                <!-- Mobile close button -->
                <button @click="sidebarOpen = false" class="lg:hidden text-white/80 hover:text-white p-1">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Sidebar Navigation -->
            <div class="flex-1 overflow-y-auto py-6 space-y-1.5 bg-white transition-all duration-300" :class="isCollapsed ? 'px-2' : 'px-4'">

                @if($isSetupRoute)
                    @php
                        $isSetupDashboard = request()->routeIs('portal-setup.dashboard');
                        $isSetupDasar     = request()->routeIs('portal-setup.dasar');
                        $isSetupJabatan   = request()->routeIs('portal-setup.jabatan');
                        $isSetupMapel     = request()->routeIs('portal-setup.mapel');
                        $activeClass      = 'bg-rose-50 text-rose-700 font-bold border-r-2 border-rose-600';
                        $inactiveClass    = 'text-slate-600 hover:bg-rose-50 hover:text-rose-700 font-semibold';

                        $setupSchool = \App\Models\PengaturanSekolah::current();
                        $setupSchoolOk = $setupSchool && filled($setupSchool->school_name) && filled($setupSchool->school_address);
                        $setupYearOk   = \App\Models\TahunAjaran::where('status', 'aktif')->exists();
                        $setupClassOk  = \App\Models\Kelas::exists();
                        $setupDasarOk  = $setupSchoolOk && $setupYearOk && $setupClassOk;

                        $wajibJabatan = \App\Models\Jabatan::wajibByJenjang($setupSchool?->school_level ?? 'SMP');
                        $setupJabatanOk = \App\Models\Jabatan::whereIn('nama_jabatan', $wajibJabatan)->count() === count($wajibJabatan);
                        $setupMapelOk   = \App\Models\MataPelajaran::exists();
                    @endphp

                    {{-- SIDEBAR PORTAL SETUP & INSTALASI --}}
                    <div x-show="!isCollapsed" class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                        Tahap 1 — Fondasi Sistem
                    </div>

                    <a href="{{ route('portal-setup.dashboard') }}" :title="isCollapsed ? 'Ringkasan Setup' : ''"
                       class="flex items-center justify-between gap-2 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isSetupDashboard ? $activeClass : $inactiveClass }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            <span x-show="!isCollapsed" x-transition.opacity class="truncate">Ringkasan &amp; Ceklist</span>
                        </div>
                        @if($setupDasarOk)
                            <span x-show="!isCollapsed" class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700">OK</span>
                        @endif
                    </a>

                    <a href="{{ route('portal-setup.dasar') }}" :title="isCollapsed ? 'Sekolah, Tahun & Kelas' : ''"
                       class="flex items-center justify-between gap-2 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isSetupDasar ? $activeClass : $inactiveClass }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span x-show="!isCollapsed" x-transition.opacity class="truncate">Sekolah, Tahun &amp; Kelas</span>
                        </div>
                        @if($setupDasarOk)
                            <span x-show="!isCollapsed" class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700">OK</span>
                        @else
                            <span x-show="!isCollapsed" class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-700">Wajib</span>
                        @endif
                    </a>

                    @if($setupDasarOk)
                        <a href="{{ route('portal-setup.jabatan') }}" :title="isCollapsed ? 'Master Jabatan' : ''"
                           class="flex items-center justify-between gap-2 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isSetupJabatan ? $activeClass : $inactiveClass }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <span x-show="!isCollapsed" x-transition.opacity class="truncate">Master Jabatan</span>
                            </div>
                            @if($setupJabatanOk)
                                <span x-show="!isCollapsed" class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700">OK</span>
                            @else
                                <span x-show="!isCollapsed" class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-700">Wajib</span>
                            @endif
                        </a>
                    @else
                        <div title="Selesaikan 3 Setup Dasar dulu untuk membuka Master Jabatan"
                             class="flex items-center justify-between gap-2 py-2.5 px-3 rounded-xl text-sm text-slate-400 bg-slate-50/70 cursor-not-allowed">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span x-show="!isCollapsed" x-transition.opacity class="truncate">Master Jabatan</span>
                            </div>
                            <span x-show="!isCollapsed" class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-200/80 text-slate-500">Terkunci</span>
                        </div>
                    @endif

                    @if($setupDasarOk)
                        <a href="{{ route('portal-setup.mapel') }}" :title="isCollapsed ? 'Master Mata Pelajaran' : ''"
                           class="flex items-center justify-between gap-2 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isSetupMapel ? $activeClass : $inactiveClass }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                <span x-show="!isCollapsed" x-transition.opacity class="truncate">Master Mata Pelajaran</span>
                            </div>
                            @if($setupMapelOk)
                                <span x-show="!isCollapsed" class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700">OK</span>
                            @else
                                <span x-show="!isCollapsed" class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-700">Wajib</span>
                            @endif
                        </a>
                    @else
                        <div title="Selesaikan 3 Setup Dasar dulu untuk membuka Master Mata Pelajaran"
                             class="flex items-center justify-between gap-2 py-2.5 px-3 rounded-xl text-sm text-slate-400 bg-slate-50/70 cursor-not-allowed">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span x-show="!isCollapsed" x-transition.opacity class="truncate">Master Mata Pelajaran</span>
                            </div>
                            <span x-show="!isCollapsed" class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-200/80 text-slate-500">Terkunci</span>
                        </div>
                    @endif

                @elseif($isWebRoute)
                    @php
                        $isDashboard  = request()->routeIs('portal-web.dashboard');
                        $isArtikel    = request()->routeIs('portal-web.artikel');
                        $isPrestasi   = request()->routeIs('portal-web.prestasi');
                        $isGaleri     = request()->routeIs('portal-web.galeri');
                        $isMicrosite  = request()->routeIs('portal-web.microsite*');
                        $isPublikasi  = $isArtikel || $isPrestasi || $isGaleri || $isMicrosite;

                        $isPelayanan  = request()->routeIs('portal-web.pelayanan.*');
                        $isAlumni     = request()->routeIs('portal-web.alumni*');

                        $isPengaturan = request()->routeIs('portal-web.pengaturan');
                        $isAkademik   = request()->routeIs('portal-web.akademik*') || request()->is('admin/akademik*');
                        $isSarpras    = request()->routeIs('portal-web.sarpras');
                        $isPilar      = request()->routeIs('portal-web.pilar-keunggulan');
                        $isStatistik  = request()->routeIs('portal-web.statistik');
                        $isAksesCepat = request()->routeIs('portal-web.akses-cepat');
                        $isMenuAplikasi = request()->routeIs('portal-web.menu-aplikasi');
                        $isSetupWeb   = $isPengaturan || $isAkademik || $isSarpras || $isPilar || $isStatistik || $isAksesCepat || $isMenuAplikasi;

                        $activeClass  = 'bg-violet-50 text-violet-700 font-bold border-r-2 border-violet-600';
                        $inactiveClass = 'text-slate-600 hover:bg-violet-50 hover:text-violet-700 font-semibold';
                    @endphp

                    {{-- SIDEBAR PORTAL WEB --}}
                    <a href="{{ route('portal-web.dashboard') }}" :title="isCollapsed ? 'Dashboard Web' : ''"
                       class="flex items-center gap-3 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isDashboard ? $activeClass : $inactiveClass }}">
                        <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span x-show="!isCollapsed" x-transition.opacity>Dashboard Web</span>
                    </a>

                    <!-- Sub Menu Upload & Publikasi (Operasional Harian) -->
                    <div x-data="{ open: {{ ($isPublikasi || $isDashboard) ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="open = !open" :title="isCollapsed ? 'Upload & Publikasi' : ''"
                                class="w-full flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isPublikasi ? 'bg-violet-50/70 text-violet-800 font-bold' : $inactiveClass }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                                <span x-show="!isCollapsed" x-transition.opacity class="truncate">Upload &amp; Publikasi</span>
                            </div>
                            <svg x-show="!isCollapsed" :class="{'rotate-180': open}" class="w-4 h-4 shrink-0 transition-transform duration-200 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="open && !isCollapsed" x-collapse class="pl-11 pr-3 space-y-1 mt-1">
                            <a href="{{ route('portal-web.artikel') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isArtikel ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Artikel &amp; Pengumuman</a>
                            <a href="{{ route('portal-web.prestasi') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isPrestasi ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Prestasi Sekolah</a>
                            <a href="{{ route('portal-web.galeri') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isGaleri ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Galeri Foto</a>
                            <a href="{{ route('portal-web.microsite') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isMicrosite ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Microsite Sekolah &amp; Guru</a>
                        </div>
                    </div>

                    <!-- Sub Menu Pelayanan Publik -->
                    <div x-data="{ open: {{ $isPelayanan ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="open = !open" :title="isCollapsed ? 'Pelayanan Publik' : ''"
                                class="w-full flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isPelayanan ? 'bg-violet-50/70 text-violet-800 font-bold' : $inactiveClass }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span x-show="!isCollapsed" x-transition.opacity class="truncate">Pelayanan Publik</span>
                            </div>
                            <svg x-show="!isCollapsed" :class="{'rotate-180': open}" class="w-4 h-4 shrink-0 transition-transform duration-200 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="open && !isCollapsed" x-collapse class="pl-11 pr-3 space-y-1 mt-1">
                            <a href="{{ route('portal-web.pelayanan.data') }}" class="block py-2 text-sm rounded-lg transition-colors {{ request()->routeIs('portal-web.pelayanan.data') ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Data Pengaduan</a>
                            <a href="{{ route('portal-web.pelayanan.halaman') }}" class="block py-2 text-sm rounded-lg transition-colors {{ request()->routeIs('portal-web.pelayanan.halaman') ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Halaman Layanan</a>
                            <a href="{{ route('portal-web.pelayanan.faq') }}" class="block py-2 text-sm rounded-lg transition-colors {{ request()->routeIs('portal-web.pelayanan.faq') ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">FAQ Sekolah</a>
                            <a href="{{ route('portal-web.pelayanan.kategori') }}" class="block py-2 text-sm rounded-lg transition-colors {{ request()->routeIs('portal-web.pelayanan.kategori') ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Kategori</a>
                        </div>
                    </div>

                    <!-- Sub Menu Data Alumni -->
                    <div x-data="{ open: {{ $isAlumni ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="open = !open" :title="isCollapsed ? 'Data Alumni' : ''"
                                class="w-full flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isAlumni ? 'bg-violet-50/70 text-violet-800 font-bold' : $inactiveClass }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                                <span x-show="!isCollapsed" x-transition.opacity class="truncate">Data Alumni</span>
                            </div>
                            <svg x-show="!isCollapsed" :class="{'rotate-180': open}" class="w-4 h-4 shrink-0 transition-transform duration-200 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="open && !isCollapsed" x-collapse class="pl-11 pr-3 space-y-1 mt-1">
                            <a href="{{ route('portal-web.alumni') }}" class="block py-2 text-sm rounded-lg transition-colors {{ request()->routeIs('portal-web.alumni') ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Data Tracer Alumni</a>
                            <a href="{{ route('portal-web.alumni.jenjang') }}" class="block py-2 text-sm rounded-lg transition-colors {{ request()->routeIs('portal-web.alumni.jenjang') ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Pilihan Jenjang</a>
                        </div>
                    </div>

                    <!-- Sub Menu Setup Beranda & Profil (Statis / Jarang Diubah) -->
                    <div x-data="{ open: {{ $isSetupWeb ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="open = !open" :title="isCollapsed ? 'Setup Beranda & Profil' : ''"
                                class="w-full flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl text-sm transition-all {{ $isSetupWeb ? 'bg-violet-50/70 text-violet-800 font-bold' : $inactiveClass }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 min-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span x-show="!isCollapsed" x-transition.opacity class="truncate">Setup Beranda &amp; Profil</span>
                            </div>
                            <svg x-show="!isCollapsed" :class="{'rotate-180': open}" class="w-4 h-4 shrink-0 transition-transform duration-200 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="open && !isCollapsed" x-collapse class="pl-11 pr-3 space-y-1 mt-1">
                            <a href="{{ route('portal-web.pengaturan') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isPengaturan ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Profil &amp; Beranda Utama</a>
                            <a href="{{ route('portal-web.akademik') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isAkademik ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Halaman Akademik</a>
                            <a href="{{ route('portal-web.sarpras') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isSarpras ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Sarana &amp; Prasarana</a>
                            <a href="{{ route('portal-web.pilar-keunggulan') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isPilar ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Pilar Keunggulan</a>
                            <a href="{{ route('portal-web.statistik') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isStatistik ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Statistik &amp; Info</a>
                            <a href="{{ route('portal-web.akses-cepat') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isAksesCepat ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Akses Cepat</a>
                            <a href="{{ route('portal-web.menu-aplikasi') }}" class="block py-2 text-sm rounded-lg transition-colors {{ $isMenuAplikasi ? 'text-violet-700 font-bold' : 'text-slate-500 hover:text-violet-600' }}">Menu Aplikasi</a>
                        </div>
                    </div>

                    @include('components.portal-sidebar-shortcuts')

                @elseif($isPerpusRoute)
                    @php
                        $isDashboard = request()->routeIs('portal-perpustakaan.dashboard');
                        $isBuku = request()->routeIs('portal-perpustakaan.buku');
                        $isRiwayatHapusBuku = request()->routeIs('portal-perpustakaan.riwayat-hapus-buku');
                        $isInventaris = request()->routeIs('portal-perpustakaan.inventaris');
                        $isSirkulasi = request()->routeIs('portal-perpustakaan.sirkulasi') || request()->routeIs('portal-perpustakaan.sirkulasi-kiosk');
                        $isPeminjaman = request()->routeIs('portal-perpustakaan.peminjaman');
                        $isPeminjamanPaket = request()->routeIs('portal-perpustakaan.peminjaman-paket*');
                        $isKunjungan = request()->routeIs('portal-perpustakaan.kunjungan');
                        $isCetakKartu = request()->routeIs('portal-perpustakaan.cetak-kartu');
                        $isKlasifikasi = request()->routeIs('portal-perpustakaan.klasifikasi-ddc');
                    @endphp

                    <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-3 truncate" x-show="!isCollapsed" x-transition.opacity>Modul Perpustakaan</p>

                    <!-- Menu Dashboard -->
                    <a href="{{ route('portal-perpustakaan.dashboard') }}"
                       :title="isCollapsed ? 'Dashboard Perpustakaan' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isDashboard ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isDashboard ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Dashboard</span>
                    </a>

                    <!-- Menu Katalog & Input Buku -->
                    <a href="{{ route('portal-perpustakaan.buku') }}"
                       :title="isCollapsed ? 'Katalog & Input Buku' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isBuku ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isBuku ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Katalog & Input Buku</span>
                    </a>

                    <!-- Menu Riwayat Hapus Buku -->
                    <a href="{{ route('portal-perpustakaan.riwayat-hapus-buku') }}"
                       :title="isCollapsed ? 'Riwayat Hapus Buku' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isRiwayatHapusBuku ? 'bg-rose-600 text-white font-bold shadow-lg shadow-rose-600/30' : 'text-slate-600 hover:bg-slate-100 hover:text-rose-700 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isRiwayatHapusBuku ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-rose-100 group-hover:text-rose-600' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Riwayat Hapus Buku</span>
                    </a>

                    <!-- Menu Klasifikasi DDC -->
                    <a href="{{ route('portal-perpustakaan.klasifikasi-ddc') }}"
                       :title="isCollapsed ? 'Klasifikasi DDC' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isKlasifikasi ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isKlasifikasi ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Klasifikasi DDC</span>
                    </a>

                    <!-- Menu Inventaris Buku -->
                    <a href="{{ route('portal-perpustakaan.inventaris') }}"
                       :title="isCollapsed ? 'Inventaris Buku' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isInventaris ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isInventaris ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Inventaris Buku</span>
                    </a>

                    <!-- Menu Sirkulasi Peminjaman -->
                    <a href="{{ route('portal-perpustakaan.sirkulasi') }}"
                       :title="isCollapsed ? 'Sirkulasi & Peminjaman' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isSirkulasi ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isSirkulasi ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Sirkulasi</span>
                    </a>

                    <!-- Menu Peminjaman -->
                    <a href="{{ route('portal-perpustakaan.peminjaman') }}"
                       :title="isCollapsed ? 'Data Peminjaman' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isPeminjaman ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isPeminjaman ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Peminjaman</span>
                    </a>

                    <!-- Menu Peminjaman Buku Paket (1 Tahun) -->
                    <a href="{{ route('portal-perpustakaan.peminjaman-paket') }}"
                       :title="isCollapsed ? 'Peminjaman Buku Paket' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isPeminjamanPaket ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isPeminjamanPaket ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Peminjaman Buku Paket</span>
                    </a>

                    <!-- Menu Presensi Kunjungan -->
                    <a href="{{ route('portal-perpustakaan.kunjungan') }}"
                       :title="isCollapsed ? 'Riwayat Presensi Kunjungan' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isKunjungan ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isKunjungan ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Riwayat Presensi</span>
                    </a>

                    <!-- Cetak Kartu -->
                    <a href="{{ route('portal-perpustakaan.cetak-kartu') }}"
                       :title="isCollapsed ? 'Cetak Kartu Siswa' : ''"
                       class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isCetakKartu ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                       :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isCetakKartu ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Cetak Kartu</span>
                    </a>

                    @include('components.portal-sidebar-shortcuts')

                @elseif($isPresensiRoute)
                    @php
                        $isDashboard = request()->routeIs('portal-presensi.dashboard');
                        $isKehadiranDashboard = request()->routeIs('portal-presensi.kehadiran.dashboard');
                        $isInputManual = request()->routeIs('portal-presensi.input-manual');
                        $isRekapKelas = request()->routeIs('portal-presensi.rekap-kelas');
                        $isRekapSekolah = request()->routeIs('portal-presensi.rekap-sekolah');
                        $isCetakLaporan = request()->routeIs('portal-presensi.cetak-laporan');
                        $isCetakKartu = request()->routeIs('portal-presensi.cetak-kartu');
                        $isSettingNotifikasi = request()->routeIs('portal-presensi.setting-notifikasi');
                        $isPengaturanPresensi = request()->routeIs('portal-presensi.pengaturan');
                        $isDhuhurDashboard = request()->routeIs('portal-presensi.sholat-dhuhur.dashboard');
                        $isDhuhurInput = request()->routeIs('portal-presensi.sholat-dhuhur.input-manual');
                        $isDhuhurLaporan = request()->routeIs('portal-presensi.sholat-dhuhur.laporan');
                        $isDhuhaDashboard = request()->routeIs('portal-presensi.sholat-dhuha.dashboard');
                        $isDhuhaInput = request()->routeIs('portal-presensi.sholat-dhuha.input-manual');
                        $isDhuhaLaporan = request()->routeIs('portal-presensi.sholat-dhuha.laporan');
                        $isEkskulDashboard = request()->routeIs('portal-presensi.ekstrakurikuler.dashboard');
                        $isEkskulInput = request()->routeIs('portal-presensi.ekstrakurikuler.input-manual');
                        $isEkskulLaporan = request()->routeIs('portal-presensi.ekstrakurikuler.laporan');
                        $isPresensiKehadiranGroup = $isKehadiranDashboard || $isInputManual || $isCetakLaporan || $isRekapKelas || $isRekapSekolah;
                        $isSholatDhuhurGroup = $isDhuhurDashboard || $isDhuhurInput || $isDhuhurLaporan;
                        $isSholatDhuhaGroup = $isDhuhaDashboard || $isDhuhaInput || $isDhuhaLaporan;
                        $isEkskulGroup = $isEkskulDashboard || $isEkskulInput || $isEkskulLaporan;
                        $enableSholatDhuhurMenu = (bool) (\App\Models\PengaturanSekolah::current()?->enable_sholat_dhuhur ?? true);
                        $enableSholatDhuhaMenu = (bool) (\App\Models\PengaturanSekolah::current()?->enable_sholat_dhuha ?? false);
                        $enableEkskulMenu = (bool) (\App\Models\PengaturanSekolah::current()?->enable_ekstrakurikuler ?? true);
                        $defaultPresensiGroup = $isEkskulGroup
                            ? 'ekstrakurikuler'
                            : ($isSholatDhuhaGroup ? 'sholat_dhuha' : ($isSholatDhuhurGroup ? 'sholat_dhuhur' : ($isPresensiKehadiranGroup ? 'kehadiran' : '')));
                    @endphp

                    <div x-data="{ activePresensiGroup: '{{ $defaultPresensiGroup }}' }" class="space-y-1.5">
                        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-3 truncate" x-show="!isCollapsed" x-transition.opacity>Modul Presensi</p>

                        <!-- Menu Dashboard Utama -->
                        <a href="{{ route('portal-presensi.dashboard') }}"
                           :title="isCollapsed ? 'Dashboard Utama' : ''"
                           class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isDashboard ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                           :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isDashboard ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Dashboard Utama</span>
                        </a>

                        <!-- Grup Accordion: Presensi Kehadiran (Single-open siap untuk modul Sholat Dhuhur, Ekskul, dll) -->
                        <div class="space-y-1">
                            <button type="button"
                                    @click="if (isCollapsed) { sidebarCollapsed = false; activePresensiGroup = 'kehadiran'; } else { activePresensiGroup = (activePresensiGroup === 'kehadiran' ? '' : 'kehadiran'); }"
                                    :title="isCollapsed ? 'Presensi Kehadiran' : ''"
                                    class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group relative cursor-pointer {{ $isPresensiKehadiranGroup ? 'bg-brand-primary/10 text-brand-primary font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                    :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="p-1.5 rounded-lg {{ $isPresensiKehadiranGroup ? 'bg-brand-primary text-white shadow-sm' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                    </div>
                                    <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Presensi Kehadiran</span>
                                </div>
                                <svg x-show="!isCollapsed" x-transition.opacity :class="{ 'rotate-180': activePresensiGroup === 'kehadiran' }" class="w-4 h-4 shrink-0 transition-transform duration-200 {{ $isPresensiKehadiranGroup ? 'text-brand-primary' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="activePresensiGroup === 'kehadiran' && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                                <!-- Submenu: Dashboard Presensi Kehadiran -->
                                <a href="{{ route('portal-presensi.kehadiran.dashboard') }}"
                                   class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isKehadiranDashboard ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isKehadiranDashboard ? 'bg-white' : 'bg-slate-400' }}"></span>
                                    <span class="truncate">Dashboard</span>
                                </a>

                                <!-- Submenu: Input Manual -->
                                <a href="{{ route('portal-presensi.input-manual') }}"
                                   class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isInputManual ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isInputManual ? 'bg-white' : 'bg-slate-400' }}"></span>
                                    <span class="truncate">Input Manual</span>
                                </a>

                                <!-- Submenu: Rekap dan Cetak Laporan (Bulanan, Semester, Tahunan & Rekap Sekolah) -->
                                <a href="{{ route('portal-presensi.cetak-laporan') }}"
                                   class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ ($isCetakLaporan || $isRekapKelas || $isRekapSekolah) ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ ($isCetakLaporan || $isRekapKelas || $isRekapSekolah) ? 'bg-white' : 'bg-slate-400' }}"></span>
                                    <span class="truncate">Rekap dan Cetak Laporan</span>
                                </a>
                            </div>
                        </div>

                        @if($enableSholatDhuhurMenu)
                            <!-- Grup Accordion: Presensi Sholat Dhuhur -->
                            <div class="space-y-1">
                                <button type="button"
                                        @click="if (isCollapsed) { sidebarCollapsed = false; activePresensiGroup = 'sholat_dhuhur'; } else { activePresensiGroup = (activePresensiGroup === 'sholat_dhuhur' ? '' : 'sholat_dhuhur'); }"
                                        :title="isCollapsed ? 'Presensi Dhuhur' : ''"
                                        class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group relative cursor-pointer {{ $isSholatDhuhurGroup ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                        :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="p-1.5 rounded-lg {{ $isSholatDhuhurGroup ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500 group-hover:bg-teal-50 group-hover:text-teal-600' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                        </div>
                                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Presensi Dhuhur</span>
                                    </div>
                                    <svg x-show="!isCollapsed" x-transition.opacity :class="{ 'rotate-180': activePresensiGroup === 'sholat_dhuhur' }" class="w-4 h-4 shrink-0 transition-transform duration-200 {{ $isSholatDhuhurGroup ? 'text-teal-600' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div x-show="activePresensiGroup === 'sholat_dhuhur' && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                                    <a href="{{ route('portal-presensi.sholat-dhuhur.dashboard') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isDhuhurDashboard ? 'bg-teal-600 text-white shadow-md shadow-teal-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isDhuhurDashboard ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Dashboard</span>
                                    </a>

                                    <a href="{{ route('portal-presensi.sholat-dhuhur.input-manual') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isDhuhurInput ? 'bg-teal-600 text-white shadow-md shadow-teal-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isDhuhurInput ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Input Manual</span>
                                    </a>

                                    <a href="{{ route('portal-presensi.sholat-dhuhur.laporan') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isDhuhurLaporan ? 'bg-teal-600 text-white shadow-md shadow-teal-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isDhuhurLaporan ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Rekap dan Cetak Laporan</span>
                                    </a>
                                </div>
                            </div>
                        @endif

                        @if($enableSholatDhuhaMenu)
                            <!-- Grup Accordion: Presensi Sholat Dhuha -->
                            <div class="space-y-1">
                                <button type="button"
                                        @click="if (isCollapsed) { sidebarCollapsed = false; activePresensiGroup = 'sholat_dhuha'; } else { activePresensiGroup = (activePresensiGroup === 'sholat_dhuha' ? '' : 'sholat_dhuha'); }"
                                        :title="isCollapsed ? 'Presensi Dhuha' : ''"
                                        class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group relative cursor-pointer {{ $isSholatDhuhaGroup ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                        :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="p-1.5 rounded-lg {{ $isSholatDhuhaGroup ? 'bg-amber-500 text-white shadow-sm' : 'bg-slate-100 text-slate-500 group-hover:bg-amber-50 group-hover:text-amber-600' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                        </div>
                                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Presensi Dhuha</span>
                                    </div>
                                    <svg x-show="!isCollapsed" x-transition.opacity :class="{ 'rotate-180': activePresensiGroup === 'sholat_dhuha' }" class="w-4 h-4 shrink-0 transition-transform duration-200 {{ $isSholatDhuhaGroup ? 'text-amber-600' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div x-show="activePresensiGroup === 'sholat_dhuha' && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                                    <a href="{{ route('portal-presensi.sholat-dhuha.dashboard') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isDhuhaDashboard ? 'bg-amber-600 text-white shadow-md shadow-amber-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isDhuhaDashboard ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Dashboard</span>
                                    </a>

                                    <a href="{{ route('portal-presensi.sholat-dhuha.input-manual') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isDhuhaInput ? 'bg-amber-600 text-white shadow-md shadow-amber-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isDhuhaInput ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Input Manual</span>
                                    </a>

                                    <a href="{{ route('portal-presensi.sholat-dhuha.laporan') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isDhuhaLaporan ? 'bg-amber-600 text-white shadow-md shadow-amber-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isDhuhaLaporan ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Rekap dan Cetak Laporan</span>
                                    </a>
                                </div>
                            </div>
                        @endif

                        @if($enableEkskulMenu)
                            <!-- Grup Accordion: Presensi Ekstrakurikuler (mengikuti tema Portal Sistem) -->
                            <div class="space-y-1">
                                <button type="button"
                                        @click="if (isCollapsed) { sidebarCollapsed = false; activePresensiGroup = 'ekstrakurikuler'; } else { activePresensiGroup = (activePresensiGroup === 'ekstrakurikuler' ? '' : 'ekstrakurikuler'); }"
                                        :title="isCollapsed ? 'Presensi Ekskul' : ''"
                                        class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group relative cursor-pointer {{ $isEkskulGroup ? 'bg-brand-primary/10 text-brand-primary font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                        :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="p-1.5 rounded-lg {{ $isEkskulGroup ? 'bg-brand-primary text-white shadow-sm' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                                        </div>
                                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Presensi Ekskul</span>
                                    </div>
                                    <svg x-show="!isCollapsed" x-transition.opacity :class="{ 'rotate-180': activePresensiGroup === 'ekstrakurikuler' }" class="w-4 h-4 shrink-0 transition-transform duration-200 {{ $isEkskulGroup ? 'text-brand-primary' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div x-show="activePresensiGroup === 'ekstrakurikuler' && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                                    <a href="{{ route('portal-presensi.ekstrakurikuler.dashboard') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isEkskulDashboard ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isEkskulDashboard ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Dashboard &amp; Kiosk</span>
                                    </a>

                                    <a href="{{ route('portal-presensi.ekstrakurikuler.input-manual') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isEkskulInput ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isEkskulInput ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Input Manual</span>
                                    </a>

                                    <a href="{{ route('portal-presensi.ekstrakurikuler.laporan') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isEkskulLaporan ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isEkskulLaporan ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Rekap dan Cetak Laporan</span>
                                    </a>
                                </div>
                            </div>
                        @endif

                        {{-- Menu Rekap Kelas & Rekap Sekolah sementara disembunyikan (digabung ke menu Rekap & Laporan)
                        <a href="{{ route('portal-presensi.rekap-kelas') }}" ...>Rekap Kelas</a>
                        <a href="{{ route('portal-presensi.rekap-sekolah') }}" ...>Rekap Sekolah</a>
                        --}}

                        <!-- Menu Cetak Kartu -->
                        <a href="{{ route('portal-presensi.cetak-kartu') }}"
                           :title="isCollapsed ? 'Cetak Kartu Siswa' : ''"
                           class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isCetakKartu ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                           :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isCetakKartu ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Cetak Kartu</span>
                        </a>

                        <!-- Menu Pengaturan Presensi & Hari Libur -->
                        <a href="{{ route('portal-presensi.pengaturan') }}"
                           :title="isCollapsed ? 'Pengaturan Presensi' : ''"
                           class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isPengaturanPresensi ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group"
                           :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isPengaturanPresensi ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Pengaturan</span>
                        </a>

                        {{-- Menu Setting Notifikasi WA sementara disembunyikan (sudah dipusatkan di Portal Sistem)
                        <a href="{{ route('portal-presensi.setting-notifikasi') }}" ...>Setting Notifikasi WA</a>
                        --}}
                    </div>

                    @include('components.portal-sidebar-shortcuts')

                @elseif($user && $user->hasRole('siswa'))
                    @php
                        $student = $user->student;
                        $isDashboardActive = request()->routeIs('portal-siswa.dashboard');
                        $isAkademikActive = request()->routeIs('portal-siswa.akademik');
                        $isNilaiActive = request()->routeIs('portal-siswa.nilai');
                        $isNilaiRaporSiswaActive = request()->routeIs('portal-siswa.nilai-rapor');
                        $isSholatDhuhurActive = request()->routeIs('portal-siswa.sholat-dhuhur');
                        $isSholatDhuhaActive = request()->routeIs('portal-siswa.sholat-dhuha');
                        $isJurnalKbmActive = request()->routeIs('portal-siswa.jurnal-kbm');
                        $isEkstrakurikulerSiswaActive = request()->routeIs('portal-siswa.ekstrakurikuler');
                        $activeSiswaEkskulSlug = request()->route('slug');
                        $siswaEkskulMenuItems = collect();
                        if ($student) {
                            $activeYearSidebarSiswaId = \App\Models\PengaturanSekolah::current()?->academic_year_id_active
                                ?? \App\Models\TahunAjaran::where('status', 'aktif')->value('id');
                            if ($activeYearSidebarSiswaId) {
                                $siswaEkskulMenuItems = \App\Models\Ekstrakurikuler::where('academic_year_id', $activeYearSidebarSiswaId)
                                    ->where('status_aktif', true)
                                    ->whereHas('anggotaAktif', fn ($q) => $q->where('student_id', $student->id))
                                    ->orderBy('nama_ekskul')
                                    ->get(['id', 'nama_ekskul', 'slug']);
                            }
                        }
                        $isIjinKehadiranActive = request()->routeIs('portal-siswa.ijin') || request()->routeIs('portal-siswa.ijin.form');
                        $isGuruWaliActive = request()->routeIs('portal-siswa.guru-wali*');
                        $isPerpustakaanActive = request()->routeIs('portal-siswa.perpustakaan');
                        $isCetakKartuActive = request()->routeIs('portal-siswa.cetak-kartu');
                        $isProfilActive = request()->routeIs('portal-siswa.profil');
                        $isSpikapActive = request()->routeIs('portal-siswa.spikap') || request()->routeIs('portal-siswa.spikap.form');

                        $guruWaliNotifCount = 0;
                        if ($student) {
                            $guruWaliNotifCount = \App\Models\KonsultasiGuruWali::where('student_id', $student->id)
                                ->where('status_pengajuan', 'Dijadwalkan')
                                ->count();
                        }
                    @endphp

                    @if($student && $student->isLulus())
                        {{-- ── Menu Khusus Siswa Lulus (Alumni) ── --}}
                        <p class="px-3 text-[11px] font-bold text-emerald-500 uppercase tracking-widest mb-3 truncate" x-show="!isCollapsed" x-transition.opacity>Portal Alumni</p>

                        <!-- Menu Tracer Study -->
                        <a href="{{ route('portal-siswa.dashboard') }}" :title="isCollapsed ? 'Tracer Study Alumni' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isDashboardActive ? 'bg-emerald-600 text-white font-bold shadow-lg shadow-emerald-600/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isDashboardActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-emerald-100 group-hover:text-emerald-600' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <i class="fas fa-graduation-cap text-base"></i>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Tracer Study Alumni</span>
                        </a>

                        <!-- Menu Profil Saya -->
                        <a href="{{ route('portal-siswa.profil') }}" :title="isCollapsed ? 'Profil Saya' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isProfilActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isProfilActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <i class="fas fa-user-circle text-base"></i>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Profil Saya</span>
                        </a>

                    @elseif($student && $student->isMutasi())
                        {{-- ── Menu Khusus Siswa Mutasi ── --}}
                        <p class="px-3 text-[11px] font-bold text-amber-500 uppercase tracking-widest mb-3 truncate" x-show="!isCollapsed" x-transition.opacity>Portal Siswa Mutasi</p>

                        <!-- Menu Data Mutasi -->
                        <a href="{{ route('portal-siswa.dashboard') }}" :title="isCollapsed ? 'Data Mutasi Siswa' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isDashboardActive ? 'bg-amber-600 text-white font-bold shadow-lg shadow-amber-600/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isDashboardActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-amber-100 group-hover:text-amber-600' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <i class="fas fa-school text-base"></i>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Data Mutasi Siswa</span>
                        </a>

                        <!-- Menu Profil Saya -->
                        <a href="{{ route('portal-siswa.profil') }}" :title="isCollapsed ? 'Profil Saya' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isProfilActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isProfilActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <i class="fas fa-user-circle text-base"></i>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Profil Saya</span>
                        </a>

                    @else
                        {{-- ── Menu Lengkap Siswa Aktif Reguler ── --}}
                        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-3 truncate" x-show="!isCollapsed" x-transition.opacity>Modul Siswa</p>

                        <!-- Menu Dashboard Utama -->
                        <a href="{{ route('portal-siswa.dashboard') }}" :title="isCollapsed ? 'Dashboard Utama' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isDashboardActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isDashboardActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Dashboard Utama</span>
                        </a>

                        <!-- Menu Presensi Sekolah -->
                        <a href="{{ route('portal-siswa.akademik') }}" :title="isCollapsed ? 'Presensi Sekolah' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isAkademikActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isAkademikActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Presensi Sekolah</span>
                        </a>

                        <!-- Menu Pengajuan Ijin -->
                        <a href="{{ route('portal-siswa.ijin') }}" :title="isCollapsed ? 'Pengajuan Ijin' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isIjinKehadiranActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isIjinKehadiranActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Pengajuan Ijin</span>
                        </a>

                        {{-- [HIDDEN SEMENTARA] Menu Nilai Akademik disembunyikan sementara dari sidebar Portal Siswa.
                             Untuk mengaktifkan kembali: hapus pembungkus komentar Blade di awal dan akhir blok ini.
                        <!-- Menu Nilai Ujian -->
                        <a href="{{ route('portal-siswa.nilai') }}" :title="isCollapsed ? 'Nilai Akademik' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isNilaiActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isNilaiActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Nilai Akademik</span>
                        </a>
                        --}}

                        <!-- Menu Nilai Rapor (e-Rapor) -->
                        <a href="{{ route('portal-siswa.nilai-rapor') }}" :title="isCollapsed ? 'Nilai Rapor' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isNilaiRaporSiswaActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isNilaiRaporSiswaActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Nilai Rapor</span>
                        </a>

                        <!-- Menu Presensi Sholat Dhuhur -->
                        @if(\App\Models\PengaturanSekolah::current()->enable_sholat_dhuhur ?? true)
                            <a href="{{ route('portal-siswa.sholat-dhuhur') }}" :title="isCollapsed ? 'Presensi Dhuhur' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isSholatDhuhurActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                <div class="p-1.5 rounded-lg {{ $isSholatDhuhurActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                </div>
                                <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Presensi Dhuhur</span>
                            </a>
                        @endif

                        @if(\App\Models\PengaturanSekolah::current()?->enable_sholat_dhuha ?? false)
                            <!-- Menu Presensi Sholat Dhuha -->
                            <a href="{{ route('portal-siswa.sholat-dhuha') }}" :title="isCollapsed ? 'Presensi Dhuha' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isSholatDhuhaActive ? 'bg-amber-600 text-white font-bold shadow-lg shadow-amber-600/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                <div class="p-1.5 rounded-lg {{ $isSholatDhuhaActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-amber-50 group-hover:text-amber-600' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                </div>
                                <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Presensi Dhuha</span>
                            </a>
                        @endif

                        <!-- Menu Jurnal KBM -->
                        @if(\App\Models\PengaturanSekolah::current()->enable_presensi_kbm ?? true)
                            <a href="{{ route('portal-siswa.jurnal-kbm') }}" :title="isCollapsed ? 'Jurnal KBM' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isJurnalKbmActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                <div class="p-1.5 rounded-lg {{ $isJurnalKbmActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                                </div>
                                <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Jurnal KBM</span>
                            </a>
                        @endif

                        <!-- Menu Ekstrakurikuler Siswa (Accordion Submenu per Ekskul Diikuti) -->
                        @if(\App\Models\PengaturanSekolah::current()?->enable_ekstrakurikuler ?? true)
                        @if($siswaEkskulMenuItems->isNotEmpty())
                            <div x-data="{ open: {{ $isEkstrakurikulerSiswaActive ? 'true' : 'false' }} }" class="space-y-1">
                                <button @click="if(isCollapsed) { sidebarCollapsed = false; } open = !open"
                                        :title="isCollapsed ? 'Ekskul' : ''"
                                        type="button"
                                        class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group {{ $isEkstrakurikulerSiswaActive ? 'bg-brand-primary/10 text-brand-primary font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                        :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="p-1.5 rounded-lg {{ $isEkstrakurikulerSiswaActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                                        </div>
                                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Ekskul</span>
                                    </div>
                                    <div class="flex items-center gap-1.5" x-show="!isCollapsed" x-transition.opacity>
                                        <svg :class="{'rotate-180': open}" class="w-4 h-4 transition-transform duration-200 {{ $isEkstrakurikulerSiswaActive ? 'text-brand-primary' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </button>

                                <div x-show="open && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                                    @foreach($siswaEkskulMenuItems as $eksSiswaMenu)
                                        @php
                                            $isThisSiswaEkskulActive = $isEkstrakurikulerSiswaActive && ($activeSiswaEkskulSlug === $eksSiswaMenu->slug || (empty($activeSiswaEkskulSlug) && $loop->first));
                                        @endphp
                                        <a href="{{ route('portal-siswa.ekstrakurikuler', ['slug' => $eksSiswaMenu->slug]) }}"
                                           class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isThisSiswaEkskulActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $isThisSiswaEkskulActive ? 'bg-white' : 'bg-slate-400' }}"></span>
                                            <span class="truncate">{{ $eksSiswaMenu->nama_ekskul }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a href="{{ route('portal-siswa.ekstrakurikuler') }}" :title="isCollapsed ? 'Ekskul' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isEkstrakurikulerSiswaActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                <div class="p-1.5 rounded-lg {{ $isEkstrakurikulerSiswaActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                                </div>
                                <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Ekskul</span>
                            </a>
                        @endif
                        @endif

                        <!-- Menu Konsultasi Guru Wali (Permen 11/2025) -->
                        <a href="{{ route('portal-siswa.guru-wali') }}" :title="isCollapsed ? 'SI-WALI' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isGuruWaliActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1 rounded-lg {{ $isGuruWaliActive ? 'bg-white shadow-md' : 'bg-slate-100 group-hover:bg-brand-primary/10' }} group-hover:scale-105 transition-transform backdrop-blur-sm relative flex items-center justify-center">
                                <img src="{{ asset('images/logo-si-wali.png') }}" alt="SI-WALI" class="w-5 h-5 object-contain">
                                @if($guruWaliNotifCount > 0)
                                    <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-blue-500 rounded-full ring-2 ring-white"></span>
                                @endif
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>SI-WALI</span>
                            @if($guruWaliNotifCount > 0)
                                <span class="ml-auto px-2 py-0.5 text-[10px] font-bold bg-blue-100 text-blue-800 rounded-full" x-show="!isCollapsed">{{ $guruWaliNotifCount }}</span>
                            @endif
                        </a>

                        @php $spikapAppSetting = \App\Models\SpikapNotifSetting::instance(); @endphp
                        <!-- Menu SPIKAP — Anti-Perundungan -->
                        <a href="{{ route('portal-siswa.spikap') }}" :title="isCollapsed ? '{{ $spikapAppSetting->getNamaAplikasi() }} ({{ $spikapAppSetting->getSubJudul() }})' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isSpikapActive ? 'bg-rose-600 text-white font-bold shadow-lg shadow-rose-500/30' : 'text-slate-600 hover:bg-rose-50 hover:text-rose-700 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isSpikapActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-rose-100 group-hover:text-rose-600' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l1.664 1.664M21 21l-1.5-1.5m-5.485-1.242L12 17.25 4.5 21V8.742m.164-4.078a2.15 2.15 0 011.743-1.342 48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185V19.5M4.664 4.664L19.5 19.5" />
                                </svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>{{ $spikapAppSetting->getNamaAplikasi() }}</span>
                        </a>

                        <!-- Menu Perpustakaan -->
                        <a href="{{ route('portal-siswa.perpustakaan') }}" :title="isCollapsed ? 'Perpustakaan' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isPerpustakaanActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isPerpustakaanActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Perpustakaan</span>
                        </a>

                        <!-- Menu Cetak Kartu Siswa Mandiri -->
                        <a href="{{ route('portal-siswa.cetak-kartu') }}" target="_blank" :title="isCollapsed ? 'Cetak Kartu Siswa' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isCetakKartuActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isCetakKartuActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Cetak Kartu Saya</span>
                        </a>

                        <!-- Menu Profil Saya -->
                        <a href="{{ route('portal-siswa.profil') }}" :title="isCollapsed ? 'Profil Saya' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isProfilActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isProfilActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Profil Saya</span>
                        </a>
                    @endif
                @else
                    @php
                        $isDashboardActive = request()->routeIs('portal-guru.dashboard');

                        // Akademik & Siswa group
                        $isAkademikActive = request()->routeIs('portal-guru.akademik') || request()->routeIs('portal-guru.student-detail');
                        $isSholatDhuhurActive = request()->routeIs('portal-guru.sholat-dhuhur');
                        $isSholatDhuhaActive = request()->routeIs('portal-guru.sholat-dhuha');
                        $isDataSiswaActive = request()->routeIs('portal-guru.data-siswa');
                        $isIjinKehadiranActive = request()->routeIs('portal-guru.ijin') || request()->routeIs('portal-guru.ijin.detail');
                        $isAkademikGroupActive = $isAkademikActive || $isSholatDhuhurActive || $isSholatDhuhaActive || $isDataSiswaActive || $isIjinKehadiranActive;
                        $canAccessAkademikGroup = $user?->isWaliKelasAktif() || $user?->isWaliKelasMurni() || ($user?->isGuruBk() && $user->teacher?->kelasPantau()->exists());

                        // Guru Wali group
                        $guruWaliKelompok = $user?->teacher?->kelompokGuruWali;
                        $isGuruWaliAktif = $guruWaliKelompok && $guruWaliKelompok->status_aktif;
                        $isGwKelompok = request()->routeIs('portal-guru.guru-wali.kelompok*');
                        $isGwJurnal = request()->routeIs('portal-guru.guru-wali.jurnal*');
                        $isGwKonsultasi = request()->routeIs('portal-guru.guru-wali.konsultasi*');
                        $isGwPemantauan = request()->routeIs('portal-guru.guru-wali.pemantauan*');
                        $isGwCetak = request()->routeIs('portal-guru.guru-wali.cetak*');
                        $isGwAnalitik = request()->routeIs('portal-guru.guru-wali.analitik*');
                        $isGuruWaliGroupActive = $isGwKelompok || $isGwJurnal || $isGwKonsultasi || $isGwPemantauan || $isGwCetak || $isGwAnalitik;

                        $canAccessAnalitik = $user?->hasRole(['guru_bk', 'Guru BK']) || ($user?->teacher && $user->teacher->hasJabatan(['Kepala Sekolah', 'Waka Kesiswaan', 'Wakil Kepala Sekolah Bidang Kesiswaan']));

                        $pendingKonsultasiCount = 0;
                        if ($isGuruWaliAktif && $user?->teacher) {
                            $pendingKonsultasiCount = \App\Models\KonsultasiGuruWali::where('teacher_id', $user->teacher->id)
                                ->where('status_pengajuan', 'Menunggu Konfirmasi')
                                ->count();
                        }

                        // Guru BK group
                        $canAccessBk = $user?->canAccessPortalBk();
                        $isBkRujukan = request()->routeIs('portal-guru.bk.rujukan*');
                        $isBkKonseling = request()->routeIs('portal-guru.bk.konseling*');
                        $isBkSiswaBinaan = request()->routeIs('portal-guru.bk.siswa-binaan*');
                        $isBkGroupActive = $isBkRujukan || $isBkKonseling || $isBkSiswaBinaan;

                        $pendingBkRujukanCount = 0;
                        if ($canAccessBk && $user?->teacher) {
                            $bkClasses = $user->teacher->getKelasBinaanBkIds();
                            $activeYr = \App\Models\TahunAjaran::where('status', 'aktif')->value('id');
                            $bkQuery = \App\Models\JurnalGuruWali::where('rujukan_kolaborasi', 'like', '%Guru BK%')
                                ->whereDoesntHave('konselingBk');
                            if (!$user->teacher->canAccessAllClasses() && !empty($bkClasses)) {
                                $bkStudentIds = \App\Models\EnrollmentSiswa::whereIn('class_id', $bkClasses)
                                    ->where('academic_year_id', $activeYr)
                                    ->where('status', 'aktif')
                                    ->pluck('student_id');
                                $bkQuery->whereIn('student_id', $bkStudentIds);
                            }
                            $pendingBkRujukanCount = $bkQuery->count();
                        }

                        // SPIKAP group
                        $isSpikapGuruActive = request()->routeIs('portal-guru.spikap*');
                        $spikapAppSetting = \App\Models\SpikapNotifSetting::instance();
                        $canAccessSpikap = $user?->canAccessSpikapGuru();
                        $canViewSpikapAnalytics = $user?->canViewSpikapAnalytics() ?? false;

                        // Perpustakaan & Profil
                        $isPerpustakaanActive = request()->routeIs('portal-guru.perpustakaan');
                        $isProfilGuruActive = request()->routeIs('portal-guru.profil');
                        $activeYearSidebarId = \App\Models\PengaturanSekolah::current()?->academic_year_id_active
                            ?? \App\Models\TahunAjaran::where('status', 'aktif')->value('id');
                        $isDaftarNilaiActive = request()->routeIs('portal-guru.nilai');
                        $isNilaiRaporWaliActive = request()->routeIs('portal-guru.nilai-rapor');
                        $isWaliKelasSidebar = $user && (
                            $user->isSuperAdmin()
                            || $user->hasRole('super_admin')
                            || ($user->teacher && $activeYearSidebarId && \App\Models\KelasAjaran::where('teacher_id', $user->teacher->id)->where('academic_year_id', $activeYearSidebarId)->exists())
                        );
                        $isJurnalMengajarActive = request()->routeIs('portal-guru.jurnal-mengajar*');
                        $isEkstrakurikulerGuruActive = request()->routeIs('portal-guru.ekstrakurikuler');
                        $activeEkskulSlug = request()->route('slug');
                        $guruEkskulMenuItems = collect();
                        if ($activeYearSidebarId && $user) {
                            $isAllEkskul = ($user->isSuperAdmin() || $user->hasRole('super_admin'))
                                || ($user->teacher && $user->teacher->canAccessAllClasses());
                            if ($isAllEkskul || $user->teacher) {
                                $qEkskul = \App\Models\Ekstrakurikuler::where('academic_year_id', $activeYearSidebarId)
                                    ->where('status_aktif', true)
                                    ->orderBy('nama_ekskul');
                                if (!$isAllEkskul && $user->teacher) {
                                    $qEkskul->whereHas('pembinas', fn ($q) => $q->where('teachers.id', $user->teacher->id));
                                }
                                $guruEkskulMenuItems = $qEkskul->get(['id', 'nama_ekskul', 'slug']);
                            }
                        }
                        $canAccessEkskulGuru = (\App\Models\PengaturanSekolah::current()?->enable_ekstrakurikuler ?? true)
                            && ($guruEkskulMenuItems->isNotEmpty() || ($user?->isSuperAdmin() || $user?->hasRole('super_admin')));
                    @endphp

                    <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-3 truncate" x-show="!isCollapsed" x-transition.opacity>Modul Guru</p>

                    <!-- Menu Dashboard Utama -->
                    <a href="{{ route('portal-guru.dashboard') }}" :title="isCollapsed ? 'Dashboard Utama' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isDashboardActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isDashboardActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Dashboard Utama</span>
                    </a>

                    <!-- Menu Jurnal Mengajar -->
                    <a href="{{ route('portal-guru.jurnal-mengajar') }}" :title="isCollapsed ? 'Jurnal Mengajar' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isJurnalMengajarActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isJurnalMengajarActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Jurnal Mengajar</span>
                    </a>

                    {{-- [HIDDEN SEMENTARA] Menu Daftar Nilai disembunyikan sementara dari sidebar Portal Guru.
                         Untuk mengaktifkan kembali: hapus pembungkus komentar Blade di awal dan akhir blok ini.
                    <!-- Menu Daftar Nilai -->
                    <a href="{{ route('portal-guru.nilai') }}" :title="isCollapsed ? 'Daftar Nilai' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isDaftarNilaiActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isDaftarNilaiActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Daftar Nilai</span>
                    </a>
                    --}}

                    @if($isWaliKelasSidebar)
                        <!-- Menu Nilai Rapor Kelas (Khusus Wali Kelas) -->
                        <a href="{{ route('portal-guru.nilai-rapor') }}" :title="isCollapsed ? 'Nilai Rapor Kelas' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isNilaiRaporWaliActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="p-1.5 rounded-lg {{ $isNilaiRaporWaliActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            </div>
                            <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Nilai Rapor Kelas</span>
                        </a>
                    @endif

                    @if($canAccessEkskulGuru)
                        <!-- Submenu: Ekstrakurikuler per Ekstra Binaan -->
                        <div x-data="{ open: {{ $isEkstrakurikulerGuruActive ? 'true' : 'false' }} }" class="space-y-1">
                            <button @click="if(isCollapsed) { sidebarCollapsed = false; } open = !open"
                                    :title="isCollapsed ? 'Ekskul' : ''"
                                    type="button"
                                    class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group {{ $isEkstrakurikulerGuruActive ? 'bg-brand-primary/10 text-brand-primary font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                    :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="p-1.5 rounded-lg {{ $isEkstrakurikulerGuruActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                                    </div>
                                    <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Ekskul</span>
                                </div>
                                <div class="flex items-center gap-1.5" x-show="!isCollapsed" x-transition.opacity>
                                    <svg :class="{'rotate-180': open}" class="w-4 h-4 transition-transform duration-200 {{ $isEkstrakurikulerGuruActive ? 'text-brand-primary' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </button>

                            <div x-show="open && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                                @forelse($guruEkskulMenuItems as $eksMenu)
                                    @php
                                        $isThisEkskulActive = $isEkstrakurikulerGuruActive && ($activeEkskulSlug === $eksMenu->slug || (empty($activeEkskulSlug) && $loop->first));
                                    @endphp
                                    <a href="{{ route('portal-guru.ekstrakurikuler', ['slug' => $eksMenu->slug]) }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isThisEkskulActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isThisEkskulActive ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">{{ $eksMenu->nama_ekskul }}</span>
                                    </a>
                                @empty
                                    <a href="{{ route('portal-guru.ekstrakurikuler') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isEkstrakurikulerGuruActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isEkstrakurikulerGuruActive ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Daftar Ekskul</span>
                                    </a>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    <!-- Submenu: Akademik & Wali Kelas -->
                    @if($canAccessAkademikGroup)
                    <div x-data="{ open: {{ $isAkademikGroupActive ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="if(isCollapsed) { sidebarCollapsed = false; } open = !open"
                                :title="isCollapsed ? 'Akademik & Kelas' : ''"
                                type="button"
                                class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group {{ $isAkademikGroupActive ? 'bg-brand-primary/10 text-brand-primary font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="p-1.5 rounded-lg {{ $isAkademikGroupActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                                </div>
                                <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Akademik & Kelas</span>
                            </div>
                            <div class="flex items-center gap-1.5" x-show="!isCollapsed" x-transition.opacity>
                                <svg :class="{'rotate-180': open}" class="w-4 h-4 transition-transform duration-200 {{ $isAkademikGroupActive ? 'text-brand-primary' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        <!-- Submenu Dropdown Container -->
                        <div x-show="open && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                            @if($user?->isWaliKelasAktif())
                                <!-- Presensi & Akademik -->
                                <a href="{{ route('portal-guru.akademik') }}"
                                   class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isAkademikActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isAkademikActive ? 'bg-white' : 'bg-slate-400' }}"></span>
                                    <span class="truncate">Presensi & Jurnal</span>
                                </a>

                                <!-- Presensi Kehadiran Sholat Dhuhur -->
                                @if(\App\Models\PengaturanSekolah::current()->enable_sholat_dhuhur ?? true)
                                    <a href="{{ route('portal-guru.sholat-dhuhur') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isSholatDhuhurActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isSholatDhuhurActive ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Presensi Dhuhur</span>
                                    </a>
                                @endif

                                @if(\App\Models\PengaturanSekolah::current()?->enable_sholat_dhuha ?? false)
                                    <!-- Presensi Kehadiran Sholat Dhuha -->
                                    <a href="{{ route('portal-guru.sholat-dhuha') }}"
                                       class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isSholatDhuhaActive ? 'bg-amber-600 text-white shadow-md shadow-amber-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isSholatDhuhaActive ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Presensi Dhuha</span>
                                    </a>
                                @endif

                                <!-- Data Siswa -->
                                <a href="{{ route('portal-guru.data-siswa') }}"
                                   class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isDataSiswaActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isDataSiswaActive ? 'bg-white' : 'bg-slate-400' }}"></span>
                                    <span class="truncate">Data Siswa</span>
                                </a>
                            @endif

                            @if($user?->isWaliKelasMurni() || ($user?->isGuruBk() && $user->teacher?->kelasPantau()->exists()))
                                <!-- Persetujuan Izin -->
                                <a href="{{ route('portal-guru.ijin') }}"
                                   class="flex items-center justify-between gap-2 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isIjinKehadiranActive ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isIjinKehadiranActive ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        <span class="truncate">Persetujuan Izin</span>
                                    </div>
                                </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Submenu: Guru Wali (Permen 11/2025) -->
                    @if($isGuruWaliAktif)
                    <div x-data="{ open: {{ $isGuruWaliGroupActive ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="if(isCollapsed) { sidebarCollapsed = false; } open = !open"
                                :title="isCollapsed ? 'SI-WALI' : ''"
                                type="button"
                                class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group relative {{ $isGuruWaliGroupActive ? 'bg-brand-primary/10 text-brand-primary font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="p-1 rounded-lg {{ $isGuruWaliGroupActive ? 'bg-white shadow-md' : 'bg-slate-100 group-hover:bg-brand-primary/10' }} group-hover:scale-105 transition-transform backdrop-blur-sm relative flex items-center justify-center">
                                    <img src="{{ asset('images/logo-si-wali.png') }}" alt="SI-WALI" class="w-5 h-5 object-contain">
                                    @if($pendingKonsultasiCount > 0)
                                        <span x-show="isCollapsed" class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-white"></span>
                                    @endif
                                </div>
                                <div class="flex flex-col text-left min-w-0" x-show="!isCollapsed" x-transition.opacity>
                                    <span class="text-sm truncate leading-tight font-extrabold text-brand-primary">SI-WALI</span>
                                    <span class="text-[10px] text-slate-400 font-medium leading-tight">Pendampingan Guru Wali</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5" x-show="!isCollapsed" x-transition.opacity>
                                @if($pendingKonsultasiCount > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white shadow-xs">
                                        {{ $pendingKonsultasiCount }}
                                    </span>
                                @endif
                                <svg :class="{'rotate-180': open}" class="w-4 h-4 transition-transform duration-200 {{ $isGuruWaliGroupActive ? 'text-brand-primary' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        <!-- Submenu Dropdown Container -->
                        <div x-show="open && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                            <!-- Kelompok Binaan -->
                            <a href="{{ route('portal-guru.guru-wali.kelompok') }}"
                               class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isGwKelompok ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isGwKelompok ? 'bg-white' : 'bg-slate-400' }}"></span>
                                <span class="truncate">Kelompok Binaan</span>
                            </a>

                            <!-- Jurnal Pendampingan -->
                            <a href="{{ route('portal-guru.guru-wali.jurnal') }}"
                               class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isGwJurnal ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isGwJurnal ? 'bg-white' : 'bg-slate-400' }}"></span>
                                <span class="truncate">Jurnal Pendampingan</span>
                            </a>

                            <!-- Permintaan Konsultasi / Ruang Aman -->
                            <a href="{{ route('portal-guru.guru-wali.konsultasi') }}"
                               class="flex items-center justify-between gap-2 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isGwKonsultasi ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isGwKonsultasi ? 'bg-white' : 'bg-slate-400' }}"></span>
                                    <span class="truncate">Ruang Aman Cerita</span>
                                </div>
                                @if($pendingKonsultasiCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $isGwKonsultasi ? 'bg-white text-brand-primary' : 'bg-rose-500 text-white' }}">
                                        {{ $pendingKonsultasiCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Pemantauan Bulanan -->
                            <a href="{{ route('portal-guru.guru-wali.pemantauan') }}"
                               class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isGwPemantauan ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isGwPemantauan ? 'bg-white' : 'bg-slate-400' }}"></span>
                                <span class="truncate">Pemantauan Bulanan</span>
                            </a>

                            <!-- Cetak Laporan -->
                            <a href="{{ route('portal-guru.guru-wali.cetak') }}"
                               class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isGwCetak ? 'bg-brand-primary text-white shadow-md shadow-brand-primary/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isGwCetak ? 'bg-white' : 'bg-slate-400' }}"></span>
                                <span class="truncate">Cetak Laporan</span>
                            </a>

                            <!-- Command Center (Analitik) -->
                            @if($canAccessAnalitik)
                                <a href="{{ route('portal-guru.guru-wali.analitik') }}"
                                   class="flex items-center gap-2.5 py-2.5 px-3 pl-6 mt-1 rounded-xl text-xs font-bold transition-all relative {{ $isGwAnalitik ? 'bg-purple-600 text-white shadow-md shadow-purple-600/25' : 'bg-purple-50 text-purple-700 hover:bg-purple-100' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isGwAnalitik ? 'bg-white' : 'bg-purple-500 animate-pulse' }}"></span>
                                    <span class="truncate">Command Center</span>
                                </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Submenu: Bimbingan & Konseling (Guru BK) -->
                    @if($canAccessBk)
                    <div x-data="{ open: {{ $isBkGroupActive ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="if(isCollapsed) { sidebarCollapsed = false; } open = !open"
                                :title="isCollapsed ? 'Bimbingan & Konseling (BK)' : ''"
                                type="button"
                                class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group relative {{ $isBkGroupActive ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="p-1.5 rounded-lg {{ $isBkGroupActive ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }} group-hover:scale-105 transition-transform backdrop-blur-sm relative">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    @if($pendingBkRujukanCount > 0)
                                        <span x-show="isCollapsed" class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-white"></span>
                                    @endif
                                </div>
                                <div class="flex flex-col text-left min-w-0" x-show="!isCollapsed" x-transition.opacity>
                                    <span class="text-sm truncate leading-tight">Bimbingan Konseling</span>
                                    <span class="text-[10px] text-slate-400 font-normal leading-tight">Guru BK &bull; Pantau</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5" x-show="!isCollapsed" x-transition.opacity>
                                @if($pendingBkRujukanCount > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white shadow-xs">
                                        {{ $pendingBkRujukanCount }}
                                    </span>
                                @endif
                                <svg :class="{'rotate-180': open}" class="w-4 h-4 transition-transform duration-200 {{ $isBkGroupActive ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        <!-- Submenu Dropdown Container -->
                        <div x-show="open && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-indigo-200">
                            <!-- Rujukan Guru Wali -->
                            <a href="{{ route('portal-guru.bk.rujukan') }}"
                               class="flex items-center justify-between gap-2 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isBkRujukan ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isBkRujukan ? 'bg-white' : 'bg-slate-400' }}"></span>
                                    <span class="truncate">Rujukan Guru Wali</span>
                                </div>
                                @if($pendingBkRujukanCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $isBkRujukan ? 'bg-white text-indigo-600' : 'bg-rose-500 text-white' }}">
                                        {{ $pendingBkRujukanCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Catatan Konseling -->
                            <a href="{{ route('portal-guru.bk.konseling') }}"
                               class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isBkKonseling ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isBkKonseling ? 'bg-white' : 'bg-slate-400' }}"></span>
                                <span class="truncate">Catatan Konseling</span>
                            </a>

                            <!-- Siswa Binaan -->
                            <a href="{{ route('portal-guru.bk.siswa-binaan') }}"
                               class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ $isBkSiswaBinaan ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isBkSiswaBinaan ? 'bg-white' : 'bg-slate-400' }}"></span>
                                <span class="truncate">Siswa Binaan (Kelas)</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    <!-- Submenu: SPIKAP (Aduan Siswa) -->
                    @if($canAccessSpikap)
                    <div x-data="{ open: {{ $isSpikapGuruActive ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="if(isCollapsed) { sidebarCollapsed = false; } open = !open"
                                :title="isCollapsed ? '{{ $spikapAppSetting->getNamaAplikasi() }}' : ''"
                                type="button"
                                class="w-full flex items-center justify-between gap-3.5 py-3 rounded-2xl transition-all group {{ $isSpikapGuruActive ? 'bg-rose-50 text-rose-700 font-bold' : 'text-slate-600 hover:bg-rose-50/70 hover:text-rose-700 font-medium' }}"
                                :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="p-1.5 rounded-lg {{ $isSpikapGuruActive ? 'bg-rose-600 text-white shadow-md shadow-rose-600/25' : 'bg-rose-50 text-rose-600 group-hover:bg-rose-100 group-hover:text-rose-700' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                                </div>
                                <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>{{ $spikapAppSetting->getNamaAplikasi() }} (Aduan)</span>
                            </div>
                            <div class="flex items-center gap-1.5" x-show="!isCollapsed" x-transition.opacity>
                                <svg :class="{'rotate-180': open}" class="w-4 h-4 transition-transform duration-200 {{ $isSpikapGuruActive ? 'text-rose-600' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        <!-- Submenu Dropdown Container -->
                        <div x-show="open && !isCollapsed" x-collapse class="pl-4 pr-1 py-1 space-y-1 relative before:absolute before:left-6 before:top-2 before:bottom-2 before:w-0.5 before:bg-rose-200">
                            <!-- Kotak Masuk Aduan -->
                            <a href="{{ route('portal-guru.spikap') }}"
                               class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ request()->routeIs('portal-guru.spikap') || request()->routeIs('portal-guru.spikap.detail') ? 'bg-rose-600 text-white shadow-md shadow-rose-600/25' : 'text-slate-600 hover:bg-rose-50 hover:text-rose-700' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('portal-guru.spikap') || request()->routeIs('portal-guru.spikap.detail') ? 'bg-white' : 'bg-rose-400' }}"></span>
                                <span class="truncate">Kotak Masuk Aduan</span>
                            </a>

                            <!-- Analitik Aduan -->
                            @if($canViewSpikapAnalytics)
                            <a href="{{ route('portal-guru.spikap.analitik') }}"
                               class="flex items-center gap-2.5 py-2.5 px-3 pl-6 rounded-xl text-xs font-semibold transition-all relative {{ request()->routeIs('portal-guru.spikap.analitik') ? 'bg-rose-600 text-white shadow-md shadow-rose-600/25' : 'text-slate-600 hover:bg-rose-50 hover:text-rose-700' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('portal-guru.spikap.analitik') ? 'bg-white' : 'bg-rose-400' }}"></span>
                                <span class="truncate">Analitik & Statistik</span>
                            </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Menu Perpustakaan Guru -->
                    <a href="{{ route('portal-guru.perpustakaan') }}" :title="isCollapsed ? 'Perpustakaan' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isPerpustakaanActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isPerpustakaanActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Perpustakaan</span>
                    </a>

                    <!-- Menu Profil Saya (Guru) -->
                    <a href="{{ route('portal-guru.profil') }}" :title="isCollapsed ? 'Profil Saya' : ''" class="flex items-center gap-3.5 py-3 rounded-2xl {{ $isProfilGuruActive ? 'bg-brand-primary text-white font-bold shadow-lg shadow-brand-primary/30' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }} transition-all group" :class="isCollapsed ? 'justify-center px-0' : 'px-3.5'">
                        <div class="p-1.5 rounded-lg {{ $isProfilGuruActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-primary/10 group-hover:text-brand-primary' }} group-hover:scale-105 transition-transform backdrop-blur-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </div>
                        <span class="text-sm truncate" x-show="!isCollapsed" x-transition.opacity>Profil Saya</span>
                    </a>

                    @include('components.portal-sidebar-shortcuts')
                @endif
            </div>

            <!-- Sidebar Footer (User Info & Logout) -->
            <div class="p-4 border-t border-slate-200/80 bg-slate-50 transition-all duration-300 flex-shrink-0" style="padding-bottom: max(1rem, env(safe-area-inset-bottom, 1rem));">
                <div class="flex items-center gap-3 mb-3" :class="isCollapsed ? 'justify-center px-0' : 'px-1'">
                    @if($user && $user->hasRole('siswa') && $user->student?->photo_path)
                        <img src="{{ asset('storage/' . $user->student->photo_path) }}" alt="{{ $userName }}" class="w-9 h-9 rounded-xl object-cover shadow-md shadow-brand-primary/20 border border-slate-200 min-w-9 flex-shrink-0">
                    @elseif($user && $user->teacher?->photo_path)
                        <img src="{{ asset('storage/' . $user->teacher->photo_path) }}" alt="{{ $userName }}" class="w-9 h-9 rounded-xl object-cover shadow-md shadow-brand-primary/20 border border-slate-200 min-w-9 flex-shrink-0">
                    @else
                        <div class="w-9 h-9 min-w-9 flex-shrink-0 rounded-xl bg-gradient-to-br from-brand-primary to-brand-secondary flex items-center justify-center text-white font-bold shadow-md shadow-brand-primary/20 text-sm">
                            {{ strtoupper(substr($userName, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex flex-col overflow-hidden min-w-0" x-show="!isCollapsed" x-transition.opacity>
                        <span class="text-sm font-bold text-slate-900 truncate leading-tight">{{ $userName }}</span>
                        <span class="text-xs text-slate-500 truncate leading-tight">{{ $userRole }}</span>
                    </div>
                </div>
                <form action="{{ $logoutRoute }}" method="POST">
                    @csrf
                    <button type="submit" :title="isCollapsed ? 'Keluar Portal' : ''" class="w-full flex items-center justify-center gap-2 py-2 bg-white hover:bg-rose-50 hover:text-rose-600 border border-slate-200 hover:border-rose-200 rounded-xl text-xs font-bold text-slate-700 transition-all shadow-sm" :class="isCollapsed ? 'px-0' : 'px-3'">
                        <svg class="w-4 h-4 text-rose-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                        <span x-show="!isCollapsed" x-transition.opacity>Keluar Portal</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 bg-gray-50 overflow-y-auto" style="min-height: 0; overscroll-behavior-y: contain; -webkit-overflow-scrolling: touch;">

            <!-- Topbar Header with Single Garis Tiga Toggle Icon -->
            <div class="sticky top-0 z-30 flex items-center justify-between h-16 px-4 sm:px-6 bg-white border-b border-slate-200/80 shadow-xs">
                <div class="flex items-center gap-3">
                    <!-- Single Icon Garis Tiga Toggle Button -->
                    <button @click="if (window.innerWidth < 1024) { sidebarOpen = !sidebarOpen } else { sidebarCollapsed = !sidebarCollapsed }"
                            class="text-slate-600 hover:text-brand-primary focus:outline-none p-2 rounded-xl hover:bg-slate-100 transition-colors"
                            :title="isCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar'">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>

                    <div class="hidden sm:flex items-center gap-2">
                        <span class="text-sm font-extrabold text-slate-800 tracking-tight">{{ $currentPortalTitle }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Topbar Quick Action Pills (Desktop) -->
                    <div class="hidden md:flex items-center gap-1.5">
                        <a href="{{ url('/') }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all shadow-2xs">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            <span>Web Utama</span>
                        </a>

                        @if($hasMultiplePortals)
                            <a href="{{ url('/pilih-portal') }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all shadow-2xs">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                <span>Pilih Portal</span>
                            </a>
                        @endif

                        {{-- Panel Admin (/admin) disembunyikan karena fitur telah dipisah ke portal masing-masing. --}}
                    </div>

                    <!-- User Profile & Logout Dropdown -->
                    <div class="relative" x-data="{ userMenuOpen: false }" @click.away="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen"
                                class="flex items-center gap-3 py-1.5 px-3 rounded-2xl border border-slate-200/80 hover:border-brand-primary/40 hover:bg-slate-50 transition-all focus:outline-none shadow-xs group">
                            @if($user && $user->hasRole('siswa') && $user->student?->photo_path)
                                <img src="{{ asset('storage/' . $user->student->photo_path) }}" alt="{{ $userName }}" class="w-8 h-8 rounded-xl object-cover border border-slate-200 shadow-xs">
                            @elseif($user && $user->teacher?->photo_path)
                                <img src="{{ asset('storage/' . $user->teacher->photo_path) }}" alt="{{ $userName }}" class="w-8 h-8 rounded-xl object-cover border border-slate-200 shadow-xs">
                            @else
                                <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-brand-primary to-brand-secondary text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                    {{ strtoupper(substr($userName, 0, 1)) }}
                                </div>
                            @endif
                            <div class="hidden sm:flex flex-col text-left">
                                <span class="text-xs font-bold text-slate-800 leading-snug group-hover:text-brand-primary transition-colors">{{ $userName }}</span>
                                <span class="text-[10px] text-slate-500 font-medium leading-none">{{ $userRole }}</span>
                            </div>
                            <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 transition-transform duration-200" :class="{ 'rotate-180': userMenuOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div x-show="userMenuOpen"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                             class="absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-xl border border-slate-200/80 py-2 z-50 overflow-hidden"
                             style="display: none;">

                            <!-- User Info Header -->
                            <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-100 flex items-center gap-3">
                                @if($user && $user->hasRole('siswa') && $user->student?->photo_path)
                                    <img src="{{ asset('storage/' . $user->student->photo_path) }}" alt="{{ $userName }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200 shadow-xs">
                                @elseif($user && $user->teacher?->photo_path)
                                    <img src="{{ asset('storage/' . $user->teacher->photo_path) }}" alt="{{ $userName }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200 shadow-xs">
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-primary to-brand-secondary text-white font-bold text-sm flex items-center justify-center shadow-xs">
                                        {{ strtoupper(substr($userName, 0, 1)) }}
                                    </div>
                                @endif
                                <div class="flex flex-col min-w-0">
                                    <span class="text-sm font-bold text-slate-900 truncate">{{ $userName }}</span>
                                    <span class="text-xs font-semibold text-brand-primary truncate">{{ $userRole }}</span>
                                </div>
                            </div>

                            <!-- Hub Akses Utama -->
                            <div class="px-3 pt-2 pb-1 space-y-1">
                                @if($hasMultiplePortals)
                                    <a href="{{ url('/pilih-portal') }}" class="flex items-center justify-between p-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-100 text-xs font-semibold text-slate-700 transition-colors group">
                                        <div class="flex items-center gap-2.5">
                                            <div class="p-1.5 bg-white rounded-lg shadow-xs text-brand-primary">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                            </div>
                                            <span class="group-hover:text-slate-900">Pilih Portal ERP</span>
                                        </div>
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                @endif

                                {{-- Panel Admin (/admin) disembunyikan karena fitur telah dipisah ke portal masing-masing. --}}

                                <a href="{{ url('/') }}" target="_blank" class="flex items-center justify-between p-2 rounded-xl hover:bg-slate-50 text-xs font-semibold text-slate-600 transition-colors group">
                                    <div class="flex items-center gap-2.5">
                                        <div class="p-1.5 bg-slate-100 rounded-lg text-slate-500 group-hover:text-slate-700">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </div>
                                        <span>Web Utama Sekolah</span>
                                    </div>
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>

                            <div class="border-t border-slate-100 mx-3 my-1"></div>

                            <!-- Pintasan Modul & Portal -->
                            <div class="px-3 py-1.5">
                                <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider mb-1.5 px-1">Pintasan Portal & Modul</p>
                                <div class="max-h-56 overflow-y-auto space-y-1 pr-0.5">
                                    @if($user && $user->hasRole('siswa'))
                                        <a href="{{ route('portal-siswa.dashboard') }}" @click="userMenuOpen = false" class="flex items-center gap-2 p-2 rounded-xl border border-transparent hover:border-blue-100 hover:bg-blue-50/50 text-xs font-semibold text-slate-700 hover:text-blue-700 transition-all">
                                            <div class="p-1.5 rounded-lg bg-blue-100 text-blue-600">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                                            </div>
                                            <span>Dashboard Siswa</span>
                                        </a>

                                        <a href="{{ route('portal-siswa.profil') }}" @click="userMenuOpen = false" class="flex items-center gap-2 p-2 rounded-xl border border-transparent hover:border-brand-primary/20 hover:bg-brand-primary/5 text-xs font-semibold text-slate-700 hover:text-brand-primary transition-all">
                                            <div class="p-1.5 rounded-lg bg-brand-primary/10 text-brand-primary">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                            </div>
                                            <span>Profil Saya</span>
                                        </a>

                                        <a href="{{ route('portal-siswa.cetak-kartu') }}" target="_blank" @click="userMenuOpen = false" class="flex items-center gap-2 p-2 rounded-xl border border-transparent hover:border-violet-100 hover:bg-violet-50/50 text-xs font-semibold text-slate-700 hover:text-violet-700 transition-all">
                                            <div class="p-1.5 rounded-lg bg-violet-100 text-violet-600">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                                            </div>
                                            <span>Cetak Kartu Saya</span>
                                        </a>
                                    @else
                                        {{-- Portal Web --}}
                                        @if($canAccessWeb)
                                            <a href="{{ route('portal-web.dashboard') }}" @click="userMenuOpen = false"
                                                class="flex items-center justify-between p-2 rounded-xl {{ $isWebRoute ? 'bg-violet-50 text-violet-700 font-bold border border-violet-200/80' : 'hover:bg-slate-50 text-slate-700 font-semibold border border-transparent' }} text-xs transition-all">
                                                <div class="flex items-center gap-2">
                                                    <div class="p-1.5 rounded-lg {{ $isWebRoute ? 'bg-violet-600 text-white' : 'bg-violet-100 text-violet-600' }}">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                                    </div>
                                                    <span>Portal Web</span>
                                                </div>
                                                @if($isWebRoute)
                                                    <span class="text-[9px] bg-violet-200 text-violet-800 px-1.5 py-0.5 rounded font-bold">Aktif</span>
                                                @endif
                                            </a>
                                        @endif

                                        {{-- Portal Presensi --}}
                                        @if($canAccessPresensi)
                                            <a href="{{ route('portal-presensi.dashboard') }}" @click="userMenuOpen = false"
                                                class="flex items-center justify-between p-2 rounded-xl {{ $isPresensiRoute ? 'bg-amber-50 text-amber-700 font-bold border border-amber-200/80' : 'hover:bg-slate-50 text-slate-700 font-semibold border border-transparent' }} text-xs transition-all">
                                                <div class="flex items-center gap-2">
                                                    <div class="p-1.5 rounded-lg {{ $isPresensiRoute ? 'bg-amber-600 text-white' : 'bg-amber-100 text-amber-600' }}">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                    </div>
                                                    <span>Portal Presensi</span>
                                                </div>
                                                @if($isPresensiRoute)
                                                    <span class="text-[9px] bg-amber-200 text-amber-800 px-1.5 py-0.5 rounded font-bold">Aktif</span>
                                                @endif
                                            </a>
                                        @endif

                                        {{-- Portal Perpustakaan --}}
                                        @if($canAccessPerpus)
                                            <a href="{{ route('portal-perpustakaan.dashboard') }}" @click="userMenuOpen = false"
                                                class="flex items-center justify-between p-2 rounded-xl {{ $isPerpusRoute ? 'bg-cyan-50 text-cyan-700 font-bold border border-cyan-200/80' : 'hover:bg-slate-50 text-slate-700 font-semibold border border-transparent' }} text-xs transition-all">
                                                <div class="flex items-center gap-2">
                                                    <div class="p-1.5 rounded-lg {{ $isPerpusRoute ? 'bg-cyan-600 text-white' : 'bg-cyan-100 text-cyan-600' }}">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                                    </div>
                                                    <span>Portal Perpustakaan</span>
                                                </div>
                                                @if($isPerpusRoute)
                                                    <span class="text-[9px] bg-cyan-200 text-cyan-800 px-1.5 py-0.5 rounded font-bold">Aktif</span>
                                                @endif
                                            </a>
                                        @endif

                                        {{-- Portal Guru --}}
                                        @if($canAccessGuru)
                                            <a href="{{ route('portal-guru.dashboard') }}" @click="userMenuOpen = false"
                                                class="flex items-center justify-between p-2 rounded-xl {{ $isGuruRoute ? 'bg-brand-primary/10 text-brand-primary font-bold border border-brand-primary/30' : 'hover:bg-slate-50 text-slate-700 font-semibold border border-transparent' }} text-xs transition-all">
                                                <div class="flex items-center gap-2">
                                                    <div class="p-1.5 rounded-lg {{ $isGuruRoute ? 'bg-brand-primary text-white' : 'bg-brand-primary/10 text-brand-primary' }}">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                                                    </div>
                                                    <span>Portal Guru</span>
                                                </div>
                                                @if($isGuruRoute)
                                                    <span class="text-[9px] bg-brand-primary/20 text-brand-primary px-1.5 py-0.5 rounded font-bold">Aktif</span>
                                                @endif
                                            </a>

                                            @if($user && $user->teacher)
                                                <a href="{{ route('portal-guru.profil') }}" @click="userMenuOpen = false" class="flex items-center gap-2 p-2 rounded-xl hover:bg-slate-50 text-xs font-semibold text-slate-700 hover:text-brand-primary transition-all">
                                                    <div class="p-1.5 rounded-lg bg-brand-primary/10 text-brand-primary">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                                    </div>
                                                    <span>Profil Saya (Guru)</span>
                                                </a>
                                            @endif
                                        @endif

                                        {{-- Kiosk & Layanan Digital --}}
                                        @if($canAccessPresensi || ($user && $user->teacher))
                                            <a href="{{ \App\Models\PengaturanSekolah::current()?->barcode_scan_mode === 'nis' ? route('kiosk.scan-nis') : route('kiosk.scan') }}" target="_blank" @click="userMenuOpen = false" class="flex items-center gap-2 p-2 rounded-xl hover:bg-blue-50 text-xs font-semibold text-slate-700 hover:text-blue-700 transition-all">
                                                <div class="p-1.5 rounded-lg bg-blue-100 text-blue-600">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                                                </div>
                                                <span>Presensi Digital (Kiosk)</span>
                                            </a>
                                        @endif

                                        @if($canAccessPerpus)
                                            <a href="{{ route('perpustakaan.kunjungan') }}" target="_blank" @click="userMenuOpen = false" class="flex items-center gap-2 p-2 rounded-xl hover:bg-purple-50 text-xs font-semibold text-slate-700 hover:text-purple-700 transition-all">
                                                <div class="p-1.5 rounded-lg bg-purple-100 text-purple-600">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                                </div>
                                                <span>Kunjungan Perpustakaan</span>
                                            </a>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <!-- Logout Section -->
                            <div class="pt-1 mt-1 border-t border-slate-100 px-1.5">
                                <form action="{{ $logoutRoute }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors">
                                        <svg class="w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                                        Keluar Portal
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @include('components.announcement-banner')

            <!-- Page Content -->
            <main class="flex-1 relative p-4 sm:p-6 pb-12 sm:pb-16">
                {{ $slot }}
            </main>
        <!-- Global Floating Toast Notification Container -->
        <div x-data="{
                toasts: [],
                addToast(e) {
                    const data = e.detail && e.detail[0] ? e.detail[0] : (e.detail || {});
                    const id = Date.now() + Math.random();
                    const toast = {
                        id: id,
                        type: data.type || 'success',
                        message: data.message || 'Operasi berhasil.'
                    };
                    this.toasts.push(toast);
                    setTimeout(() => {
                        this.toasts = this.toasts.filter(t => t.id !== id);
                    }, 4500);
                }
             }"
             @notify.window="addToast($event)"
             class="fixed top-5 right-5 z-[99999] flex flex-col gap-2.5 max-w-sm sm:max-w-md w-full pointer-events-none px-4 sm:px-0">
            <template x-for="t in toasts" :key="t.id">
                <div class="pointer-events-auto flex items-start gap-3 p-4 rounded-2xl shadow-2xl border text-sm font-semibold transition-all duration-300 transform animate-in fade-in slide-in-from-top-2"
                     :class="{
                         'bg-emerald-600 text-white border-emerald-500 shadow-emerald-500/25': t.type === 'success',
                         'bg-rose-600 text-white border-rose-500 shadow-rose-500/25': t.type === 'error',
                         'bg-amber-500 text-white border-amber-400 shadow-amber-500/25': t.type === 'warning',
                         'bg-slate-900 text-white border-slate-700 shadow-slate-900/30': t.type === 'info'
                     }">
                    <div class="shrink-0 mt-0.5">
                        <template x-if="t.type === 'success'">
                            <svg class="w-5 h-5 text-emerald-100" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </template>
                        <template x-if="t.type === 'error'">
                            <svg class="w-5 h-5 text-rose-100" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </template>
                        <template x-if="t.type !== 'success' && t.type !== 'error'">
                            <svg class="w-5 h-5 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </template>
                    </div>
                    <div class="flex-1 text-xs sm:text-sm font-medium leading-snug" x-text="t.message"></div>
                    <button type="button" @click="toasts = toasts.filter(item => item.id !== t.id)" class="shrink-0 text-white/70 hover:text-white transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
        </div>

    </body>
</html>
