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

    // Poster sorotan untuk kolom kiri dashboard 3 kolom (prioritas: prestasi terbaru -> berita terbaru -> foto hero)
    $highlightItem = $prestasis->first() ?? $artikels->first();
    $highlightImg = $heroSrc;
    if (!empty($highlightItem?->thumbnail)) {
        $highlightImg = asset('storage/' . $highlightItem->thumbnail);
    }
@endphp
<body class="bg-white text-slate-800 antialiased overflow-x-hidden selection:bg-brand-primary-light selection:text-brand-primary-dark">

{{-- ══════════════════ NAVBAR ══════════════════ --}}
<x-public-dashboard.navbar :pengaturanSekolah="$sekolah" />

{{-- ══════════════════ HERO CERAH + FLOATING PILL SEARCH BAR ══════════════════ --}}
<section class="relative h-[440px] sm:h-[500px] lg:h-[540px] flex items-center justify-center pt-20 overflow-hidden bg-slate-100">
    {{-- Foto Fasad Sekolah Cerah Alami Tanpa Gelap Berlebihan --}}
    <img src="{{ $heroSrc }}" alt="{{ $sekolah?->school_name ?? 'Sekolah' }}"
         class="absolute inset-0 w-full h-full object-cover object-top">
    {{-- Vignette sangat lembut hanya di tepi atas & bawah agar pill pencarian & identitas tetap tajam --}}
    <div class="absolute inset-0 bg-gradient-to-b from-black/35 via-black/15 to-black/35 pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-3xl mx-auto px-4 sm:px-6 text-center">
        {{-- Identitas Sekolah Ringkas di Atas Search Bar --}}
        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/90 backdrop-blur-md text-slate-800 text-xs font-extrabold tracking-wide shadow-md mb-4">
            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
            <span>{{ $sekolah?->school_name ?? 'Portal Resmi Sekolah' }}</span>
        </div>

        {{-- Signature Centered Floating White Pill Search Bar (Gaya SMAN 1 Yogyakarta) --}}
        <form action="{{ route('berita.all') }}" method="GET"
              class="w-full max-w-2xl mx-auto bg-white/95 backdrop-blur-md rounded-full shadow-2xl p-1.5 sm:p-2 flex items-center gap-2 border border-white/80">
            <div class="pl-3.5 sm:pl-5 text-slate-400 shrink-0">
                <i class="fas fa-search text-sm"></i>
            </div>
            <input
                type="text"
                name="search"
                placeholder="Apa yang ingin Anda cari di {{ $sekolah?->school_name ?? 'website ini' }}?"
                aria-label="Cari berita atau informasi sekolah"
                class="flex-1 min-w-0 bg-transparent border-0 focus:ring-0 focus:outline-none text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 py-2"
            >
            <button type="submit"
                    class="px-5 sm:px-7 py-2.5 rounded-full bg-amber-400 hover:bg-amber-500 text-slate-900 text-xs sm:text-sm font-extrabold shadow-sm transition-colors shrink-0">
                Cari
            </button>
        </form>

        {{-- Tautan Cepat Ringkas di Bawah Search Pill --}}
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs">
            <a href="{{ url('/profil') }}"
               class="px-3.5 py-1.5 rounded-full bg-black/35 hover:bg-black/50 backdrop-blur-sm text-white font-semibold transition-colors">
                Profil Sekolah
            </a>
            <a href="{{ route('beranda.layanan.index') }}"
               class="px-3.5 py-1.5 rounded-full bg-black/35 hover:bg-black/50 backdrop-blur-sm text-white font-semibold transition-colors">
                Layanan Publik
            </a>
            <a href="{{ $portalUrl }}"
               class="px-3.5 py-1.5 rounded-full bg-brand-primary hover:bg-brand-primary-dark text-white font-bold shadow transition-colors">
                <i class="fas fa-user-shield mr-1 text-[11px]"></i>{{ $portalLabel }}
            </a>
        </div>
    </div>
</section>

{{-- ══════════════════ RUNNING TEXT FLUSH DI BAWAH HERO ══════════════════ --}}
@if(!empty($setting?->running_text))
    @include('beranda.partials.running-text', [
        'wrapperClass' => 'bg-brand-primary text-white py-2.5 shadow-sm',
    ])
@endif

{{-- ══════════════════ DASHBOARD 3 KOLOM TEPAT DI BAWAH HERO (SIGNATURE TRIO) ══════════════════ --}}
<section class="bg-white py-12 sm:py-14 border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-stretch">

            {{-- KOLOM 1 (KIRI): Poster / Sorotan Prestasi & Visual Utama --}}
            <div class="lg:col-span-4 flex flex-col">
                <div class="relative flex-1 min-h-[340px] rounded-xl overflow-hidden shadow-md border border-slate-200/80 group bg-slate-100">
                    <img src="{{ $highlightImg }}" alt="{{ $highlightItem?->judul ?? ($sekolah?->school_name ?? 'Sorotan') }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"></div>
                    <div class="absolute top-3.5 left-3.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400 text-slate-900 text-[11px] font-extrabold uppercase tracking-wider shadow">
                            <i class="fas fa-star text-[10px]"></i>
                            <span>{{ $prestasis->first() ? 'Sorotan Prestasi' : 'Sorotan Sekolah' }}</span>
                        </span>
                    </div>
                    <div class="absolute bottom-0 inset-x-0 p-5 text-white">
                        @if($highlightItem)
                            <div class="text-[11px] font-semibold text-amber-300 mb-1">
                                {{ ($highlightItem->published_at ?? $highlightItem->created_at)?->translatedFormat('d F Y') }}
                            </div>
                            <h3 class="text-base sm:text-lg font-bold leading-snug line-clamp-2">
                                <a href="{{ route('beranda.artikel', $highlightItem->slug) }}" class="hover:text-amber-300 transition-colors">
                                    {{ $highlightItem->judul }}
                                </a>
                            </h3>
                            <a href="{{ route('beranda.artikel', $highlightItem->slug) }}"
                               class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold text-amber-300 hover:text-white transition-colors">
                                <span>Baca Detail</span>
                                <i class="fas fa-arrow-right text-[10px]"></i>
                            </a>
                        @else
                            <h3 class="text-lg font-bold leading-snug">{{ $sekolah?->school_name ?? 'Portal Sekolah' }}</h3>
                            <p class="text-xs text-white/85 mt-1 line-clamp-2">
                                {{ $setting?->kutipan_kepsek ?: 'Pusat informasi resmi kegiatan, pengumuman, dan prestasi sekolah.' }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- KOLOM 2 (TENGAH): Kartu Pengumuman Ber-Header Warna Brand --}}
            <div class="lg:col-span-4 flex flex-col">
                <div class="flex-1 bg-white rounded-xl shadow-md border border-slate-200/80 overflow-hidden flex flex-col">
                    <div class="px-5 py-3.5 text-white flex items-center justify-between"
                         style="background-color: var(--color-brand-primary, #002147);">
                        <h2 class="text-sm font-extrabold uppercase tracking-wider flex items-center gap-2">
                            <i class="fas fa-bullhorn text-amber-300"></i>
                            <span>Pengumuman</span>
                        </h2>
                        <span class="text-[10px] font-bold uppercase tracking-wider bg-white/15 px-2 py-0.5 rounded">Resmi</span>
                    </div>

                    <div class="flex-1 divide-y divide-slate-100">
                        @forelse($pengumumans->take(4) as $item)
                            <a href="{{ route('beranda.artikel', $item->slug) }}"
                               class="group flex items-center gap-3.5 p-3.5 hover:bg-slate-50 transition-colors">
                                <div class="w-14 h-14 rounded-lg overflow-hidden bg-slate-100 shrink-0 border border-slate-200/70">
                                    @if(!empty($item->thumbnail))
                                        <img src="{{ asset('storage/' . $item->thumbnail) }}" alt="{{ $item->judul }}"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center bg-brand-primary/10 text-brand-primary">
                                            <i class="fas fa-file-alt text-lg"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-xs sm:text-[13px] font-bold text-slate-900 group-hover:text-brand-primary uppercase leading-snug line-clamp-2 transition-colors">
                                        {{ $item->judul }}
                                    </h3>
                                    <span class="text-[11px] text-slate-400 mt-1 block">
                                        {{ ($item->published_at ?? $item->created_at)?->translatedFormat('d M Y') }}
                                    </span>
                                </div>
                            </a>
                        @empty
                            <div class="p-8 text-center text-xs text-slate-400 italic">
                                Belum ada pengumuman terbaru saat ini.
                            </div>
                        @endforelse
                    </div>

                    <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 text-right">
                        <a href="{{ route('pengumuman.all') }}"
                           class="text-xs font-extrabold uppercase tracking-wider text-brand-primary hover:underline">
                            Selengkapnya &raquo;
                        </a>
                    </div>
                </div>
            </div>

            {{-- KOLOM 3 (KANAN): Sambutan Kepala Sekolah & Arah Visi --}}
            <div id="tentang" class="lg:col-span-4 flex flex-col">
                <div class="flex-1 bg-white rounded-xl shadow-md border border-slate-200/80 p-5 sm:p-6 flex flex-col" x-data="{ expanded: false }">
                    <div class="mb-4">
                        <h2 class="text-base sm:text-lg font-extrabold text-brand-primary tracking-tight">
                            Sambutan Kepala Sekolah
                        </h2>
                        <div class="mt-1.5 flex items-center gap-1">
                            <span class="w-8 h-0.5 bg-amber-400 rounded-full"></span>
                            <span class="w-3 h-0.5 bg-amber-400 rounded-full"></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 pb-4 mb-4 border-b border-slate-100">
                        @if(!empty($setting?->foto_kepsek))
                            <img src="{{ asset('storage/' . $setting->foto_kepsek) }}" alt="Kepala Sekolah"
                                 class="w-16 h-16 rounded-xl object-cover border-2 border-brand-primary/20 shrink-0"
                                 style="object-position: center {{ $setting->posisi_foto_kepsek ?? 'top' }};">
                        @else
                            <div class="w-16 h-16 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center text-2xl shrink-0">
                                <i class="fas fa-user-tie"></i>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900 leading-snug">
                                {{ $sekolah?->principal_name ?? 'Kepala Sekolah' }}
                            </h3>
                            <p class="text-[11px] font-semibold text-slate-500 mt-0.5 truncate">
                                Kepala {{ $sekolah?->school_name ?? 'Sekolah' }}
                            </p>
                        </div>
                    </div>

                    <div class="relative flex-1">
                        <div class="prose prose-slate max-w-none text-xs sm:text-[13px] text-slate-600 leading-relaxed overflow-hidden transition-all duration-500"
                             :style="expanded ? 'max-height: 3000px' : 'max-height: 155px'">
                            @if(!empty($setting?->sambutan_kepsek))
                                {!! $setting->sambutan_kepsek !!}
                            @else
                                <p class="italic text-slate-400">Sambutan Kepala Sekolah belum ditambahkan.</p>
                            @endif
                        </div>
                        <div x-show="!expanded" x-cloak class="absolute bottom-0 inset-x-0 h-10 bg-gradient-to-t from-white to-transparent pointer-events-none"></div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <button @click="expanded = !expanded" class="text-xs font-bold text-brand-primary hover:underline inline-flex items-center gap-1">
                            <span x-text="expanded ? 'Tutup' : 'Baca Selengkapnya'">Baca Selengkapnya</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="expanded ? 'rotate-180' : ''"></i>
                        </button>
                        <a href="{{ url('/profil') }}" class="text-xs font-bold text-slate-500 hover:text-brand-primary transition-colors">
                            Visi &amp; Misi &rarr;
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- ══════════════════ PITA BERITA TERBARU (SIGNATURE BRAND BAND + DATE BADGE) ══════════════════ --}}
<section class="py-14 sm:py-16 text-white"
         style="background: linear-gradient(135deg, var(--color-brand-primary, #002147) 0%, var(--color-brand-secondary, #0c4a6e) 100%);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-10">
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">Berita Terbaru</h2>
            <div class="mt-2.5 flex items-center justify-center gap-1.5">
                <span class="w-10 h-0.5 bg-amber-400 rounded-full"></span>
                <span class="w-3.5 h-0.5 bg-amber-400 rounded-full"></span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @forelse($artikels->take(3) as $artikel)
                @php
                    $pubDate = $artikel->published_at ?? $artikel->created_at;
                @endphp
                <article class="group bg-white text-slate-800 rounded-xl overflow-hidden shadow-lg flex flex-col">
                    <a href="{{ route('beranda.artikel', $artikel->slug) }}" class="relative block aspect-[4/3] bg-slate-100 overflow-hidden">
                        @if(!empty($artikel->thumbnail))
                            <img src="{{ asset('storage/' . $artikel->thumbnail) }}" alt="{{ $artikel->judul }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-slate-300">
                                <i class="fas fa-newspaper text-4xl"></i>
                            </div>
                        @endif
                        {{-- Signature Bottom-Left Date Badge (Angka Hari Emas + Bulan/Tahun Putih) --}}
                        @if($pubDate)
                            <div class="absolute bottom-3 left-3 px-3 py-1.5 rounded-md text-center shadow-md backdrop-blur-sm"
                                 style="background-color: color-mix(in srgb, var(--color-brand-primary, #002147) 90%, transparent);">
                                <div class="text-xl font-black text-amber-400 leading-none tabular-nums">{{ $pubDate->format('d') }}</div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-white mt-0.5">{{ $pubDate->translatedFormat('M Y') }}</div>
                            </div>
                        @endif
                    </a>
                    <div class="p-5 flex-1 flex flex-col">
                        <h3 class="text-base font-extrabold text-slate-900 group-hover:text-brand-primary leading-snug line-clamp-2 transition-colors">
                            <a href="{{ route('beranda.artikel', $artikel->slug) }}">{{ $artikel->judul }}</a>
                        </h3>
                        <p class="mt-2.5 text-xs text-slate-500 leading-relaxed line-clamp-2 flex-1">
                            {{ \Illuminate\Support\Str::limit(strip_tags($artikel->konten ?? ''), 105) }}
                        </p>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <a href="{{ route('beranda.artikel', $artikel->slug) }}"
                               class="font-extrabold text-brand-primary hover:underline">
                                Read More &raquo;
                            </a>
                            <span class="text-[11px] text-slate-400 font-semibold">Berita Sekolah</span>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full py-10 text-center rounded-xl bg-white/10 border border-white/20 text-sm text-white/80">
                    Belum ada berita terbaru yang dipublikasikan.
                </div>
            @endforelse
        </div>

        <div class="mt-9 text-center">
            <a href="{{ route('berita.all') }}"
               class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-amber-400 hover:bg-amber-500 text-slate-900 text-xs font-extrabold uppercase tracking-wider shadow-md transition-colors">
                <span>Tampilkan Semua Berita</span>
                <i class="fas fa-arrow-right text-[11px]"></i>
            </a>
        </div>
    </div>
</section>

{{-- ══════════════════ BAGIAN BAWAH KONSISTEN (STATISTIK, PRESTASI, FASILITAS, GURU, GALERI) ══════════════════ --}}
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-14">
    @include('beranda.sections.statistik')
    @include('beranda.sections.prestasi')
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
