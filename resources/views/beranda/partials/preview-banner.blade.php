@if(!empty($isPreviewTemplate))
@php
    $previewMeta = \App\Support\WebTemplateRegistry::get($activeTemplate ?? null);
    $previewName = $previewMeta['name'] ?? ($activeTemplate ?? 'classic');
    $isReady = \App\Support\WebTemplateRegistry::isViewReady($activeTemplate ?? null);
@endphp
<div class="fixed bottom-4 left-1/2 -translate-x-1/2 z-[999] w-[calc(100%-2rem)] max-w-2xl">
    <div class="bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-white/15 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-400/30 shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-extrabold tracking-wide text-amber-300 uppercase">Mode Pratinjau Admin</p>
                <p class="text-xs text-slate-200 truncate">
                    Template: <strong class="text-white">{{ $previewName }}</strong>
                    @if(!$isReady)
                        <span class="text-amber-300">(desain belum tersedia, menampilkan fallback Klasik Modern)</span>
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ url('/portal-sistem/theme-settings-page') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-brand-primary hover:opacity-90 text-white text-xs font-bold transition-all whitespace-nowrap">
                <span>Kembali ke Pengaturan Tema</span>
            </a>
        </div>
    </div>
</div>
@endif
