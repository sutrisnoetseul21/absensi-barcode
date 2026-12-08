{{-- ══════════════════ PROFIL, VISI, MISI & TUJUAN ══════════════════ --}}
@if($setting->profil_singkat || $setting->visi || $setting->misi || $setting->tujuan)
<section id="visi-misi" class="mb-16">
    <div class="flex flex-col lg:flex-row gap-12 items-start">
        
        <!-- BAGIAN KIRI: PROFIL SINGKAT -->
        <div class="lg:w-5/12 w-full" data-aos="fade-right" x-data="{ expanded: false }">
            <h3 class="text-brand-primary font-bold uppercase tracking-wider mb-2 text-sm border-l-4 border-brand-secondary pl-3">Profil Singkat</h3>
            <h2 class="text-2xl md:text-3xl font-serif font-bold text-slate-900 mb-4">
                {{ $sekolah?->school_name ?? 'Sekolah' }}
            </h2>
            
            <div class="relative">
                <div class="text-slate-600 text-sm md:text-base leading-relaxed text-justify space-y-3 overflow-hidden transition-all duration-700 max-h-[180px]"
                     :style="expanded ? 'max-height: 5000px' : 'max-height: 180px'">
                    @if($setting->profil_singkat)
                        @php
                            $isProfilHtml = strip_tags($setting->profil_singkat) !== $setting->profil_singkat;
                        @endphp
                        @if($isProfilHtml)
                            <div class="rich-content-profil prose prose-slate max-w-none text-slate-600 text-sm md:text-base leading-relaxed text-justify">
                                {!! $setting->profil_singkat !!}
                            </div>
                        @else
                            {!! nl2br(e($setting->profil_singkat)) !!}
                        @endif
                    @else
                        <p>Belum ada profil singkat yang diisi.</p>
                    @endif
                </div>
                
                <!-- Gradient overlay -->
                <div x-show="!expanded" x-cloak
                     class="absolute bottom-0 left-0 w-full h-12 bg-gradient-to-t from-white to-transparent pointer-events-none">
                </div>
            </div>
            
            <!-- Tombol Read More -->
            <button @click="expanded = !expanded"
                    class="mt-3 flex items-center gap-2 text-brand-primary font-bold text-sm hover:text-brand-secondary transition-colors group">
                <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Baca Selengkapnya'">Baca Selengkapnya</span>
                <svg class="w-4 h-4 transition-transform duration-300 group-hover:translate-y-0.5"
                     :class="expanded ? 'rotate-180' : ''"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>

        <!-- BAGIAN KANAN: VISI, MISI & TUJUAN -->
        <div class="lg:w-7/12 w-full space-y-8" data-aos="fade-left">
            
            <!-- Visi Card -->
            <div class="bg-brand-primary-50 border-l-8 border-brand-primary p-5 md:p-8 rounded-r-xl shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center gap-3 md:gap-4 mb-3 md:mb-4">
                    <div class="w-10 h-10 md:w-12 md:h-12 bg-white rounded-full flex items-center justify-center text-brand-primary text-xl md:text-2xl shadow-sm shrink-0">
                        <svg class="w-5 h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </div>
                    <h3 class="text-xl md:text-2xl font-bold text-brand-primary-900">Visi</h3>
                </div>
                @if($setting->visi)
                    @php
                        $isVisiHtml = strip_tags($setting->visi) !== $setting->visi;
                    @endphp
                    @if($isVisiHtml)
                        <div class="text-base md:text-lg font-serif text-slate-800 italic leading-relaxed rich-content-visi">
                            {!! $setting->visi !!}
                        </div>
                    @else
                        <p class="text-base md:text-lg font-serif text-slate-800 italic leading-relaxed">
                            "{{ $setting->visi }}"
                        </p>
                    @endif
                @else
                    <p class="text-base md:text-lg font-serif text-slate-800 italic leading-relaxed">
                        "Belum ada visi yang diisi."
                    </p>
                @endif
            </div>

            <!-- Misi -->
            <div x-data="{ expanded: false }">
                <div class="flex items-center gap-3 md:gap-4 mb-4 md:mb-5">
                    <div class="w-10 h-10 md:w-12 md:h-12 bg-brand-secondary-50 rounded-full flex items-center justify-center text-brand-secondary text-xl md:text-2xl shadow-sm shrink-0">
                        <svg class="w-5 h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <h3 class="text-xl md:text-2xl font-bold text-slate-900">Misi</h3>
                </div>
                
                @if($setting->misi)
                    @php
                        $isHtmlMisi = strip_tags($setting->misi) !== $setting->misi;
                    @endphp
                    <div class="relative">
                        <div class="overflow-hidden transition-all duration-700 max-h-[180px]"
                             :style="expanded ? 'max-height: 5000px' : 'max-height: 180px'">
                            @if($isHtmlMisi)
                                <div class="p-4 md:p-6 bg-white rounded-2xl border border-slate-100 shadow-sm text-slate-700 leading-relaxed text-sm md:text-base rich-content-misi">
                                    {!! $setting->misi !!}
                                </div>
                            @else
                                @php
                                    $misiLines = array_values(array_filter(array_map('trim', explode("\n", $setting->misi)), fn ($line) => $line !== ''));
                                @endphp
                                <ol class="list-decimal pl-6 p-4 md:p-6 bg-white rounded-2xl border border-slate-100 shadow-sm text-slate-700 leading-relaxed text-sm md:text-base space-y-2.5">
                                    @foreach($misiLines as $misiItem)
                                        <li>{{ preg_replace('/^\d+[.)]\s*/', '', $misiItem) }}</li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>

                        <!-- Gradient overlay jika belum di-expand -->
                        <div x-show="!expanded" x-cloak
                             class="absolute bottom-0 left-0 w-full h-12 bg-gradient-to-t from-white to-transparent pointer-events-none rounded-b-2xl">
                        </div>
                    </div>

                    <!-- Tombol Read More -->
                    <button @click="expanded = !expanded"
                            class="mt-3 flex items-center gap-2 text-brand-primary font-bold text-sm hover:text-brand-secondary transition-colors group">
                        <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Baca Selengkapnya'">Baca Selengkapnya</span>
                        <svg class="w-4 h-4 transition-transform duration-300 group-hover:translate-y-0.5"
                             :class="expanded ? 'rotate-180' : ''"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                @else
                    <div class="flex items-start gap-3 p-4 bg-white rounded-xl border border-slate-100 shadow-sm">
                        <span class="text-sm text-slate-500">Belum ada misi yang diisi.</span>
                    </div>
                @endif
            </div>

            <!-- Tujuan (opsional, tampil jika sudah diisi) -->
            @if($setting->tujuan)
            <div x-data="{ expanded: false }">
                <div class="flex items-center gap-3 md:gap-4 mb-4 md:mb-5">
                    <div class="w-10 h-10 md:w-12 md:h-12 bg-brand-primary-50 rounded-full flex items-center justify-center text-brand-primary text-xl md:text-2xl shadow-sm shrink-0">
                        <svg class="w-5 h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="text-xl md:text-2xl font-bold text-slate-900">Tujuan</h3>
                </div>

                @php
                    $isHtmlTujuan = strip_tags($setting->tujuan) !== $setting->tujuan;
                @endphp
                <div class="relative">
                    <div class="overflow-hidden transition-all duration-700 max-h-[180px]"
                         :style="expanded ? 'max-height: 5000px' : 'max-height: 180px'">
                        @if($isHtmlTujuan)
                            <div class="p-4 md:p-6 bg-white rounded-2xl border border-slate-100 shadow-sm text-slate-700 leading-relaxed text-sm md:text-base rich-content-misi">
                                {!! $setting->tujuan !!}
                            </div>
                        @else
                            @php
                                $tujuanLines = array_values(array_filter(array_map('trim', explode("\n", $setting->tujuan)), fn ($line) => $line !== ''));
                            @endphp
                            <ol class="list-decimal pl-6 p-4 md:p-6 bg-white rounded-2xl border border-slate-100 shadow-sm text-slate-700 leading-relaxed text-sm md:text-base space-y-2.5">
                                @foreach($tujuanLines as $tujuanItem)
                                    <li>{{ preg_replace('/^\d+[.)]\s*/', '', $tujuanItem) }}</li>
                                @endforeach
                            </ol>
                        @endif
                    </div>

                    <!-- Gradient overlay jika belum di-expand -->
                    <div x-show="!expanded" x-cloak
                         class="absolute bottom-0 left-0 w-full h-12 bg-gradient-to-t from-white to-transparent pointer-events-none rounded-b-2xl">
                    </div>
                </div>

                <!-- Tombol Read More -->
                <button @click="expanded = !expanded"
                        class="mt-3 flex items-center gap-2 text-brand-primary font-bold text-sm hover:text-brand-secondary transition-colors group">
                    <span x-text="expanded ? 'Tampilkan Lebih Sedikit' : 'Baca Selengkapnya'">Baca Selengkapnya</span>
                    <svg class="w-4 h-4 transition-transform duration-300 group-hover:translate-y-0.5"
                         :class="expanded ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>
            @endif
        </div>
        
    </div>
    
    <style>
        .rich-content-misi ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
        .rich-content-misi ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
        .rich-content-misi li { margin-bottom: 0.6rem; line-height: 1.7; }
        .rich-content-misi p { margin-bottom: 0.75rem; line-height: 1.7; }
        .rich-content-misi p:last-child { margin-bottom: 0; }

        .rich-content-profil p { margin-bottom: 0.75rem; line-height: 1.7; }
        .rich-content-profil p:last-child { margin-bottom: 0; }
        .rich-content-profil ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
        .rich-content-profil ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
        .rich-content-profil li { margin-bottom: 0.4rem; }

        .rich-content-visi p { margin-bottom: 0.5rem; }
        .rich-content-visi p:last-child { margin-bottom: 0; }
    </style>
</section>
@endif
