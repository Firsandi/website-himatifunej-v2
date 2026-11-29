@props([
    'label',
    'value',
    'accent' => 'navy',
])

@php
    $accentClasses = match ($accent) {
        'red' => 'border-l-4 border-[#910E19]',
        'green' => 'border-l-4 border-emerald-600',
        'amber' => 'border-l-4 border-amber-500',
        default => 'border-l-4 border-[#002F49]',
    };
@endphp

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 {{ $accentClasses }}">
    <div class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $label }}</div>
    <div class="mt-2 text-3xl font-black text-slate-900">{{ $value }}</div>
</div>
