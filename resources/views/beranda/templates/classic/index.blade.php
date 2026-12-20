<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
@include('beranda.partials.head')
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-brand-primary-light selection:text-brand-primary-dark">

{{-- ══════════════════ NAVBAR ══════════════════ --}}
<x-public-dashboard.navbar :pengaturanSekolah="$sekolah" />

{{-- ══════════════════ HERO + RUNNING TEXT ══════════════════ --}}
@include('beranda.sections.hero')

{{-- ══════════════════ MAIN CONTENT ══════════════════ --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 w-full flex-1">

    {{-- Sambutan Kepala Sekolah --}}
    @include('beranda.sections.sambutan')

    {{-- Profil, Visi & Misi --}}
    @include('beranda.sections.profil')

    {{-- Widget: Statistik, Akses Cepat & YouTube --}}
    @include('beranda.sections.widget')

    {{-- Data Sekolah (Statistik Angka) --}}
    @include('beranda.sections.statistik')

    {{-- Fasilitas / Sarana Prasarana --}}
    @include('beranda.sections.fasilitas')

    {{-- Tenaga Pendidik (Guru & Staff) --}}
    @include('beranda.sections.guru')

    {{-- Prestasi Siswa & Sekolah --}}
    @include('beranda.sections.prestasi')

    {{-- Berita & Pengumuman (2 Kolom Sejajar) --}}
    @include('beranda.sections.berita')

    {{-- Galeri --}}
    @include('beranda.sections.galeri')

</div><!-- End Main Content -->

{{-- ══════════════════ FOOTER ══════════════════ --}}
@include('beranda.sections.footer')

{{-- ══════════════════ PREVIEW BANNER (ADMIN ONLY) ══════════════════ --}}
@include('beranda.partials.preview-banner')

@include('beranda.partials.scripts')
</body>
</html>
