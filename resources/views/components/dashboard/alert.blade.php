@if (session('message'))
    @php
        $type = session('type', 'success');
        $classes = match ($type) {
            'danger', 'error' => 'bg-red-50 border-red-200 text-red-800',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
            default => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        };
    @endphp
    <div x-data="{ show: true }" x-show="show"
        class="mb-6 rounded-2xl border px-4 py-3 flex items-center justify-between gap-4 text-sm font-semibold {{ $classes }}">
        <span>{{ session('message') }}</span>
        <button type="button" @click="show = false" class="opacity-60 hover:opacity-100">✕</button>
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 rounded-2xl border bg-red-50 border-red-200 text-red-800 px-4 py-3 text-sm">
        <div class="font-bold mb-1">Periksa kembali input Anda:</div>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
