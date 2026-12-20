@php
    $templates = \App\Support\WebTemplateRegistry::all();
    $statePath = $getStatePath();
@endphp

<div x-data="{ selected: $wire.$entangle('{{ $statePath }}') }" class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($templates as $key => $tpl)
            @php
                $isReady = \App\Support\WebTemplateRegistry::isViewReady($key);
                $previewUrl = url('/?preview_template=' . $key);
            @endphp

            <div
                @click="selected = '{{ $key }}'"
                role="button"
                tabindex="0"
                @keydown.enter.prevent="selected = '{{ $key }}'"
                @keydown.space.prevent="selected = '{{ $key }}'"
                :class="selected === '{{ $key }}'
                    ? 'border-primary-600 ring-2 ring-primary-500/30 bg-primary-50/40 dark:bg-primary-950/20'
                    : 'border-gray-200 dark:border-gray-700 hover:border-primary-400 bg-white dark:bg-gray-900'"
                class="group relative flex flex-col rounded-2xl border-2 p-4 text-left transition-all cursor-pointer shadow-sm"
            >
                {{-- Header Wireframe SVG Preview --}}
                <div class="relative mb-3 rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                    @if($key === 'classic')
                        {{-- Wireframe A: Classic (Hero penuh + running text + 3 kolom widget + 2 kolom berita) --}}
                        <svg viewBox="0 0 320 140" class="w-full h-32">
                            <rect x="0" y="0" width="320" height="58" rx="6" fill="#0f172a" />
                            <rect x="16" y="16" width="120" height="8" rx="4" fill="#ffffff" opacity="0.9" />
                            <rect x="16" y="29" width="84" height="5" rx="2.5" fill="#cbd5e1" opacity="0.7" />
                            <rect x="16" y="40" width="46" height="10" rx="5" fill="#3b82f6" />
                            <rect x="0" y="60" width="320" height="10" rx="2" fill="#2563eb" opacity="0.85" />
                            <rect x="10" y="78" width="94" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1" />
                            <rect x="113" y="78" width="94" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1" />
                            <rect x="216" y="78" width="94" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1" />
                            <rect x="10" y="109" width="146" height="26" rx="4" fill="#e2e8f0" />
                            <rect x="164" y="109" width="146" height="26" rx="4" fill="#e2e8f0" />
                        </svg>
                    @elseif($key === 'editorial')
                        {{-- Wireframe B: Editorial (Split 8:4 Hero Berita + Sidebar Pengumuman + Strip Stat) --}}
                        <svg viewBox="0 0 320 140" class="w-full h-32">
                            <rect x="0" y="0" width="320" height="10" rx="2" fill="#1e293b" />
                            <rect x="10" y="16" width="196" height="62" rx="6" fill="#0f172a" />
                            <rect x="20" y="50" width="130" height="7" rx="3.5" fill="#ffffff" opacity="0.9" />
                            <rect x="20" y="61" width="90" height="5" rx="2.5" fill="#94a3b8" />
                            <rect x="214" y="16" width="96" height="62" rx="6" fill="#ffffff" stroke="#cbd5e1" />
                            <rect x="222" y="24" width="60" height="6" rx="3" fill="#2563eb" />
                            <rect x="222" y="36" width="80" height="7" rx="3" fill="#e2e8f0" />
                            <rect x="222" y="47" width="80" height="7" rx="3" fill="#e2e8f0" />
                            <rect x="222" y="58" width="80" height="7" rx="3" fill="#e2e8f0" />
                            <rect x="10" y="85" width="70" height="16" rx="4" fill="#dbeafe" />
                            <rect x="87" y="85" width="70" height="16" rx="4" fill="#dbeafe" />
                            <rect x="164" y="85" width="70" height="16" rx="4" fill="#dbeafe" />
                            <rect x="240" y="85" width="70" height="16" rx="4" fill="#dbeafe" />
                            <rect x="10" y="108" width="94" height="27" rx="4" fill="#e2e8f0" />
                            <rect x="113" y="108" width="94" height="27" rx="4" fill="#e2e8f0" />
                            <rect x="216" y="108" width="94" height="27" rx="4" fill="#ffffff" stroke="#cbd5e1" />
                        </svg>
                    @elseif($key === 'corporate')
                        {{-- Wireframe C: Corporate (Hero Formal + Floating Stat Bar + 2 Kolom Sejajar) --}}
                        <svg viewBox="0 0 320 140" class="w-full h-32">
                            <rect x="0" y="0" width="320" height="58" rx="6" fill="#1e293b" />
                            <rect x="75" y="14" width="170" height="8" rx="4" fill="#ffffff" opacity="0.9" />
                            <rect x="95" y="26" width="130" height="5" rx="2.5" fill="#cbd5e1" opacity="0.7" />
                            <rect x="28" y="47" width="264" height="24" rx="6" fill="#ffffff" stroke="#94a3b8" />
                            <rect x="44" y="54" width="42" height="10" rx="3" fill="#2563eb" opacity="0.8" />
                            <rect x="108" y="54" width="42" height="10" rx="3" fill="#2563eb" opacity="0.8" />
                            <rect x="172" y="54" width="42" height="10" rx="3" fill="#2563eb" opacity="0.8" />
                            <rect x="236" y="54" width="42" height="10" rx="3" fill="#2563eb" opacity="0.8" />
                            <rect x="10" y="80" width="146" height="32" rx="5" fill="#e2e8f0" />
                            <rect x="164" y="80" width="146" height="32" rx="5" fill="#ffffff" stroke="#cbd5e1" />
                            <rect x="10" y="118" width="94" height="18" rx="4" fill="#dbeafe" />
                            <rect x="113" y="118" width="94" height="18" rx="4" fill="#dbeafe" />
                            <rect x="216" y="118" width="94" height="18" rx="4" fill="#dbeafe" />
                        </svg>
                    @else
                        {{-- Wireframe D: Showcase (Full-Bleed Hero + Bento Grid 12 Kolom + Galeri Besar) --}}
                        <svg viewBox="0 0 320 140" class="w-full h-32">
                            <rect x="0" y="0" width="320" height="52" rx="6" fill="#0f172a" />
                            <circle cx="272" cy="26" r="18" fill="#3b82f6" opacity="0.35" />
                            <rect x="16" y="14" width="140" height="9" rx="4.5" fill="#ffffff" opacity="0.92" />
                            <rect x="16" y="28" width="96" height="5" rx="2.5" fill="#cbd5e1" opacity="0.7" />
                            <rect x="10" y="60" width="176" height="44" rx="8" fill="#dbeafe" />
                            <rect x="194" y="60" width="116" height="20" rx="6" fill="#2563eb" opacity="0.85" />
                            <rect x="194" y="84" width="55" height="20" rx="6" fill="#ffffff" stroke="#cbd5e1" />
                            <rect x="255" y="84" width="55" height="20" rx="6" fill="#ffffff" stroke="#cbd5e1" />
                            <rect x="10" y="111" width="72" height="25" rx="6" fill="#cbd5e1" />
                            <rect x="88" y="111" width="72" height="25" rx="6" fill="#cbd5e1" />
                            <rect x="166" y="111" width="72" height="25" rx="6" fill="#cbd5e1" />
                            <rect x="244" y="111" width="66" height="25" rx="6" fill="#cbd5e1" />
                        </svg>
                    @endif

                    {{-- Badge Status di Pojok Kanan Atas --}}
                    <div class="absolute top-2.5 right-2.5 flex items-center gap-1.5">
                        <span
                            x-show="selected === '{{ $key }}'"
                            x-cloak
                            class="inline-flex items-center gap-1 rounded-full bg-primary-600 px-2.5 py-0.5 text-[11px] font-bold text-white shadow"
                        >
                            ✓ Dipilih
                        </span>
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold {{ $isReady ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200' }}">
                            {{ $isReady ? 'Siap Pakai' : ($tpl['badge'] ?? 'Segera') }}
                        </span>
                    </div>
                </div>

                {{-- Meta Template --}}
                <div class="flex-1">
                    <h4 class="text-sm font-extrabold text-gray-900 dark:text-white flex items-center justify-between gap-2">
                        <span>{{ $tpl['name'] }}</span>
                    </h4>
                    <p class="text-xs font-semibold text-primary-600 dark:text-primary-400 mt-0.5">{{ $tpl['tagline'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5 leading-relaxed">{{ $tpl['description'] }}</p>
                </div>

                {{-- Footer Card: Hint & Tombol Pratinjau --}}
                <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                    <span class="text-[11px] font-medium text-gray-400 truncate">{{ $tpl['accent_hint'] }}</span>
                    <a
                        href="{{ $previewUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click.stop
                        class="inline-flex items-center gap-1 rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 px-2.5 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-200 transition-colors shrink-0"
                    >
                        <span>Pratinjau</span>
                        <span aria-hidden="true">↗</span>
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        Klik salah satu kartu untuk memilih tampilan website depan, lalu klik tombol <strong>Simpan Pengaturan</strong> di bawah untuk menerapkan. Semua template otomatis mengikuti palet warna pada tab <em>Preset Cepat</em> / <em>Palet Manual</em>.
    </p>
</div>
