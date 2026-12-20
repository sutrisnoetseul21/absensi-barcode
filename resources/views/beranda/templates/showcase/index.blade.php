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

    $ytId = null;
    if (!empty($setting?->link_youtube)) {
        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $setting->link_youtube, $ytMatch);
        $ytId = $ytMatch[1] ?? null;
    }

    $showcaseStats = collect();
    if (isset($webStats) && $webStats->count() > 0) {
        $showcaseStats = $webStats->take(4)->map(fn ($s) => [
            'icon'  => $s->icon ?: 'fas fa-chart-bar',
            'value' => $s->value,
            'label' => $s->label,
        ]);
    } elseif (is_array($stats ?? null)) {
        $showcaseStats = collect([
            ['icon' => 'fas fa-user-graduate', 'value' => $stats['total_siswa'] ?? 0, 'label' => 'Siswa Aktif'],
            ['icon' => 'fas fa-chalkboard-teacher', 'value' => $stats['total_guru'] ?? 0, 'label' => 'Guru & Staf'],
            ['icon' => 'fas fa-door-open', 'value' => $stats['total_kelas'] ?? 0, 'label' => 'Kelas Aktif'],
            ['icon' => 'fas fa-trophy', 'value' => $prestasis->count(), 'label' => 'Prestasi'],
        ]);
    }
@endphp
<body class="bg-slate-50 text-slate-800 antialiased overflow-x-hidden selection:bg-brand-primary-light selection:text-brand-primary-dark">

{{-- ══════════════════ NAVBAR ══════════════════ --}}
<x-public-dashboard.navbar :pengaturanSekolah="$sekolah" />

{{-- ══════════════════ FULL-BLEED CINEMATIC HERO ══════════════════ --}}
<section class="relative min-h-[78vh] flex items-center pt-24 pb-16 overflow-hidden bg-brand-primary-dark">
    <img src="{{ $heroSrc }}" alt="{{ $sekolah?->school_name ?? 'Sekolah' }}"
         class="absolute inset-0 w-full h-full object-cover object-top">
    <div class="absolute inset-0 bg-gradient-to-r from-black/65 via-black/35 to-transparent"></div>
    <div class="absolute inset-0 opacity-30 pointer-events-none"
         style="background: linear-gradient(135deg, var(--color-brand-primary, #0284c7), transparent 65%);"></div>
    <div class="absolute -bottom-24 -right-24 w-96 h-96 rounded-full bg-brand-primary/25 blur-3xl pointer-events-none"></div>
    <div class="absolute top-1/4 -left-24 w-80 h-80 rounded-full bg-brand-secondary/20 blur-3xl pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/15 border border-white/25 backdrop-blur-md text-white text-xs font-bold mb-6 shadow-lg">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Portal Resmi &bull; {{ $sekolah?->school_name ?? 'Portal Pendidikan' }}</span>
            </span>

            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black text-white leading-[1.08] tracking-tight">
                {{ $sekolah?->school_name ?? 'Portal Pendidikan' }}
            </h1>

            <p class="mt-5 text-sm sm:text-lg text-slate-200 max-w-2xl leading-relaxed">
                {{ $setting?->kutipan_kepsek ?: 'Ruang tumbuh kreatif, berprestasi, dan berkarakter dengan dukungan ekosistem pendidikan digital modern.' }}
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3.5">
                <a href="{{ url('/profil') }}"
                   class="px-7 py-3.5 rounded-full bg-brand-primary hover:bg-brand-primary-dark text-white text-sm font-extrabold shadow-xl transition-transform hover:-translate-y-0.5 inline-flex items-center gap-2">
                    <span>Jelajahi Profil</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
                <a href="#galeri"
                   class="px-7 py-3.5 rounded-full bg-white/15 hover:bg-white hover:text-slate-900 border border-white/30 text-white text-sm font-bold backdrop-blur-md transition-all inline-flex items-center gap-2">
                    <i class="fas fa-images text-xs"></i>
                    <span>Galeri Kegiatan</span>
                </a>
                <a href="{{ $portalUrl }}"
                   class="px-6 py-3.5 rounded-full bg-slate-900/60 hover:bg-slate-900 border border-white/20 text-white text-sm font-bold backdrop-blur-md transition-all inline-flex items-center gap-2">
                    <span>{{ $portalLabel }}</span>
                </a>
            </div>
        </div>
    </div>
</section>

{{-- ══════════════════ RUNNING TEXT BAR (DI BAWAH HERO) ══════════════════ --}}
@include('beranda.partials.running-text', [
    'wrapperClass' => 'bg-brand-primary text-white py-3 border-y border-brand-primary-dark',
])

{{-- ══════════════════ MAIN CONTENT ══════════════════ --}}
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-16">

    {{-- BENTO GRID UNGGULAN (12 KOLOM ASIMETRIS) --}}
    <section id="tentang" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            {{-- Bento Besar (7 col): Profil & Visi-Misi --}}
            <div id="visi-misi" class="lg:col-span-7 bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm flex flex-col justify-between">
                <div class="space-y-5">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-brand-primary/10 text-brand-primary text-[11px] font-extrabold uppercase tracking-wider">
                            Profil &amp; Arah Sekolah
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-3 leading-tight">
                            {{ $sekolah?->school_name ?? 'Sekolah' }}
                        </h2>
                    </div>

                    @if(!empty($setting?->profil_singkat))
                        <div class="text-xs sm:text-sm text-slate-600 leading-relaxed line-clamp-4">
                            {!! strip_tags($setting->profil_singkat) !== $setting->profil_singkat ? $setting->profil_singkat : nl2br(e($setting->profil_singkat)) !!}
                        </div>
                    @endif

                    <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-4 sm:p-5">
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-brand-primary mb-1.5">Visi</div>
                        @if(!empty($setting?->visi))
                            <div class="text-sm sm:text-base font-bold text-slate-800 leading-relaxed">
                                {!! strip_tags($setting->visi) !== $setting->visi ? $setting->visi : e('"' . $setting->visi . '"') !!}
                            </div>
                        @else
                            <p class="text-sm italic text-slate-400">Belum ada visi yang diisi.</p>
                        @endif
                    </div>

                    @if(!empty($setting?->misi))
                        <div>
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-2">Misi</div>
                            @if(strip_tags($setting->misi) !== $setting->misi)
                                <div class="text-xs sm:text-sm text-slate-600 leading-relaxed line-clamp-4">{!! $setting->misi !!}</div>
                            @else
                                @php
                                    $misiLines = array_values(array_filter(array_map('trim', explode("\n", $setting->misi)), fn ($l) => $l !== ''));
                                @endphp
                                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs sm:text-sm text-slate-600">
                                    @foreach(array_slice($misiLines, 0, 4) as $line)
                                        <li class="flex items-start gap-2 bg-slate-50 rounded-xl px-3 py-2 border border-slate-100">
                                            <i class="fas fa-check-circle text-brand-primary mt-0.5 shrink-0"></i>
                                            <span class="line-clamp-2">{{ preg_replace('/^\d+[.)]\s*/', '', $line) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </div>

                <a href="{{ url('/profil') }}"
                   class="mt-6 w-fit inline-flex items-center gap-2 text-xs sm:text-sm font-extrabold text-brand-primary hover:gap-3 transition-all">
                    <span>Lihat Profil Lengkap</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>

            {{-- Bento Sedang (5 col): Sambutan Kepala Sekolah --}}
            <div class="lg:col-span-5 bg-white text-slate-800 rounded-3xl border border-slate-200/80 border-t-4 border-t-brand-primary p-6 sm:p-8 shadow-sm flex flex-col justify-between relative overflow-hidden" x-data="{ expanded: false }">
                <div class="relative z-10">
                    <div class="flex items-center gap-4 mb-5">
                        @if(!empty($setting?->foto_kepsek))
                            <img src="{{ asset('storage/' . $setting->foto_kepsek) }}" alt="Kepala Sekolah"
                                 class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border-2 border-brand-primary/20 shrink-0 shadow-sm"
                                 style="object-position: center {{ $setting->posisi_foto_kepsek ?? 'top' }};">
                        @else
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-brand-primary/10 border border-brand-primary/20 text-brand-primary flex items-center justify-center text-2xl shrink-0">
                                <i class="fas fa-user-tie"></i>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-primary">Sambutan Kepala Sekolah</span>
                            <h3 class="text-lg font-extrabold text-slate-900 leading-snug truncate">
                                {{ $sekolah?->principal_name ?? 'Kepala Sekolah' }}
                            </h3>
                        </div>
                    </div>

                    <div class="relative">
                        <div class="text-xs sm:text-sm text-slate-600 leading-relaxed overflow-hidden transition-all duration-500"
                             :style="expanded ? 'max-height: 4000px' : 'max-height: 170px'">
                            @if(!empty($setting?->sambutan_kepsek))
                                {!! $setting->sambutan_kepsek !!}
                            @else
                                <p class="italic text-slate-400">Sambutan Kepala Sekolah belum ditambahkan.</p>
                            @endif
                        </div>
                        <div x-show="!expanded" x-cloak class="absolute bottom-0 left-0 right-0 h-12 bg-gradient-to-t from-white to-transparent pointer-events-none"></div>
                    </div>
                </div>

                <button @click="expanded = !expanded" class="relative z-10 mt-5 w-fit text-xs font-extrabold text-brand-primary hover:underline inline-flex items-center gap-1.5">
                    <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Baca Selengkapnya'">Baca Selengkapnya</span>
                    <i class="fas fa-chevron-down text-[10px] transition-transform" :class="expanded ? 'rotate-180' : ''"></i>
                </button>
            </div>
        </div>

        {{-- Bento Row 2: Statistik Gradient (4) + Akses Cepat (4) + YouTube (4) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            {{-- Statistik --}}
            <div class="lg:col-span-4 rounded-3xl p-6 text-white shadow-lg flex flex-col justify-between relative overflow-hidden"
                 style="background: linear-gradient(135deg, var(--color-brand-primary, #059669), color-mix(in srgb, var(--color-brand-primary, #059669) 62%, #0f172a))">
                <div class="absolute -right-10 -bottom-10 w-36 h-36 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
                <div class="relative z-10">
                    <h3 class="text-xs font-extrabold uppercase tracking-widest text-white/75 mb-4">Statistik Sekolah</h3>
                    <div class="grid grid-cols-2 gap-3">
                        @forelse($showcaseStats as $st)
                            <div class="rounded-2xl bg-white/10 backdrop-blur-sm border border-white/15 p-3.5">
                                <div class="text-xl sm:text-2xl font-black tabular-nums leading-none">{{ $st['value'] }}</div>
                                <div class="text-[11px] font-semibold text-white/75 mt-1.5 truncate">{{ $st['label'] }}</div>
                            </div>
                        @empty
                            <p class="col-span-2 text-xs text-white/70 italic">Data statistik sedang disiapkan.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Akses Cepat --}}
            <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm flex flex-col justify-between">
                <h3 class="text-xs font-extrabold uppercase tracking-widest text-slate-500 mb-4">Akses Cepat</h3>
                <div class="grid grid-cols-2 gap-3 flex-1">
                    @forelse($quickLinks as $link)
                        <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer"
                           class="group rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-100 p-3 flex flex-col items-center justify-center text-center transition-all">
                            <div class="w-10 h-10 rounded-xl {{ $link->color_class }} text-white flex items-center justify-center text-sm mb-2 group-hover:scale-110 transition-transform">
                                <i class="{{ $link->icon }}"></i>
                            </div>
                            <span class="text-[11px] font-bold text-slate-700 leading-tight">{{ $link->title }}</span>
                        </a>
                    @empty
                        <div class="col-span-2 flex items-center justify-center text-xs text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200 py-8">
                            Belum ada akses cepat
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Video YouTube --}}
            <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200/80 p-3 shadow-sm flex flex-col">
                @if($ytId)
                    <div class="flex-1 min-h-[200px] rounded-2xl overflow-hidden bg-slate-900">
                        <iframe class="w-full h-full min-h-[200px]"
                                src="https://www.youtube.com/embed/{{ $ytId }}"
                                title="Video Profil Sekolah"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen></iframe>
                    </div>
                @else
                    <div class="flex-1 min-h-[200px] rounded-2xl bg-slate-100 border border-dashed border-slate-200 flex flex-col items-center justify-center text-slate-400 text-xs">
                        <i class="fab fa-youtube text-4xl text-red-300 mb-2"></i>
                        <span class="font-bold">Video Profil</span>
                        <span class="mt-0.5">Belum diatur di Pengaturan Web</span>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- GALERI VISUAL BESAR --}}
    @if($galeris->count() > 0)
    @php
        $showcaseGaleriItems = $galeris->map(fn ($g) => [
            'id'    => (string) $g->id,
            'judul' => $g->judul ?: 'Foto Kegiatan',
            'src'   => asset('storage/' . $g->foto_path),
        ])->values();
    @endphp
    <section id="galeri" class="scroll-mt-28"
        x-data="{
            items: @js($showcaseGaleriItems),
            page: 1,
            perPage: 6,
            lightbox: null,
            get totalPages() {
                return Math.max(1, Math.ceil(this.items.length / this.perPage));
            },
            get pagedItems() {
                const start = (this.page - 1) * this.perPage;
                return this.items.slice(start, start + this.perPage);
            },
            get startItem() {
                return this.items.length ? (this.page - 1) * this.perPage + 1 : 0;
            },
            get endItem() {
                return Math.min(this.page * this.perPage, this.items.length);
            },
            get visiblePages() {
                const total = this.totalPages;
                const current = this.page;
                if (total <= 5) {
                    return Array.from({ length: total }, (_, i) => i + 1);
                }
                const pages = [1];
                const start = Math.max(2, current - 1);
                const end = Math.min(total - 1, current + 1);
                if (start > 2) pages.push('...');
                for (let i = start; i <= end; i++) pages.push(i);
                if (end < total - 1) pages.push('...');
                pages.push(total);
                return pages;
            },
            init() {
                this.initLightbox();
            },
            goTo(nextPage) {
                const target = Math.min(Math.max(1, nextPage), this.totalPages);
                if (target === this.page) return;
                this.page = target;
                this.$nextTick(() => {
                    this.initLightbox();
                    const rect = this.$el.getBoundingClientRect();
                    if (rect.top < 0) {
                        this.$el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            },
            initLightbox() {
                if (typeof GLightbox === 'undefined') return;
                if (this.lightbox && typeof this.lightbox.destroy === 'function') {
                    this.lightbox.destroy();
                }
                this.lightbox = GLightbox({
                    selector: '#galeri .glightbox-galeri',
                    touchNavigation: true,
                    loop: true,
                    zoomable: true,
                    openEffect: 'zoom',
                    closeEffect: 'zoom',
                });
            }
        }">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-[0.2em] text-brand-primary">Momen &amp; Dokumentasi</span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">Galeri Kegiatan</h2>
            </div>
            <a href="{{ route('galeri.all') }}" class="text-xs font-bold text-brand-primary hover:underline whitespace-nowrap">
                Lihat Semua Galeri &rarr;
            </a>
        </div>

        {{-- Masonry Grid 6 Foto per Halaman (menjaga rasio asli: potret, kotak, maupun landscape) --}}
        <div class="columns-1 sm:columns-2 lg:columns-3 gap-5">
            <template x-for="g in pagedItems" :key="g.id">
                <a :href="g.src"
                   class="glightbox-galeri group relative block break-inside-avoid mb-5 rounded-3xl overflow-hidden bg-slate-200 shadow-sm hover:shadow-xl transition-all"
                   :data-title="g.judul">
                    <img :src="g.src"
                         :alt="g.judul"
                         loading="lazy"
                         x-on:error="$el.parentElement.style.display='none'"
                         class="w-full h-auto block transition-transform duration-700 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/10 to-transparent opacity-85 group-hover:opacity-100 transition-opacity flex items-end p-5">
                        <h3 class="text-white font-bold text-sm sm:text-base line-clamp-2" x-text="g.judul"></h3>
                    </div>
                </a>
            </template>
        </div>

        {{-- Navigasi Pagination di Dalam Beranda --}}
        <div x-show="totalPages > 1" x-cloak class="mt-8 flex flex-col items-center gap-3">
            <nav aria-label="Navigasi galeri kegiatan" class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2">
                <button type="button"
                        @click="goTo(page - 1)"
                        :disabled="page === 1"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:border-brand-primary hover:text-brand-primary disabled:opacity-40 disabled:cursor-not-allowed shadow-sm transition-all">
                    <i class="fas fa-chevron-left text-[10px]"></i>
                    <span>Sebelumnya</span>
                </button>

                <template x-for="(p, idx) in visiblePages" :key="`${p}-${idx}`">
                    <span class="inline-flex">
                        <span x-show="p === '...'" class="px-2 py-2 text-xs font-bold text-slate-400 select-none">...</span>
                        <button type="button"
                                x-show="p !== '...'"
                                @click="goTo(p)"
                                :class="page === p
                                    ? 'bg-brand-primary border-brand-primary text-white shadow-md'
                                    : 'bg-white border-slate-200 text-slate-700 hover:border-brand-primary hover:text-brand-primary'"
                                class="min-w-[36px] h-9 px-2.5 rounded-xl border text-xs font-bold transition-all"
                                x-text="p"></button>
                    </span>
                </template>

                <button type="button"
                        @click="goTo(page + 1)"
                        :disabled="page === totalPages"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:border-brand-primary hover:text-brand-primary disabled:opacity-40 disabled:cursor-not-allowed shadow-sm transition-all">
                    <span>Berikutnya</span>
                    <i class="fas fa-chevron-right text-[10px]"></i>
                </button>
            </nav>

            <p class="text-xs text-slate-500">
                Menampilkan <span class="font-bold text-slate-700" x-text="`${startItem}–${endItem}`"></span> dari <span class="font-bold text-slate-700" x-text="items.length"></span> foto
            </p>
        </div>
    </section>
    @endif

    {{-- PRESTASI VISUAL --}}
    @if($prestasis->count() > 0)
    <section id="prestasi" class="scroll-mt-28">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-[0.2em] text-amber-600">Hall of Fame</span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">Prestasi Terbaru</h2>
            </div>
            <a href="{{ route('prestasi.all') }}" class="text-xs font-bold text-brand-primary hover:underline whitespace-nowrap">
                Semua Prestasi &rarr;
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($prestasis->take(4) as $item)
                <a href="{{ route('beranda.artikel', $item->slug) }}"
                   class="group bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-xl transition-all flex flex-col">
                    <div class="aspect-[4/3] bg-amber-50 overflow-hidden relative">
                        @if($item->thumbnail)
                            <img src="{{ asset('storage/' . $item->thumbnail) }}" alt="{{ $item->judul }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center text-white text-3xl">
                                <i class="fas fa-trophy"></i>
                            </div>
                        @endif
                    </div>
                    <div class="p-5 flex-1 flex flex-col">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-600">
                            <i class="fas fa-trophy mr-1"></i> Prestasi
                        </span>
                        <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-brand-primary line-clamp-2 mt-1.5 leading-snug">
                            {{ $item->judul }}
                        </h3>
                        <span class="text-[11px] text-slate-400 mt-auto pt-3">
                            {{ ($item->published_at ?? $item->created_at)?->isoFormat('D MMM YYYY') }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- BERITA & PENGUMUMAN MODERN --}}
    <section id="berita" class="scroll-mt-28">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-[0.2em] text-brand-primary">Kabar Sekolah</span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">Berita &amp; Pengumuman</h2>
            </div>
            <div class="flex items-center gap-4 text-xs font-bold">
                <a href="{{ route('berita.all') }}" class="text-brand-primary hover:underline">Berita &rarr;</a>
                <a href="{{ route('pengumuman.all') }}" class="text-slate-600 hover:text-brand-primary hover:underline">Pengumuman &rarr;</a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-5">
                @forelse($artikels->take(4) as $a)
                    <a href="{{ route('beranda.artikel', $a->slug) }}"
                       class="group bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-xl transition-all flex flex-col">
                        <div class="aspect-[16/10] bg-slate-100 overflow-hidden">
                            @if($a->thumbnail)
                                <img src="{{ asset('storage/' . $a->thumbnail) }}" alt="{{ $a->judul }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-slate-300">
                                    <i class="fas fa-newspaper text-3xl"></i>
                                </div>
                            @endif
                        </div>
                        <div class="p-5 flex-1 flex flex-col">
                            <span class="text-[11px] font-bold text-brand-primary uppercase tracking-wider">
                                {{ ($a->published_at ?? $a->created_at)?->isoFormat('D MMM YYYY') }}
                            </span>
                            <h3 class="text-base font-extrabold text-slate-900 group-hover:text-brand-primary mt-1.5 line-clamp-2 leading-snug">
                                {{ $a->judul }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-2 line-clamp-2 flex-1">
                                {{ Str::limit(strip_tags($a->konten), 100) }}
                            </p>
                        </div>
                    </a>
                @empty
                    <div class="sm:col-span-2 bg-white rounded-3xl border border-dashed border-slate-300 py-14 text-center text-slate-400">
                        <i class="fas fa-newspaper text-3xl mb-2 opacity-40 block"></i>
                        Belum ada berita dipublikasikan.
                    </div>
                @endforelse
            </div>

            <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs space-y-3">
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100">
                    Pengumuman Terbaru
                </h3>
                @forelse($pengumumans->take(4) as $p)
                    <a href="{{ route('beranda.artikel', $p->slug) }}"
                       class="group flex items-start gap-3 p-2.5 rounded-2xl hover:bg-slate-50 transition-colors">
                        <div class="w-12 h-12 rounded-2xl bg-brand-primary/10 text-brand-primary flex flex-col items-center justify-center shrink-0">
                            <span class="text-sm font-black leading-none">{{ ($p->published_at ?? $p->created_at)?->format('d') }}</span>
                            <span class="text-[9px] font-bold uppercase">{{ ($p->published_at ?? $p->created_at)?->isoFormat('MMM') }}</span>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-slate-800 group-hover:text-brand-primary line-clamp-2 leading-snug">
                                {{ $p->judul }}
                            </h4>
                            <p class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">{{ Str::limit(strip_tags($p->konten), 50) }}</p>
                        </div>
                    </a>
                @empty
                    <p class="text-xs text-slate-400 italic py-6 text-center">Belum ada pengumuman saat ini.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- FASILITAS & TENAGA PENDIDIK --}}
    @include('beranda.sections.fasilitas')
    @include('beranda.sections.guru')

</main>

{{-- ══════════════════ FOOTER ══════════════════ --}}
@include('beranda.sections.footer')

{{-- ══════════════════ PREVIEW BANNER (ADMIN ONLY) ══════════════════ --}}
@include('beranda.partials.preview-banner')

@include('beranda.partials.scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof GLightbox !== 'undefined') {
            GLightbox({ touchNavigation: true, loop: true, zoomable: true, openEffect: 'zoom', closeEffect: 'zoom' });
        }
    });
</script>
</body>
</html>
