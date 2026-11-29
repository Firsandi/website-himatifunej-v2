@props([
    'name',
    'accept' => null,
    'required' => false,
    'hint' => null,
    'buttonLabel' => 'Pilih File',
])

<div x-data="{ fileName: '' }" class="space-y-1.5">
    <label class="flex items-center gap-3 w-full rounded-xl border border-slate-300 bg-slate-50 hover:border-[#002F49] px-3 py-2 cursor-pointer transition">
        <span class="px-3 py-1.5 rounded-lg bg-[#002F49] text-white text-xs font-bold shrink-0">
            {{ $buttonLabel }}
        </span>
        <span class="text-xs text-slate-600 truncate" x-text="fileName || 'Belum ada file dipilih'"></span>
        <input type="file" name="{{ $name }}"
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($required) required @endif
            @change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''"
            {{ $attributes->merge(['class' => 'hidden']) }}>
    </label>
    @if ($hint)
        <p class="text-[11px] text-slate-500">{{ $hint }}</p>
    @endif
</div>
