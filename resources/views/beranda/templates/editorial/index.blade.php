<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
@include('beranda.partials.head')
@php
    $heroFallback = asset('hero-bg-school.png');
    if (!empty($setting?->hero_image)) {
        $heroFallback = asset('storage/' . $setting->hero_image);
    } elseif (!empty($sekolah?->hero_image_path)) {
        $heroFallback = asset('storage/' . $sekolah->hero_image_path);
    }

    $featuredBerita = $artikels->first();
    $otherBeritas = $artikels->skip(1);

    $portalUrl = url('/login');
    $portalLabel = 'Login Portal';
    if (auth()->check()) {
        $isSiswaAuth = auth()->user()->hasRole('siswa') || auth()->user()->student !== null;
        $portalUrl = $isSiswaAuth ? url('/portal-siswa') : url('/pilih-portal');
        $portalLabel = 'Masuk Portal';
    }

    $ytId = null;
    if (!empty($setting?->link_youtube)) {
        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $setting->link_youtube, $ytMatch);
        $ytId = $ytMatch[1] ?? null;
    }

    $editorialStats = collect();
    if (isset($webStats) && $webStats->count() > 0) {
        $editorialStats = $webStats->take(4)->map(fn ($s) => [
            'icon'  => $s->icon ?: 'fas fa-chart-bar',
            'value' => $s->value,
            'label' => $s->label,
        ]);
    } elseif (is_array($stats ?? null)) {
        $editorialStats = collect([
            ['icon' => 'fas fa-user-graduate', 'value' => $stats['total_siswa'] ?? 0, 'label' => 'Siswa Aktif'],
            ['icon' => 'fas fa-chalkboard-teacher', 'value' => $stats['total_guru'] ?? 0, 'label' => 'Tenaga Pendidik'],
            ['icon' => 'fas fa-door-open', 'value' => $stats['total_kelas'] ?? 0, 'label' => 'Rombongan Belajar'],
            ['icon' => 'fas fa-trophy', 'value' => $prestasis->count(), 'label' => 'Prestasi Terbaru'],
        ]);
    }
@endphp
<body class="bg-stone-50 text-slate-800 antialiased overflow-x-hidden selection:bg-brand-primary-light selection:text-brand-primary-dark">

{{-- ══════════════════ NAVBAR ══════════════════ --}}
<x-public-dashboard.navbar :pengaturanSekolah="$sekolah" />

{{-- ══════════════════ MASTHEAD BERWARNA TEMA SEKOLAH ══════════════════ --}}
<section class="text-white pt-24 pb-8 border-b border-white/15 relative overflow-hidden"
         style="background: linear-gradient(135deg, var(--color-brand-primary, #0284c7) 0%, var(--color-brand-secondary, #0369a1) 100%);">
    <div class="absolute inset-0 bg-black/15 pointer-events-none"></div>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-white/20">
            <div>
                <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.2em] text-amber-200 mb-2">
                    <span class="w-2 h-2 rounded-full bg-amber-300 animate-pulse"></span>
                    Portal Berita &amp; Informasi Resmi
                </div>
                <h1 class="text-2xl sm:text-4xl font-black tracking-tight leading-tight text-white drop-shadow-sm">
                    {{ $sekolah?->school_name ?? 'Portal Pendidikan' }}
                </h1>
                <p class="text-xs sm:text-sm text-white/85 mt-1.5 max-w-2xl">
                    Liputan terkini kegiatan, pengumuman penting, prestasi siswa, dan layanan informasi sekolah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/15 backdrop-blur-sm border border-white/25 text-xs font-bold text-white">
                    <i class="far fa-clock text-amber-200"></i>
                    <span id="jam-sekarang">--:--:--</span>
                    <span class="text-white/75">WIB</span>
                </div>
                <a href="{{ $portalUrl }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-brand-primary hover:bg-slate-100 text-xs font-extrabold shadow-md transition-colors">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>{{ $portalLabel }}</span>
                </a>
            </div>
        </div>

        {{-- HERO EDITORIAL SPLIT 8:4 --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mt-6 items-stretch">
            {{-- Kiri (8 col): Headline Berita Utama / Fallback Hero Sekolah --}}
            <div class="lg:col-span-8">
                @if($featuredBerita)
                    <a href="{{ route('beranda.artikel', $featuredBerita->slug) }}"
                       class="group relative block h-full min-h-[300px] sm:min-h-[380px] rounded-3xl overflow-hidden border border-white/20 shadow-2xl">
                        <img src="{{ $featuredBerita->thumbnail ? asset('storage/' . $featuredBerita->thumbnail) : $heroFallback }}"
                             alt="{{ $featuredBerita->judul }}"
                             onerror="this.src='{{ $heroFallback }}'"
                             class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent"></div>
                        <div class="relative z-10 h-full min-h-[300px] sm:min-h-[380px] flex flex-col justify-end p-5 sm:p-8">
                            <div class="flex flex-wrap items-center gap-2 mb-3">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-primary text-white text-[11px] font-extrabold uppercase tracking-wider">
                                    <i class="fas fa-fire text-[10px]"></i> Berita Utama
                                </span>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-black/45 backdrop-blur-sm text-slate-200 text-[11px] font-semibold">
                                    <i class="far fa-calendar-alt"></i>
                                    {{ ($featuredBerita->published_at ?? $featuredBerita->created_at)?->isoFormat('D MMMM YYYY') }}
                                </span>
                            </div>
                            <h2 class="text-xl sm:text-3xl font-black text-white leading-snug group-hover:text-amber-200 transition-colors line-clamp-3">
                                {{ $featuredBerita->judul }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-200/90 mt-2.5 line-clamp-2 max-w-2xl leading-relaxed">
                                {{ Str::limit(strip_tags($featuredBerita->konten), 160) }}
                            </p>
                            <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-extrabold text-amber-300 group-hover:gap-2.5 transition-all">
                                Baca Liputan Lengkap <i class="fas fa-arrow-right text-[10px]"></i>
                            </span>
                        </div>
                    </a>
                @else
                    <div class="relative h-full min-h-[300px] sm:min-h-[380px] rounded-3xl overflow-hidden border border-white/20 shadow-2xl">
                        <img src="{{ $heroFallback }}" alt="{{ $sekolah?->school_name ?? 'Sekolah' }}"
                             class="absolute inset-0 w-full h-full object-cover object-top">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/25 to-transparent"></div>
                        <div class="relative z-10 h-full min-h-[300px] sm:min-h-[380px] flex flex-col justify-end p-5 sm:p-8">
                            <span class="inline-flex w-fit items-center gap-1.5 px-3 py-1 rounded-full bg-brand-primary text-white text-[11px] font-extrabold uppercase tracking-wider mb-3">
                                Portal Resmi
                            </span>
                            <h2 class="text-2xl sm:text-3xl font-black text-white leading-snug">
                                Selamat Datang di {{ $sekolah?->school_name ?? 'Portal Pendidikan' }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-200 mt-2 max-w-xl">
                                Mewujudkan generasi berprestasi, berkarakter, dan berwawasan global melalui pendidikan berkualitas.
                            </p>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <a href="{{ url('/profil') }}" class="px-5 py-2.5 rounded-xl bg-brand-primary hover:bg-brand-primary-dark text-white text-xs font-bold transition-colors">
                                    Lihat Profil Sekolah
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Kanan (4 col): Panel Pengumuman Terbaru + CTA Portal --}}
            <div class="lg:col-span-4 bg-white text-slate-800 rounded-3xl p-5 sm:p-6 shadow-2xl flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-brand-primary/10 text-brand-primary flex items-center justify-center">
                                <i class="fas fa-bullhorn text-xs"></i>
                            </span>
                            Pengumuman
                        </h3>
                        <a href="{{ route('pengumuman.all') }}" class="text-[11px] font-bold text-brand-primary hover:underline">
                            Semua &rarr;
                        </a>
                    </div>

                    <div class="space-y-3 max-h-[250px] overflow-y-auto pr-1 custom-scrollbar">
                        @forelse($pengumumans->take(4) as $p)
                            <a href="{{ route('beranda.artikel', $p->slug) }}"
                               class="group flex items-start gap-3 p-2.5 rounded-2xl hover:bg-slate-50 border border-transparent hover:border-slate-100 transition-all">
                                <div class="w-12 h-12 rounded-xl bg-brand-primary text-white flex flex-col items-center justify-center shrink-0 shadow-sm">
                                    <span class="text-sm font-black leading-none">{{ ($p->published_at ?? $p->created_at)?->format('d') }}</span>
                                    <span class="text-[9px] font-bold uppercase opacity-90 mt-0.5">{{ ($p->published_at ?? $p->created_at)?->isoFormat('MMM') }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-xs font-bold text-slate-800 group-hover:text-brand-primary line-clamp-2 leading-snug transition-colors">
                                        {{ $p->judul }}
                                    </h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">
                                        {{ Str::limit(strip_tags($p->konten), 55) }}
                                    </p>
                                </div>
                            </a>
                        @empty
                            <div class="py-10 text-center text-slate-400 text-xs">
                                <i class="fas fa-bullhorn text-2xl mb-2 opacity-40 block"></i>
                                Belum ada pengumuman saat ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-100 flex items-center gap-2">
                    <a href="{{ url('/profil') }}"
                       class="flex-1 text-center px-3 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                        Profil
                    </a>
                    <a href="{{ $portalUrl }}"
                       class="flex-1 text-center px-3 py-2.5 rounded-xl bg-brand-primary hover:bg-brand-primary-dark text-white text-xs font-bold transition-colors">
                        {{ $portalLabel }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ══════════════════ RUNNING TEXT BAR ══════════════════ --}}
@include('beranda.partials.running-text', [
    'wrapperClass' => 'bg-brand-primary text-white py-2.5 border-b border-brand-primary-dark',
])

{{-- ══════════════════ MAIN CONTENT ══════════════════ --}}
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-14">

    {{-- STRIP STATISTIK RINGKAS --}}
    @if($editorialStats->count() > 0)
    <section>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
            @foreach($editorialStats as $st)
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 flex items-center gap-3.5 shadow-xs hover:shadow-md transition-shadow">
                    <div class="w-11 h-11 rounded-xl bg-brand-primary/10 text-brand-primary flex items-center justify-center text-lg shrink-0">
                        <i class="{{ $st['icon'] }}"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xl sm:text-2xl font-black text-slate-900 leading-none tabular-nums">{{ $st['value'] }}</div>
                        <div class="text-xs font-semibold text-slate-500 mt-1 truncate">{{ $st['label'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- GRID BERITA TERBARU (8 COL) + SIDEBAR AKSES CEPAT & YOUTUBE (4 COL) --}}
    <section id="berita" class="scroll-mt-28 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-8">
            <div class="flex items-end justify-between border-b-2 border-slate-900 pb-3 mb-6">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-brand-primary">Indeks Liputan</span>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900">Berita &amp; Artikel Terbaru</h2>
                </div>
                <a href="{{ route('berita.all') }}" class="text-xs font-bold text-brand-primary hover:underline whitespace-nowrap">
                    Lihat Semua &rarr;
                </a>
            </div>

            @php $listBeritas = $otherBeritas->count() > 0 ? $otherBeritas : $artikels; @endphp
            @if($listBeritas->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    @foreach($listBeritas as $a)
                        <a href="{{ route('beranda.artikel', $a->slug) }}"
                           class="group bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-lg transition-all flex flex-col">
                            <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                                @if($a->thumbnail)
                                    <img src="{{ asset('storage/' . $a->thumbnail) }}" alt="{{ $a->judul }}"
                                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-slate-300">
                                        <i class="fas fa-newspaper text-3xl"></i>
                                    </div>
                                @endif
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-white/95 text-[10px] font-bold text-slate-700 shadow-sm">
                                    {{ ($a->published_at ?? $a->created_at)?->isoFormat('D MMM YYYY') }}
                                </span>
                            </div>
                            <div class="p-4 sm:p-5 flex-1 flex flex-col">
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-900 group-hover:text-brand-primary leading-snug line-clamp-2 transition-colors">
                                    {{ $a->judul }}
                                </h3>
                                <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed flex-1">
                                    {{ Str::limit(strip_tags($a->konten), 110) }}
                                </p>
                                <span class="mt-3 text-xs font-bold text-brand-primary inline-flex items-center gap-1">
                                    Selengkapnya <i class="fas fa-arrow-right text-[10px]"></i>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="bg-white rounded-2xl border border-dashed border-slate-300 py-14 text-center text-slate-400">
                    <i class="fas fa-newspaper text-4xl mb-2 opacity-40"></i>
                    <p class="text-sm font-medium">Belum ada berita dipublikasikan.</p>
                </div>
            @endif
        </div>

        {{-- Sidebar Kanan --}}
        <aside class="lg:col-span-4 space-y-6">
            {{-- Akses Cepat --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 mb-4 flex items-center gap-2 border-b border-slate-100 pb-2.5">
                    <i class="fas fa-link text-brand-primary"></i> Akses Cepat
                </h3>
                <div class="grid grid-cols-2 gap-3">
                    @forelse($quickLinks as $link)
                        <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer"
                           class="group flex flex-col items-center justify-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-100 transition-all">
                            <div class="w-9 h-9 rounded-full flex items-center justify-center {{ $link->color_class }} text-white text-sm mb-2 group-hover:scale-110 transition-transform">
                                <i class="{{ $link->icon }}"></i>
                            </div>
                            <span class="text-[11px] font-bold text-slate-700 text-center leading-tight">{{ $link->title }}</span>
                        </a>
                    @empty
                        <div class="col-span-2 text-center text-xs text-slate-400 py-4 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                            Belum ada akses cepat
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Embed YouTube --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 mb-3 flex items-center gap-2 border-b border-slate-100 pb-2.5">
                    <i class="fab fa-youtube text-red-500"></i> Video Sekolah
                </h3>
                @if($ytId)
                    <div class="aspect-video rounded-xl overflow-hidden bg-slate-900">
                        <iframe class="w-full h-full"
                                src="https://www.youtube.com/embed/{{ $ytId }}"
                                title="Video Profil Sekolah"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen></iframe>
                    </div>
                @else
                    <div class="aspect-video rounded-xl bg-slate-100 border border-dashed border-slate-200 flex flex-col items-center justify-center text-slate-400 text-xs">
                        <i class="fab fa-youtube text-3xl text-red-300 mb-1.5"></i>
                        Video profil belum diatur
                    </div>
                @endif
            </div>
        </aside>
    </section>

    {{-- BAND PROFIL & SAMBUTAN RINGKAS (2 KOLOM SEJAJAR) --}}
    @if($setting?->sambutan_kepsek || $setting?->foto_kepsek || $setting?->profil_singkat || $setting?->visi || $setting?->misi)
    <section id="tentang" class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
        {{-- Sambutan Ringkas --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs flex flex-col justify-between" x-data="{ expanded: false }">
            <div>
                <div class="flex items-center gap-4 mb-5">
                    @if(!empty($setting?->foto_kepsek))
                        <img src="{{ asset('storage/' . $setting->foto_kepsek) }}" alt="Kepala Sekolah"
                             class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border-2 border-brand-primary/20 shrink-0"
                             style="object-position: center {{ $setting->posisi_foto_kepsek ?? 'top' }};">
                    @else
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-brand-primary/10 text-brand-primary flex items-center justify-center text-2xl shrink-0">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-primary">Sambutan Kepala Sekolah</span>
                        <h3 class="text-lg sm:text-xl font-black text-slate-900 truncate">{{ $sekolah?->principal_name ?? 'Kepala Sekolah' }}</h3>
                    </div>
                </div>

                @if(!empty($setting?->kutipan_kepsek))
                    <blockquote class="border-l-4 border-brand-primary pl-4 italic text-sm text-slate-600 mb-4">
                        "{{ $setting->kutipan_kepsek }}"
                    </blockquote>
                @endif

                <div class="relative">
                    <div class="prose prose-slate max-w-none text-xs sm:text-sm text-slate-600 leading-relaxed overflow-hidden transition-all duration-500"
                         :style="expanded ? 'max-height: 4000px' : 'max-height: 110px'">
                        @if(!empty($setting?->sambutan_kepsek))
                            {!! $setting->sambutan_kepsek !!}
                        @else
                            <p class="italic text-slate-400">Sambutan Kepala Sekolah belum ditambahkan.</p>
                        @endif
                    </div>
                    <div x-show="!expanded" x-cloak class="absolute bottom-0 left-0 right-0 h-10 bg-gradient-to-t from-white to-transparent pointer-events-none"></div>
                </div>
            </div>

            <button @click="expanded = !expanded" class="mt-4 w-fit text-xs font-bold text-brand-primary hover:underline flex items-center gap-1.5">
                <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Baca Selengkapnya'">Baca Selengkapnya</span>
                <i class="fas fa-chevron-down text-[10px] transition-transform" :class="expanded ? 'rotate-180' : ''"></i>
            </button>
        </div>

        {{-- Ringkasan Visi & Misi --}}
        <div id="visi-misi" class="text-white rounded-3xl p-6 sm:p-8 shadow-md flex flex-col justify-between"
             style="background: linear-gradient(135deg, var(--color-brand-primary, #0284c7) 0%, var(--color-brand-secondary, #0369a1) 100%);">
            <div class="space-y-5">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-amber-200">Arah &amp; Komitmen</span>
                    <h3 class="text-xl sm:text-2xl font-black mt-1">Visi &amp; Misi Sekolah</h3>
                </div>

                <div class="bg-white/15 backdrop-blur-sm border border-white/25 rounded-2xl p-4">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-200 mb-1.5">Visi</div>
                    @if(!empty($setting?->visi))
                        <div class="text-sm sm:text-base italic leading-relaxed text-white">
                            {!! strip_tags($setting->visi) !== $setting->visi ? $setting->visi : e('"' . $setting->visi . '"') !!}
                        </div>
                    @else
                        <p class="text-sm italic text-white/80">Belum ada visi yang diisi.</p>
                    @endif
                </div>

                @if(!empty($setting?->misi))
                    <div>
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-200 mb-2">Misi</div>
                        @if(strip_tags($setting->misi) !== $setting->misi)
                            <div class="text-xs sm:text-sm text-white/90 leading-relaxed line-clamp-5">{!! $setting->misi !!}</div>
                        @else
                            @php
                                $misiLines = array_values(array_filter(array_map('trim', explode("\n", $setting->misi)), fn ($l) => $l !== ''));
                            @endphp
                            <ol class="list-decimal pl-5 space-y-1.5 text-xs sm:text-sm text-white/95">
                                @foreach(array_slice($misiLines, 0, 4) as $line)
                                    <li>{{ preg_replace('/^\d+[.)]\s*/', '', $line) }}</li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                @endif
            </div>

            <a href="{{ url('/profil') }}"
               class="mt-6 w-fit inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-brand-primary hover:bg-slate-100 text-xs font-extrabold shadow-sm transition-colors">
                <span>Selengkapnya di Halaman Profil</span>
                <i class="fas fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    </section>
    @endif

    {{-- PRESTASI UNGGULAN --}}
    @if($prestasis->count() > 0)
    <section id="prestasi" class="scroll-mt-28">
        <div class="flex items-end justify-between border-b-2 border-slate-900 pb-3 mb-6">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-amber-600">Hall of Fame</span>
                <h2 class="text-xl sm:text-2xl font-black text-slate-900">Prestasi Siswa &amp; Sekolah</h2>
            </div>
            <a href="{{ route('prestasi.all') }}" class="text-xs font-bold text-brand-primary hover:underline whitespace-nowrap">
                Semua Prestasi &rarr;
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($prestasis->take(4) as $item)
                <a href="{{ route('beranda.artikel', $item->slug) }}"
                   class="group bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-lg transition-all flex flex-col">
                    <div class="aspect-[4/3] bg-amber-50 overflow-hidden relative">
                        @if($item->thumbnail)
                            <img src="{{ asset('storage/' . $item->thumbnail) }}" alt="{{ $item->judul }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-white text-3xl">
                                <i class="fas fa-trophy"></i>
                            </div>
                        @endif
                        <span class="absolute bottom-2.5 left-2.5 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-500 text-white text-[10px] font-bold shadow">
                            <i class="fas fa-trophy text-[9px]"></i> Prestasi
                        </span>
                    </div>
                    <div class="p-4 flex-1 flex flex-col">
                        <h3 class="text-sm font-bold text-slate-900 group-hover:text-brand-primary line-clamp-2 leading-snug">
                            {{ $item->judul }}
                        </h3>
                        <span class="text-[11px] text-slate-400 mt-auto pt-2">
                            {{ ($item->published_at ?? $item->created_at)?->isoFormat('D MMM YYYY') }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- TENAGA PENDIDIK RINGKAS --}}
    @if($gurus->count() > 0)
    <section id="guru" class="scroll-mt-28">
        <div class="flex items-end justify-between border-b-2 border-slate-900 pb-3 mb-6">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-brand-primary">Sumber Daya</span>
                <h2 class="text-xl sm:text-2xl font-black text-slate-900">Tenaga Pendidik &amp; Kependidikan</h2>
            </div>
            <a href="{{ route('beranda.guru') }}" class="text-xs font-bold text-brand-primary hover:underline whitespace-nowrap">
                Direktori Lengkap &rarr;
            </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach($gurus->take(6) as $g)
                @php
                    $fotoGuru = $g->photo_path ? asset('storage/' . $g->photo_path) : null;
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3 text-center shadow-xs hover:shadow-md transition-all">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 mx-auto rounded-full overflow-hidden bg-slate-100 border-2 border-slate-100 mb-3">
                        @if($fotoGuru)
                            <img src="{{ $fotoGuru }}" alt="{{ $g->name }}" class="w-full h-full object-cover object-top">
                        @else
                            <div class="w-full h-full bg-brand-primary/10 text-brand-primary flex items-center justify-center font-black text-xl">
                                {{ substr($g->name ?? 'G', 0, 1) }}
                            </div>
                        @endif
                    </div>
                    <h4 class="text-xs font-bold text-slate-900 line-clamp-2 leading-snug">{{ $g->name }}</h4>
                    <p class="text-[10px] text-slate-500 mt-1 line-clamp-1">
                        {{ $g->jabatans->first()?->nama_jabatan ?? ($g->pengajarans->first()?->mataPelajaran?->nama_mapel ?? 'Pendidik') }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- GALERI FOTO --}}
    @include('beranda.sections.galeri')

</main>

{{-- ══════════════════ FOOTER ══════════════════ --}}
@include('beranda.sections.footer')

{{-- ══════════════════ PREVIEW BANNER (ADMIN ONLY) ══════════════════ --}}
@include('beranda.partials.preview-banner')

@include('beranda.partials.scripts')
</body>
</html>
