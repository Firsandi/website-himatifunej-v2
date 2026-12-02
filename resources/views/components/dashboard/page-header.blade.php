@props([
    'eyebrow' => null,
    'title' => null,
    'description' => null,
])

<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-7">
    <div class="space-y-1.5 min-w-0">
        @if ($eyebrow)
            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#8C2518]">{{ $eyebrow }}</div>
        @endif
        @if ($title)
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#102332] tracking-tight leading-tight">{{ $title }}</h2>
        @endif
        @if ($description)
            <p class="text-sm text-[#5F6368] max-w-2xl leading-relaxed">{{ $description }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
