@props([
    'label',
    'value',
    'accent' => 'navy',
    'hint' => null,
])

@php
    $accentBar = match ($accent) {
        'red' => 'border-l-[#910E19]',
        'green' => 'border-l-emerald-600',
        'amber' => 'border-l-amber-500',
        'sky' => 'border-l-sky-600',
        default => 'border-l-[#002F49]',
    };
@endphp

<div class="dash-card border-l-4 {{ $accentBar }} p-5">
    <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">{{ $label }}</div>
    <div class="mt-1.5 text-2xl sm:text-3xl font-black text-[#002F49] leading-tight">{{ $value }}</div>
    @if ($hint)
        <div class="mt-1 text-xs text-slate-500">{{ $hint }}</div>
    @endif
</div>
