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

    $corpStats = collect();
    if (isset($webStats) && $webStats->count() > 0) {
        $corpStats = $webStats->take(4)->map(fn ($s) => [
            'icon'  => $s->icon ?: 'fas fa-chart-bar',
            'value' => $s->value,
            'label' => $s->label,
        ]);
    } elseif (is_array($stats ?? null)) {
        $corpStats = collect([
            ['icon' => 'fas fa-user-graduate', 'value' => $stats['total_siswa'] ?? 0, 'label' => 'Peserta Didik'],
            ['icon' => 'fas fa-chalkboard-teacher', 'value' => $stats['total_guru'] ?? 0, 'label' => 'Tenaga Pendidik'],
            ['icon' => 'fas fa-door-open', 'value' => $stats['total_kelas'] ?? 0, 'label' => 'Rombongan Belajar'],
            ['icon' => 'fas fa-trophy', 'value' => $prestasis->count(), 'label' => 'Prestasi Terbaru'],
        ]);
    }
@endphp
<body class="bg-slate-50 text-slate-800 antialiased overflow-x-hidden selection:bg-brand-primary-light selection:text-brand-primary-dark">

{{-- ══════════════════ NAVBAR ══════════════════ --}}
<x-public-dashboard.navbar :pengaturanSekolah="$sekolah" />

{{-- ══════════════════ HERO FORMAL & CERAH ══════════════════ --}}
<section class="relative min-h-[64vh] flex items-center pt-24 pb-20 overflow-hidden bg-brand-primary-dark">
    <img src="{{ $heroSrc }}" alt="{{ $sekolah?->school_name ?? 'Sekolah' }}"
         class="absolute inset-0 w-full h-full object-cover object-top">
    <div class="absolute inset-0 bg-gradient-to-b from-black/50 via-black/35 to-black/55"></div>
    <div class="absolute inset-0 opacity-35 pointer-events-none"
         style="background: linear-gradient(135deg, var(--color-brand-primary, #0284c7), var(--color-brand-secondary, #0369a1));"></div>
    <div class="absolute bottom-0 inset-x-0 h-1 bg-gradient-to-r from-brand-primary via-amber-400 to-brand-secondary"></div>

    <div class="relative z-10 w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/15 border border-white/25 backdrop-blur-md text-amber-200 text-[11px] font-bold uppercase tracking-[0.2em] mb-6 shadow-sm">
            <i class="fas fa-landmark text-[10px]"></i>
            <span>Website Resmi Instansi Pendidikan</span>
        </div>

        <h1 class="text-3xl sm:text-5xl lg:text-6xl font-serif font-bold text-white tracking-tight leading-tight drop-shadow-md">
            {{ $sekolah?->school_name ?? 'Portal Pendidikan' }}
        </h1>

        <p class="mt-4 text-sm sm:text-base lg:text-lg text-white/95 max-w-2xl mx-auto leading-relaxed drop-shadow-sm">
            {{ $setting?->kutipan_kepsek ?: 'Menyelenggarakan pendidikan berkualitas, berintegritas, dan berdaya saing untuk membentuk generasi unggul dan berkarakter.' }}
        </p>

        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3.5">
            <a href="{{ url('/profil') }}"
               class="w-full sm:w-auto px-7 py-3 rounded-xl bg-brand-primary hover:bg-brand-primary-dark text-white text-sm font-bold shadow-lg transition-all inline-flex items-center justify-center gap-2">
                <span>Profil &amp; Visi Misi</span>
                <i class="fas fa-arrow-right text-xs"></i>
            </a>
            <a href="{{ $portalUrl }}"
               class="w-full sm:w-auto px-7 py-3 rounded-xl bg-white/15 hover:bg-white hover:text-slate-900 border border-white/40 text-white text-sm font-bold backdrop-blur-md transition-all inline-flex items-center justify-center gap-2">
                <i class="fas fa-user-shield text-xs"></i>
                <span>{{ $portalLabel }}</span>
            </a>
        </div>
    </div>
</section>

{{-- ══════════════════ FLOATING STAT BAR ══════════════════ --}}
@if($corpStats->count() > 0)
<div class="relative z-20 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 -mt-10">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200/80 grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 overflow-hidden">
        @foreach($corpStats as $st)
            <div class="p-5 sm:p-6 text-center hover:bg-slate-50/70 transition-colors">
                <div class="w-10 h-10 mx-auto rounded-xl bg-brand-primary/10 text-brand-primary flex items-center justify-center text-lg mb-2.5">
                    <i class="{{ $st['icon'] }}"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums leading-none">{{ $st['value'] }}</div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mt-1.5">{{ $st['label'] }}</div>
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- ══════════════════ RUNNING TEXT BAR (SEJAJAR KARTU STAT) ══════════════════ --}}
@if(!empty($setting?->running_text))
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-5">
    <div class="rounded-2xl overflow-hidden shadow-md border border-brand-primary-dark/20">
        @include('beranda.partials.running-text', [
            'wrapperClass' => 'bg-brand-primary text-white py-3',
        ])
    </div>
</div>
@endif

{{-- ══════════════════ MAIN CONTENT ══════════════════ --}}
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-16">

    {{-- BLOK PIMPINAN & VISI-MISI SEJAJAR (2 KOLOM) --}}
    <section id="tentang" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
        {{-- Kiri: Sambutan Kepala Sekolah Formal --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col" x-data="{ expanded: false }">
            <div class="px-6 py-4 text-white flex items-center justify-between"
                 style="background: linear-gradient(135deg, var(--color-brand-primary, #0284c7), var(--color-brand-secondary, #0369a1));">
                <span class="text-xs font-bold uppercase tracking-widest text-white">Pimpinan Sekolah</span>
                <i class="fas fa-award text-amber-200"></i>
            </div>
            <div class="p-6 flex-1 flex flex-col">
                <div class="flex items-center gap-4 pb-5 mb-5 border-b border-slate-100">
                    @if(!empty($setting?->foto_kepsek))
                        <img src="{{ asset('storage/' . $setting->foto_kepsek) }}" alt="Kepala Sekolah"
                             class="w-20 h-20 rounded-2xl object-cover border-2 border-brand-primary/20 shrink-0"
                             style="object-position: center {{ $setting->posisi_foto_kepsek ?? 'top' }};">
                    @else
                        <div class="w-20 h-20 rounded-2xl bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center text-2xl shrink-0">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-brand-primary">Kepala Sekolah</p>
                        <h3 class="text-lg font-serif font-bold text-slate-900 leading-snug">
                            {{ $sekolah?->principal_name ?? 'Kepala Sekolah' }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $sekolah?->school_name ?? 'Sekolah' }}</p>
                    </div>
                </div>

                <div class="relative flex-1">
                    <div class="prose prose-slate max-w-none text-xs sm:text-sm text-slate-600 leading-relaxed text-justify overflow-hidden transition-all duration-500"
                         :style="expanded ? 'max-height: 4000px' : 'max-height: 150px'">
                        @if(!empty($setting?->sambutan_kepsek))
                            {!! $setting->sambutan_kepsek !!}
                        @else
                            <p class="italic text-slate-400">Sambutan Kepala Sekolah belum ditambahkan.</p>
                        @endif
                    </div>
                    <div x-show="!expanded" x-cloak class="absolute bottom-0 left-0 right-0 h-10 bg-gradient-to-t from-white to-transparent pointer-events-none"></div>
                </div>

                <button @click="expanded = !expanded" class="mt-4 w-fit text-xs font-bold text-brand-primary hover:underline inline-flex items-center gap-1.5">
                    <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Baca Sambutan Lengkap'">Baca Sambutan Lengkap</span>
                    <i class="fas fa-chevron-down text-[10px] transition-transform" :class="expanded ? 'rotate-180' : ''"></i>
                </button>
            </div>
        </div>

        {{-- Kanan: Visi, Misi & Pilar Keunggulan --}}
        <div id="visi-misi" class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-8 flex flex-col justify-between space-y-6">
            <div class="space-y-6">
                <div class="border-l-4 border-brand-primary pl-4">
                    <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-brand-primary">Landasan Instansi</span>
                    <h2 class="text-2xl sm:text-3xl font-serif font-bold text-slate-900 mt-0.5">Visi &amp; Misi</h2>
                </div>

                <div class="rounded-xl bg-brand-primary-50 border border-brand-primary/20 p-5">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-brand-primary mb-1.5">Visi Sekolah</div>
                    @if(!empty($setting?->visi))
                        <div class="text-sm sm:text-base font-serif italic text-slate-800 leading-relaxed">
                            {!! strip_tags($setting->visi) !== $setting->visi ? $setting->visi : e('"' . $setting->visi . '"') !!}
                        </div>
                    @else
                        <p class="text-sm italic text-slate-500">Belum ada visi yang diisi.</p>
                    @endif
                </div>

                <div>
                    <div class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2.5">Misi Sekolah</div>
                    @if(!empty($setting?->misi))
                        @if(strip_tags($setting->misi) !== $setting->misi)
                            <div class="prose prose-slate max-w-none text-xs sm:text-sm text-slate-700 leading-relaxed">
                                {!! $setting->misi !!}
                            </div>
                        @else
                            @php
                                $misiLines = array_values(array_filter(array_map('trim', explode("\n", $setting->misi)), fn ($l) => $l !== ''));
                            @endphp
                            <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm text-slate-700 leading-relaxed">
                                @foreach($misiLines as $line)
                                    <li>{{ preg_replace('/^\d+[.)]\s*/', '', $line) }}</li>
                                @endforeach
                            </ol>
                        @endif
                    @else
                        <p class="text-xs sm:text-sm text-slate-400 italic">Belum ada misi yang diisi.</p>
                    @endif
                </div>

                @if(isset($pillars) && $pillars->count() > 0)
                    <div class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($pillars->take(4) as $pillar)
                            @php
                                $pTitle = is_object($pillar) ? $pillar->title : ($pillar['title'] ?? '');
                                $pIcon  = is_object($pillar) ? ($pillar->icon ?? 'fas fa-star') : ($pillar['icon'] ?? 'fas fa-star');
                                $pDesc  = is_object($pillar) ? ($pillar->desc ?? '') : ($pillar['desc'] ?? '');
                            @endphp
                            <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                                <div class="w-9 h-9 rounded-lg bg-brand-primary text-white flex items-center justify-center text-sm shrink-0">
                                    <i class="{{ $pIcon }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold text-slate-900">{{ $pTitle }}</h4>
                                    <p class="text-[11px] text-slate-500 line-clamp-2 mt-0.5">{{ $pDesc }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- LAYANAN PUBLIK & AKSES CEPAT --}}
    <section class="text-white rounded-3xl p-6 sm:p-10 shadow-xl"
             style="background: linear-gradient(135deg, var(--color-brand-primary, #0284c7) 0%, var(--color-brand-secondary, #0369a1) 100%);">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-200">Pelayanan Terpadu</span>
                <h2 class="text-2xl sm:text-3xl font-serif font-bold mt-1">Layanan Publik &amp; Akses Cepat</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('beranda.layanan.index') }}" class="px-4 py-2 rounded-xl bg-white text-brand-primary hover:bg-slate-100 text-xs font-extrabold shadow-sm transition-colors">
                    Layanan Publik
                </a>
                <a href="{{ route('beranda.akademik.index') }}" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-bold transition-colors">
                    Akademik
                </a>
                <a href="{{ route('beranda.faq') }}" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-bold transition-colors">
                    FAQ
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse($quickLinks as $link)
                <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer"
                   class="group bg-white/5 hover:bg-white/10 border border-white/15 rounded-2xl p-5 flex items-center gap-4 transition-all">
                    <div class="w-12 h-12 rounded-xl {{ $link->color_class }} text-white flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                        <i class="{{ $link->icon }}"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-white truncate">{{ $link->title }}</h3>
                        <span class="text-[11px] text-slate-300 inline-flex items-center gap-1 mt-0.5">
                            Buka tautan <i class="fas fa-external-link-alt text-[9px]"></i>
                        </span>
                    </div>
                </a>
            @empty
                <a href="{{ route('beranda.layanan.index') }}" class="bg-white/5 hover:bg-white/10 border border-white/15 rounded-2xl p-5 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-brand-primary text-white flex items-center justify-center text-lg shrink-0"><i class="fas fa-concierge-bell"></i></div>
                    <div><h3 class="text-sm font-bold">Layanan Publik</h3><span class="text-[11px] text-slate-300">Informasi pelayanan</span></div>
                </a>
                <a href="{{ route('beranda.akademik.index') }}" class="bg-white/5 hover:bg-white/10 border border-white/15 rounded-2xl p-5 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-lg shrink-0"><i class="fas fa-graduation-cap"></i></div>
                    <div><h3 class="text-sm font-bold">Akademik</h3><span class="text-[11px] text-slate-300">Kurikulum &amp; program</span></div>
                </a>
                <a href="{{ route('beranda.guru') }}" class="bg-white/5 hover:bg-white/10 border border-white/15 rounded-2xl p-5 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-sky-600 text-white flex items-center justify-center text-lg shrink-0"><i class="fas fa-chalkboard-teacher"></i></div>
                    <div><h3 class="text-sm font-bold">Direktori Guru</h3><span class="text-[11px] text-slate-300">Tenaga pendidik</span></div>
                </a>
                <a href="{{ route('beranda.faq') }}" class="bg-white/5 hover:bg-white/10 border border-white/15 rounded-2xl p-5 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-amber-500 text-white flex items-center justify-center text-lg shrink-0"><i class="fas fa-question-circle"></i></div>
                    <div><h3 class="text-sm font-bold">Tanya Jawab</h3><span class="text-[11px] text-slate-300">FAQ sekolah</span></div>
                </a>
            @endforelse
        </div>
    </section>

    {{-- FASILITAS / SARANA PRASARANA --}}
    @include('beranda.sections.fasilitas')

    {{-- BERITA & PENGUMUMAN FORMAL (2 KOLOM) --}}
    @include('beranda.sections.berita')

    {{-- PRESTASI SEKOLAH --}}
    @include('beranda.sections.prestasi')

    {{-- DIREKTORI GURU & GALERI KEGIATAN --}}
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
