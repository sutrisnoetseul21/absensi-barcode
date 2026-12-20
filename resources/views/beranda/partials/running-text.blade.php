@if(!empty($setting?->running_text))
@php
    $marqueeSpeedDesktop = max(5, min(180, (int) ($setting->running_text_speed ?? 20)));
    $marqueeSpeedMobile  = max(5, min(180, (int) ($setting->running_text_speed_mobile ?? 30)));
    $runningWrapperClass = $wrapperClass ?? 'bg-brand-primary text-white py-3 border-y border-brand-primary-dark';
@endphp
<div class="{{ $runningWrapperClass }}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 overflow-hidden flex whitespace-nowrap">
        <div class="running-text-track flex items-center font-semibold text-xs sm:text-sm tracking-wide"
             style="--marquee-speed-mobile: {{ $marqueeSpeedMobile }}s; --marquee-speed-desktop: {{ $marqueeSpeedDesktop }}s;">
            @for($i = 0; $i < 4; $i++)
                <span class="mx-6 sm:mx-8 flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    {{ $setting->running_text }}
                </span>
            @endfor
        </div>
    </div>
</div>
<style>
    @keyframes marquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
    .running-text-track {
        animation: marquee var(--marquee-speed-mobile, 30s) linear infinite;
    }
    @media (min-width: 768px) {
        .running-text-track {
            animation-duration: var(--marquee-speed-desktop, 20s);
        }
    }
    .running-text-track:hover {
        animation-play-state: paused;
    }
</style>
@endif
