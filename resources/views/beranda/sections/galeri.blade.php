{{-- ══════════════════ GALERI KEGIATAN ══════════════════ --}}
@if($galeris->count())
@php
    $galeriItems = $galeris->map(fn ($g) => [
        'id'    => (string) $g->id,
        'judul' => $g->judul ?: 'Foto Kegiatan',
        'src'   => asset('storage/' . $g->foto_path),
    ])->values();
@endphp
<section id="galeri" class="mb-16 scroll-mt-28"
    x-data="{
        items: @js($galeriItems),
        page: 1,
        perPage: 8,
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

    <div class="text-center mb-10" data-aos="fade-up">
        <span class="text-brand-primary font-bold tracking-wider uppercase text-sm">Dokumentasi</span>
        <h2 class="text-3xl md:text-4xl font-bold text-slate-800 mt-2">Galeri Kegiatan</h2>
        <div class="w-24 h-1 bg-brand-primary mx-auto mt-4 rounded-full"></div>
        <p class="text-slate-500 mt-3">Momen-momen berharga dari berbagai aktivitas sekolah.</p>
    </div>

    {{-- Masonry Grid 8 Foto per Halaman (menjaga rasio asli: potret, kotak, maupun landscape) --}}
    <div class="columns-2 md:columns-3 lg:columns-4 gap-4">
        <template x-for="g in pagedItems" :key="g.id">
            <a :href="g.src"
               class="glightbox-galeri block break-inside-avoid mb-4 rounded-2xl overflow-hidden group relative cursor-pointer shadow-md hover:shadow-xl transition-all duration-500 bg-slate-100"
               :data-title="g.judul">

                {{-- Gambar --}}
                <img :src="g.src"
                     :alt="g.judul"
                     loading="lazy"
                     x-on:error="$el.parentElement.style.display='none'"
                     class="w-full h-auto block transform group-hover:scale-105 transition-all duration-700">

                {{-- Overlay Hover --}}
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex flex-col justify-end p-4">
                    <h4 class="text-white font-bold text-sm leading-snug line-clamp-2" x-text="g.judul"></h4>
                    {{-- Ikon Zoom --}}
                    <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 scale-0 group-hover:scale-100 transition-transform duration-300">
                        <i class="fas fa-search-plus text-white text-2xl opacity-90"></i>
                    </div>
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
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:border-brand-primary hover:text-brand-primary disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-slate-200 disabled:hover:text-slate-700 shadow-sm transition-all">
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
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:border-brand-primary hover:text-brand-primary disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-slate-200 disabled:hover:text-slate-700 shadow-sm transition-all">
                <span>Berikutnya</span>
                <i class="fas fa-chevron-right text-[10px]"></i>
            </button>
        </nav>

        <p class="text-xs text-slate-500">
            Menampilkan <span class="font-bold text-slate-700" x-text="`${startItem}–${endItem}`"></span> dari <span class="font-bold text-slate-700" x-text="items.length"></span> foto
        </p>
    </div>

    {{-- CTA Lihat Semua Galeri --}}
    <div class="text-center mt-8" data-aos="fade-up">
        <a href="{{ route('galeri.all') }}"
           class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:border-brand-primary hover:text-brand-primary shadow-sm hover:shadow-md transition-all">
            <span>Lihat Semua Galeri Foto</span>
            <i class="fas fa-arrow-right text-[10px]"></i>
        </a>
    </div>

</section>
@endif
