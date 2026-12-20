@props([
    'model',
    'value' => '07:00',
    'bgClass' => 'bg-slate-50',
    'compact' => false,
    'live' => false,
    'nullable' => false,
])

@php
    $hasValue = is_string($value) && str_contains($value, ':');
    $parts = $hasValue ? explode(':', $value) : ['', ''];
    $initHour = $hasValue ? str_pad($parts[0] ?? '00', 2, '0', STR_PAD_LEFT) : ($nullable ? '' : '00');
    $initMinute = $hasValue ? str_pad($parts[1] ?? '00', 2, '0', STR_PAD_LEFT) : ($nullable ? '' : '00');
@endphp

<div
    x-data="{
        val: $wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }},
        nullable: {{ $nullable ? 'true' : 'false' }},
        get isEmpty() {
            return typeof this.val !== 'string' || !this.val.includes(':');
        },
        get parts() {
            if (this.isEmpty) {
                return this.nullable ? ['', ''] : ['{{ $initHour }}', '{{ $initMinute }}'];
            }
            const [h = '00', m = '00'] = this.val.split(':');
            return [h.padStart(2, '0').slice(0, 2), m.padStart(2, '0').slice(0, 2)];
        },
        get hour() { return this.parts[0]; },
        get minute() { return this.parts[1]; },
        updateHour(h) {
            if (this.nullable && h === '') { this.val = null; return; }
            const min = this.minute !== '' ? this.minute : '00';
            this.val = h + ':' + min;
        },
        updateMinute(m) {
            if (this.nullable && m === '') { this.val = null; return; }
            const hr = this.hour !== '' ? this.hour : '07';
            this.val = hr + ':' + m;
        },
        clear() {
            this.val = null;
        },
    }"
    class="flex items-center justify-between {{ $compact ? 'gap-1 px-2 py-1 rounded-lg' : 'gap-2 px-3 py-2 rounded-xl' }} border border-slate-200 {{ $bgClass }} focus-within:bg-white focus-within:ring-2 focus-within:ring-brand-primary/30 focus-within:border-brand-primary transition-all"
>
    <div class="flex items-center {{ $compact ? 'gap-0.5' : 'gap-1.5' }}">
        <svg class="{{ $compact ? 'w-3.5 h-3.5 mr-0.5' : 'w-4 h-4 mr-1' }} text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>

        <select
            aria-label="Jam (24 jam)"
            :value="hour"
            x-on:change="updateHour($event.target.value)"
            class="bg-transparent {{ $compact ? 'text-xs' : 'text-sm' }} font-black text-slate-800 focus:outline-none cursor-pointer py-0.5 pr-0.5 tabular-nums"
        >
            @if($nullable)
                <option value="">--</option>
            @endif
            @for($h = 0; $h <= 23; $h++)
                @php $hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT); @endphp
                <option value="{{ $hh }}">{{ $hh }}</option>
            @endfor
        </select>

        <span class="{{ $compact ? 'text-xs' : 'text-sm' }} font-black text-slate-400">:</span>

        <select
            aria-label="Menit"
            :value="minute"
            x-on:change="updateMinute($event.target.value)"
            class="bg-transparent {{ $compact ? 'text-xs' : 'text-sm' }} font-black text-slate-800 focus:outline-none cursor-pointer py-0.5 pr-0.5 tabular-nums"
        >
            @if($nullable)
                <option value="">--</option>
            @endif
            @for($m = 0; $m <= 59; $m++)
                @php $mm = str_pad((string) $m, 2, '0', STR_PAD_LEFT); @endphp
                <option value="{{ $mm }}">{{ $mm }}</option>
            @endfor
        </select>
    </div>

    <div class="flex items-center gap-1.5 shrink-0">
        @if($nullable)
            <button
                type="button"
                x-show="!isEmpty"
                x-cloak
                @click="clear()"
                title="Kosongkan jam (bebas jam)"
                aria-label="Kosongkan jam"
                class="w-5 h-5 rounded-full bg-slate-200/80 hover:bg-rose-100 text-slate-500 hover:text-rose-600 flex items-center justify-center text-xs font-bold transition-colors"
            >&times;</button>
        @endif
        <span class="inline-flex items-center {{ $compact ? 'px-1.5 py-0.5 text-[10px]' : 'px-2 py-0.5 text-[11px]' }} rounded-md font-extrabold tracking-wide bg-indigo-50 text-brand-primary border border-indigo-100 shrink-0">
            {{ $compact ? 'WIB' : 'WIB (24 Jam)' }}
        </span>
    </div>
</div>

