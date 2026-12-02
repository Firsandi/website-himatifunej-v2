@props([
    'label',
    'value',
    'accent' => 'navy',
    'hint' => null,
    'tag' => null,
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

<div class="dash-card p-6 flex flex-col justify-between gap-5 min-h-[168px]">
    <div class="flex items-center justify-between gap-2">
        <span aria-hidden="true" class="w-11 h-11 rounded-full {{ $theme['bg'] }} {{ $theme['text'] }} flex items-center justify-center shrink-0">
            <span class="w-2.5 h-2.5 rounded-full {{ $theme['dot'] }}"></span>
        </span>
        @if ($tag)
            <span class="px-2.5 py-1 rounded-full bg-[#F2ECE0] text-[#5F6368] font-mono text-[10px] font-semibold uppercase tracking-wider">{{ $tag }}</span>
        @endif
    </div>

    <div>
        <div class="font-display text-3xl sm:text-4xl font-bold text-[#102332] tracking-tight leading-none">{{ $value }}</div>
        <div class="mt-2 text-sm font-semibold text-[#102332]">{{ $label }}</div>
        @if ($hint)
            <div class="mt-1 text-xs text-[#5F6368] leading-relaxed">{{ $hint }}</div>
        @endif
    </div>
</div>
