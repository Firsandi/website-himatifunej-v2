@if (session('message'))
    @php
        $type = session('type', 'success');
        $classes = match ($type) {
            'danger', 'error' => 'bg-[#F9ECEA] border-[#8C2518]/25 text-[#8C2518]',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
            default => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        };
        $icon = match ($type) {
            'danger', 'error' => '!',
            'warning' => '!',
            default => '✓',
        };
    @endphp
    <div x-data="{ show: true }" x-show="show" x-transition
        class="mb-6 rounded-[24px] border px-5 py-3.5 flex items-center justify-between gap-4 text-sm font-semibold shadow-xs {{ $classes }}">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-6 h-6 rounded-full bg-current/15 flex items-center justify-center text-xs font-bold shrink-0">{{ $icon }}</span>
            <span>{{ session('message') }}</span>
        </div>
        <button type="button" @click="show = false" class="opacity-60 hover:opacity-100 font-bold cursor-pointer shrink-0">✕</button>
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 rounded-[24px] border bg-[#F9ECEA] border-[#8C2518]/25 text-[#8C2518] px-5 py-4 text-sm shadow-xs">
        <div class="font-bold mb-1">Periksa kembali input Anda:</div>
        <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
