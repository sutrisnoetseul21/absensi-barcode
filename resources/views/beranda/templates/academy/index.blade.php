<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
@include('beranda.partials.head')
@php
    $heroSrc = asset('hero-bg-school.png');
    if (!empty($setting?->hero_image)) {
        $heroSrc = asset('storage/' . $setting->hero_image);
    } elseif (!empty($sekolah?->hero_image_path)) {
        $heroSrc = asset('storage/' . $sekolah->hero_image_path);
    }

    $portalUrl = url('/login');
    $portalLabel = 'Login Portal';
    if (auth()->check()) {
        $isSiswaAuth = auth()->user()->hasRole('siswa') || auth()->user()->student !== null;
        $portalUrl = $isSiswaAuth ? url('/portal-siswa') : url('/pilih-portal');
        $portalLabel = 'Masuk Portal';
    }

    // Susun item dock kaca bawah hero (maks 6 item dari pillars / quickLinks / fallback default)
    $dockItems = collect();
    if (isset($pillars) && $pillars->count() > 0) {
        foreach ($pillars->take(6) as $pillar) {
            $dockItems->push([
                'icon'  => is_object($pillar) ? ($pillar->icon ?: 'fas fa-star') : ($pillar['icon'] ?? 'fas fa-star'),
                'title' => is_object($pillar) ? $pillar->title : ($pillar['title'] ?? 'Program'),
                'url'   => is_object($pillar) ? ($pillar->link ?: url('/profil')) : ($pillar['link'] ?? url('/profil')),
                'ext'   => false,
            ]);
        }
    }
    if ($dockItems->count() < 6 && isset($quickLinks) && $quickLinks->count() > 0) {
        foreach ($quickLinks as $ql) {
            if ($dockItems->count() >= 6) {
                break;
            }
            $dockItems->push([
                'icon'  => $ql->icon ?: 'fas fa-link',
                'title' => $ql->title,
                'url'   => $ql->url,
                'ext'   => true,
            ]);
        }
    }
    if ($dockItems->count() === 0) {
        $dockItems = collect([
            ['icon' => 'fas fa-school', 'title' => 'Profil Sekolah', 'url' => url('/profil'), 'ext' => false],
            ['icon' => 'fas fa-graduation-cap', 'title' => 'Akademik', 'url' => route('beranda.akademik.index'), 'ext' => false],
            ['icon' => 'fas fa-concierge-bell', 'title' => 'Layanan Publik', 'url' => route('beranda.layanan.index'), 'ext' => false],
            ['icon' => 'fas fa-trophy', 'title' => 'Prestasi', 'url' => route('prestasi.all'), 'ext' => false],
            ['icon' => 'fas fa-chalkboard-teacher', 'title' => 'Direktori Guru', 'url' => route('beranda.guru'), 'ext' => false],
            ['icon' => 'fas fa-newspaper', 'title' => 'Berita', 'url' => route('berita.all'), 'ext' => false],
        ]);
    }

    $academyStats = collect();
    if (isset($webStats) && $webStats->count() > 0) {
        $academyStats = $webStats->take(4)->map(fn ($s) => [
            'icon'  => $s->icon ?: 'fas fa-chart-line',
            'value' => $s->value,
            'label' => $s->label,
        ]);
    } elseif (is_array($stats ?? null)) {
        $academyStats = collect([
            ['icon' => 'fas fa-user-graduate', 'value' => $stats['total_siswa'] ?? 0, 'label' => 'Peserta Didik'],
            ['icon' => 'fas fa-chalkboard-teacher', 'value' => $stats['total_guru'] ?? 0, 'label' => 'Tenaga Pendidik'],
            ['icon' => 'fas fa-door-open', 'value' => $stats['total_kelas'] ?? 0, 'label' => 'Rombongan Belajar'],
            ['icon' => 'fas fa-trophy', 'value' => $prestasis->count(), 'label' => 'Prestasi Terbaru'],
        ]);
    }
@endphp
<body class="bg-white text-slate-800 antialiased overflow-x-hidden selection:bg-brand-primary-light selection:text-brand-primary-dark">

{{-- ══════════════════ NAVBAR ══════════════════ --}}
<x-public-dashboard.navbar :pengaturanSekolah="$sekolah" />

{{-- ══════════════════ HERO FULL-BLEED CERAH + FROSTED PILLAR DOCK ══════════════════ --}}
<section class="relative min-h-[72vh] lg:min-h-[80vh] flex flex-col justify-end pt-24 overflow-hidden bg-slate-100">
    {{-- Foto Kampus Cerah Tanpa Gelap Berlebihan --}}
    <img src="{{ $heroSrc }}" alt="{{ $sekolah?->school_name ?? 'Sekolah' }}"
         class="absolute inset-0 w-full h-full object-cover object-top">
    {{-- Scrim halus hanya di bagian atas (untuk navbar) dan bawah (untuk keterbacaan teks) --}}
    <div class="absolute inset-0 bg-gradient-to-b from-black/25 via-transparent to-black/55 pointer-events-none"></div>

    {{-- Konten Judul Elegan di Bagian Bawah-Kiri (Menjaga Tengah Foto Tetap Bersih) --}}
    <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8 sm:pb-10">
        <div class="max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/20 backdrop-blur-md border border-white/30 text-white text-[11px] font-bold uppercase tracking-[0.18em] mb-3.5">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-300"></span>
                <span>Portal Resmi Pendidikan</span>
            </div>
            <h1 class="text-3xl sm:text-5xl lg:text-[3.25rem] font-serif font-bold text-white leading-[1.12] tracking-tight drop-shadow-md">
                {{ $sekolah?->school_name ?? 'Portal Pendidikan' }}
            </h1>
            <p class="mt-3 text-sm sm:text-base text-white/95 leading-relaxed max-w-xl drop-shadow-sm">
                {{ $setting?->kutipan_kepsek ?: 'Membentuk generasi berakhlak mulia, cerdas, kreatif, dan siap bersaing di masa depan.' }}
            </p>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <a href="{{ url('/profil') }}"
                   class="px-5 py-2.5 rounded-full bg-brand-primary hover:bg-brand-primary-dark text-white text-xs sm:text-sm font-bold shadow-lg transition-all inline-flex items-center gap-2">
                    <span>Jelajahi Profil</span>
                    <i class="fas fa-arrow-right text-[11px]"></i>
                </a>
                <a href="{{ $portalUrl }}"
                   class="px-5 py-2.5 rounded-full bg-white/85 hover:bg-white text-slate-900 text-xs sm:text-sm font-bold shadow-md backdrop-blur-md transition-all inline-flex items-center gap-2">
                    <i class="fas fa-sign-in-alt text-brand-primary text-xs"></i>
                    <span>{{ $portalLabel }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Signature Frosted-Glass Bottom Pillar Dock (Gaya Akademi Elegan) --}}
    @php
        $dockGridCols = match ($dockItems->count()) {
            2 => 'lg:grid-cols-2',
            3 => 'lg:grid-cols-3',
            4 => 'lg:grid-cols-4',
            5 => 'lg:grid-cols-5',
            default => 'lg:grid-cols-6',
        };
    @endphp
    <div class="relative z-10 w-full bg-white/85 backdrop-blur-md border-t border-white/70 shadow-sm">
        <div class="max-w-7xl mx-auto px-2 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 sm:grid-cols-3 {{ $dockGridCols }} divide-x divide-slate-200/70">
                @foreach($dockItems as $item)
                    <a href="{{ $item['url'] }}"
                       @if($item['ext']) target="_blank" rel="noopener noreferrer" @endif
                       class="group flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-2.5 py-3.5 sm:py-4 px-3 text-center sm:text-left hover:bg-white/90 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-brand-primary/10 text-brand-primary group-hover:bg-brand-primary group-hover:text-white flex items-center justify-center text-sm shrink-0 transition-colors">
                            <i class="{{ $item['icon'] }}"></i>
                        </span>
                        <span class="text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-slate-700 group-hover:text-brand-primary line-clamp-1 transition-colors">
                            {{ $item['title'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ══════════════════ RUNNING TEXT FLUSH DI BAWAH HERO ══════════════════ --}}
@if(!empty($setting?->running_text))
    @include('beranda.partials.running-text', [
        'wrapperClass' => 'bg-brand-primary text-white py-2.5 shadow-sm',
    ])
@endif

{{-- ══════════════════ BERITA EDITORIAL 4 KOLOM BERSIH (BORDERLESS) ══════════════════ --}}
<section class="bg-white py-14 sm:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-9">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-primary">Kabar Terbaru</span>
                <h2 class="text-2xl sm:text-3xl font-serif font-bold text-slate-900 mt-1">Berita &amp; Artikel Sekolah</h2>
            </div>
            <a href="{{ route('berita.all') }}"
               class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-brand-primary hover:text-brand-primary-dark transition-colors">
                <span>Semua Berita</span>
                <i class="fas fa-arrow-right text-[11px]"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @forelse($artikels->take(4) as $artikel)
                <article class="group flex flex-col">
                    <a href="{{ route('beranda.artikel', $artikel->slug) }}" class="block aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 mb-3.5">
                        @if(!empty($artikel->thumbnail))
                            <img src="{{ asset('storage/' . $artikel->thumbnail) }}" alt="{{ $artikel->judul }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-slate-300 bg-slate-100">
                                <i class="fas fa-newspaper text-3xl"></i>
                            </div>
                        @endif
                    </a>
                    <div class="flex items-center gap-2 text-[11px] font-semibold text-slate-400 mb-1.5">
                        <span class="text-brand-primary font-bold uppercase">Berita</span>
                        <span>&bull;</span>
                        <span>{{ ($artikel->published_at ?? $artikel->created_at)?->translatedFormat('d M Y') }}</span>
                    </div>
                    <h3 class="text-base font-serif font-bold text-slate-900 group-hover:text-brand-primary leading-snug line-clamp-2 transition-colors">
                        <a href="{{ route('beranda.artikel', $artikel->slug) }}">{{ $artikel->judul }}</a>
                    </h3>
                    <p class="mt-2 text-xs text-slate-500 line-clamp-2 leading-relaxed">
                        {{ \Illuminate\Support\Str::limit(strip_tags($artikel->konten ?? ''), 95) }}
                    </p>
                </article>
            @empty
                <div class="col-span-full py-10 text-center rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-sm text-slate-400">
                    Belum ada berita terbaru yang dipublikasikan.
                </div>
            @endforelse
        </div>
    </div>
</section>

{{-- ══════════════════ WARM STONE 50/50 SPLIT FEED (PRESTASI | PENGUMUMAN) ══════════════════ --}}
<section class="bg-[#F5F4F0] py-14 sm:py-16 border-y border-stone-200/70">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-12">
            {{-- Kolom Kiri: Prestasi Terbaru --}}
            <div>
                <div class="flex items-center justify-between pb-4 mb-5 border-b border-stone-300/80">
                    <h2 class="text-xl sm:text-2xl font-serif font-bold text-slate-900 flex items-center gap-2.5">
                        <span class="w-1.5 h-6 rounded-full bg-amber-500"></span>
                        <span>Prestasi Terbaru</span>
                    </h2>
                    <a href="{{ route('prestasi.all') }}" class="text-xs font-bold text-brand-primary hover:underline">
                        Selengkapnya &raquo;
                    </a>
                </div>
                <div class="space-y-4">
                    @forelse($prestasis->take(4) as $prestasi)
                        <a href="{{ route('beranda.artikel', $prestasi->slug) }}"
                           class="group flex items-start gap-4 p-3 rounded-xl bg-white/80 hover:bg-white border border-stone-200/70 shadow-sm transition-all">
                            <div class="w-24 h-16 rounded-lg overflow-hidden bg-slate-100 shrink-0">
                                @if(!empty($prestasi->thumbnail))
                                    <img src="{{ asset('storage/' . $prestasi->thumbnail) }}" alt="{{ $prestasi->judul }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-amber-50 text-amber-500">
                                        <i class="fas fa-trophy text-xl"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-semibold text-amber-600">
                                    {{ ($prestasi->published_at ?? $prestasi->created_at)?->translatedFormat('d M Y') }}
                                </span>
                                <h3 class="text-sm font-bold text-slate-900 group-hover:text-brand-primary leading-snug line-clamp-2 mt-0.5 transition-colors">
                                    {{ $prestasi->judul }}
                                </h3>
                            </div>
                        </a>
                    @empty
                        <p class="text-sm text-slate-400 italic py-6">Belum ada data prestasi yang dipublikasikan.</p>
                    @endforelse
                </div>
            </div>

            {{-- Kolom Kanan: Pengumuman Resmi --}}
            <div>
                <div class="flex items-center justify-between pb-4 mb-5 border-b border-stone-300/80">
                    <h2 class="text-xl sm:text-2xl font-serif font-bold text-slate-900 flex items-center gap-2.5">
                        <span class="w-1.5 h-6 rounded-full bg-brand-primary"></span>
                        <span>Pengumuman Resmi</span>
                    </h2>
                    <a href="{{ route('pengumuman.all') }}" class="text-xs font-bold text-brand-primary hover:underline">
                        Selengkapnya &raquo;
                    </a>
                </div>
                <div class="space-y-4">
                    @forelse($pengumumans->take(4) as $item)
                        <a href="{{ route('beranda.artikel', $item->slug) }}"
                           class="group flex items-start gap-4 p-3 rounded-xl bg-white/80 hover:bg-white border border-stone-200/70 shadow-sm transition-all">
                            <div class="w-24 h-16 rounded-lg overflow-hidden bg-slate-100 shrink-0">
                                @if(!empty($item->thumbnail))
                                    <img src="{{ asset('storage/' . $item->thumbnail) }}" alt="{{ $item->judul }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-brand-primary/10 text-brand-primary">
                                        <i class="fas fa-bullhorn text-xl"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-semibold text-brand-primary">
                                    {{ ($item->published_at ?? $item->created_at)?->translatedFormat('d M Y') }}
                                </span>
                                <h3 class="text-sm font-bold text-slate-900 group-hover:text-brand-primary leading-snug line-clamp-2 mt-0.5 transition-colors">
                                    {{ $item->judul }}
                                </h3>
                            </div>
                        </a>
                    @empty
                        <p class="text-sm text-slate-400 italic py-6">Belum ada pengumuman terbaru.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ══════════════════ STATISTIK RINGKAS (4 KARTU PUTIH BERSIH) ══════════════════ --}}
@if($academyStats->count() > 0)
<section class="bg-[#F8FAFC] py-12 border-b border-slate-200/70">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
            @foreach($academyStats as $st)
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/70 shadow-sm text-center hover:-translate-y-0.5 transition-transform">
                    <div class="w-11 h-11 mx-auto rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center text-lg mb-3">
                        <i class="{{ $st['icon'] }}"></i>
                    </div>
                    <div class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums leading-none">{{ $st['value'] }}</div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mt-2">{{ $st['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ══════════════════ SAMBUTAN & VISI-MISI (PITA WARNA BRAND) ══════════════════ --}}
<section id="tentang" class="py-14 sm:py-16 text-white"
         style="background: linear-gradient(135deg, var(--color-brand-primary, #0f766e) 0%, var(--color-brand-secondary, #115e59) 100%);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            {{-- Sambutan Kepala Sekolah --}}
            <div class="lg:col-span-6 bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-6 sm:p-8" x-data="{ expanded: false }">
                <div class="flex items-center gap-4 mb-5">
                    @if(!empty($setting?->foto_kepsek))
                        <img src="{{ asset('storage/' . $setting->foto_kepsek) }}" alt="Kepala Sekolah"
                             class="w-16 h-16 sm:w-20 sm:h-20 rounded-full object-cover border-2 border-amber-300 shadow-md shrink-0"
                             style="object-position: center {{ $setting->posisi_foto_kepsek ?? 'top' }};">
                    @else
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/20 border-2 border-amber-300 flex items-center justify-center text-2xl shrink-0">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-200">Sambutan Pimpinan</span>
                        <h3 class="text-lg sm:text-xl font-serif font-bold text-white leading-snug mt-0.5">
                            {{ $sekolah?->principal_name ?? 'Kepala Sekolah' }}
                        </h3>
                        <p class="text-xs text-white/80 truncate">{{ $sekolah?->school_name ?? 'Sekolah' }}</p>
                    </div>
                </div>

                <div class="relative">
                    <div class="prose prose-invert max-w-none text-xs sm:text-sm text-white/90 leading-relaxed overflow-hidden transition-all duration-500"
                         :style="expanded ? 'max-height: 4000px' : 'max-height: 145px'">
                        @if(!empty($setting?->sambutan_kepsek))
                            {!! $setting->sambutan_kepsek !!}
                        @else
                            <p class="italic text-white/75">Sambutan Kepala Sekolah belum ditambahkan.</p>
                        @endif
                    </div>
                </div>

                <button @click="expanded = !expanded" class="mt-4 text-xs font-bold text-amber-200 hover:text-white inline-flex items-center gap-1.5 transition-colors">
                    <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Baca Selengkapnya'">Baca Selengkapnya</span>
                    <i class="fas fa-chevron-down text-[10px] transition-transform" :class="expanded ? 'rotate-180' : ''"></i>
                </button>
            </div>

            {{-- Visi & Misi --}}
            <div id="visi-misi" class="lg:col-span-6 space-y-5">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-200">Arah Pendidikan</span>
                    <h2 class="text-2xl sm:text-3xl font-serif font-bold text-white mt-1">Visi &amp; Misi Sekolah</h2>
                    <div class="mt-2.5 flex items-center gap-1.5">
                        <span class="w-10 h-1 rounded-full bg-amber-300"></span>
                        <span class="w-3 h-1 rounded-full bg-amber-300/60"></span>
                    </div>
                </div>

                <div class="rounded-2xl bg-white/10 border border-white/20 p-5">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-200 mb-1.5">Visi</div>
                    @if(!empty($setting?->visi))
                        <div class="text-sm sm:text-base font-serif italic text-white leading-relaxed">
                            {!! strip_tags($setting->visi) !== $setting->visi ? $setting->visi : e('"' . $setting->visi . '"') !!}
                        </div>
                    @else
                        <p class="text-sm italic text-white/75">Belum ada visi yang diisi.</p>
                    @endif
                </div>

                <div class="rounded-2xl bg-white/10 border border-white/20 p-5" x-data="{ openMisi: false }">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-200 mb-2">Misi</div>
                    @if(!empty($setting?->misi))
                        <div class="overflow-hidden transition-all duration-500" :style="openMisi ? 'max-height: 3000px' : 'max-height: 150px'">
                            @if(strip_tags($setting->misi) !== $setting->misi)
                                <div class="prose prose-invert max-w-none text-xs sm:text-sm text-white/90 leading-relaxed">
                                    {!! $setting->misi !!}
                                </div>
                            @else
                                @php
                                    $misiLines = array_values(array_filter(array_map('trim', explode("\n", $setting->misi)), fn ($l) => $l !== ''));
                                @endphp
                                <ol class="list-decimal pl-5 space-y-1.5 text-xs sm:text-sm text-white/90 leading-relaxed">
                                    @foreach($misiLines as $line)
                                        <li>{{ preg_replace('/^\d+[.)]\s*/', '', $line) }}</li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                        <button @click="openMisi = !openMisi" class="mt-3 text-xs font-bold text-amber-200 hover:text-white inline-flex items-center gap-1.5">
                            <span x-text="openMisi ? 'Ringkas Misi' : 'Lihat Semua Misi'">Lihat Semua Misi</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="openMisi ? 'rotate-180' : ''"></i>
                        </button>
                    @else
                        <p class="text-xs sm:text-sm italic text-white/75">Belum ada misi yang diisi.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ══════════════════ BAGIAN BAWAH KONSISTEN (FASILITAS, GURU, GALERI) ══════════════════ --}}
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-14">
    @include('beranda.sections.fasilitas')
    @include('beranda.sections.guru')
    @include('beranda.sections.galeri')
</main>

{{-- ══════════════════ FOOTER ══════════════════ --}}
@include('beranda.sections.footer')

{{-- ══════════════════ PREVIEW BANNER (ADMIN ONLY) ══════════════════ --}}
@include('beranda.partials.preview-banner')

@include('beranda.partials.scripts')
</body>
</html>
