@props([
    'label',
    'value',
    'accent' => 'navy',
    'hint' => null,
    'tag' => null,
    'href' => null,
])

@php
    $theme = match ($accent) {
        'red', 'maroon' => ['bg' => 'bg-[#F9ECEA]', 'text' => 'text-[#8C2518]', 'dot' => 'bg-[#8C2518]'],
        'green', 'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'dot' => 'bg-emerald-600'],
        'amber' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'dot' => 'bg-amber-600'],
        'sky' => ['bg' => 'bg-sky-50', 'text' => 'text-sky-700', 'dot' => 'bg-sky-600'],
        default => ['bg' => 'bg-[#F2ECE0]', 'text' => 'text-[#0B2538]', 'dot' => 'bg-[#0B2538]'],
    };
@endphp

@if ($href)
    <a href="{{ $href }}" class="group dash-card p-3.5 sm:p-5 lg:p-6 flex flex-col justify-between gap-2.5 sm:gap-4 min-h-[104px] sm:min-h-[144px] lg:min-h-[168px] transition-all duration-300 hover:-translate-y-1 hover:shadow-lg cursor-pointer">
        <div class="flex items-center justify-between gap-2">
            <span aria-hidden="true" class="w-8 h-8 sm:w-10 sm:h-10 lg:w-11 lg:h-11 rounded-full {{ $theme['bg'] }} {{ $theme['text'] }} flex items-center justify-center shrink-0">
                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full {{ $theme['dot'] }}"></span>
            </span>
            @if ($tag)
                <span class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-full bg-[#F2ECE0] text-[#5F6368] font-mono text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider">{{ $tag }}</span>
            @endif
        </div>

        <div class="flex items-end justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <div class="font-display text-xl sm:text-3xl lg:text-4xl font-bold text-[#102332] tracking-tight leading-none truncate">{{ $value }}</div>
                <div class="mt-1.5 sm:mt-2 text-xs sm:text-sm font-semibold text-[#102332] leading-snug">{{ $label }}</div>
                @if ($hint)
                    <div class="mt-1 text-[11px] sm:text-xs text-[#5F6368] leading-relaxed hidden sm:block">{{ $hint }}</div>
                @endif
            </div>
            <span aria-hidden="true"
                class="w-8 h-8 sm:w-9 sm:h-9 lg:w-10 lg:h-10 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#0B2538] flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:rotate-12 group-hover:bg-[#0B2538] group-hover:text-white group-hover:border-[#0B2538]">
                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17" />
                </svg>
            </span>
        </div>
    </a>
@else
    <div class="dash-card p-3.5 sm:p-5 lg:p-6 flex flex-col justify-between gap-2.5 sm:gap-4 min-h-[100px] sm:min-h-[144px] lg:min-h-[168px]">
        <div class="flex items-center justify-between gap-2">
            <span aria-hidden="true" class="w-8 h-8 sm:w-10 sm:h-10 lg:w-11 lg:h-11 rounded-full {{ $theme['bg'] }} {{ $theme['text'] }} flex items-center justify-center shrink-0">
                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full {{ $theme['dot'] }}"></span>
            </span>
            @if ($tag)
                <span class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-full bg-[#F2ECE0] text-[#5F6368] font-mono text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider">{{ $tag }}</span>
            @endif
        </div>

        <div class="min-w-0">
            <div class="font-display text-xl sm:text-3xl lg:text-4xl font-bold text-[#102332] tracking-tight leading-none truncate">{{ $value }}</div>
            <div class="mt-1.5 sm:mt-2 text-xs sm:text-sm font-semibold text-[#102332] leading-snug">{{ $label }}</div>
            @if ($hint)
                <div class="mt-1 text-[11px] sm:text-xs text-[#5F6368] leading-relaxed hidden sm:block">{{ $hint }}</div>
            @endif
        </div>
    </div>
@endif
