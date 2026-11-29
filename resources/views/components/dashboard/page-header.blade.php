@props([
    'description' => null,
])

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    @if ($description)
        <p class="text-sm text-slate-600">{{ $description }}</p>
    @else
        <div></div>
    @endif

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
