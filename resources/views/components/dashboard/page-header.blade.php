@props([
    'eyebrow' => null,
    'title' => null,
    'description' => null,
    'help' => null,
])

<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 sm:gap-4 mb-5 sm:mb-7">
    <div class="space-y-1 sm:space-y-1.5 min-w-0">
        @if ($eyebrow)
            <div class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.14em] sm:tracking-[0.16em] text-[#8C2518]">{{ $eyebrow }}</div>
        @endif
        @if ($title)
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="font-display text-xl sm:text-3xl font-bold text-[#102332] tracking-tight leading-tight">{{ $title }}</h2>
                @if ($help)
                    <x-dashboard.help-button :feature="$help" />
                @endif
            </div>
        @endif
        @if ($description)
            <p class="text-[13px] sm:text-sm text-[#5F6368] max-w-2xl leading-relaxed">{{ $description }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
