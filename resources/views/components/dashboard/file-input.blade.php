@props([
    'name',
    'accept' => null,
    'required' => false,
    'hint' => null,
    'buttonLabel' => 'Pilih File',
    'placeholder' => 'Klik untuk unggah atau pilih file',
])

<div x-data="{
        fileName: '',
        previewUrl: null,
        handleFile(event) {
            const file = event.target.files[0];
            this.fileName = file ? file.name : '';
            if (file && file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => { this.previewUrl = e.target.result; };
                reader.readAsDataURL(file);
            } else {
                this.previewUrl = null;
            }
        }
    }" class="space-y-1.5">
    <label class="group flex items-center gap-3.5 w-full rounded-[20px] border-[1.5px] border-dashed border-[#DDD4C0] hover:border-[#0B2538] bg-[#FAF5EB] hover:bg-white px-4 py-3.5 cursor-pointer transition">
        <template x-if="previewUrl">
            <img :src="previewUrl" alt="Preview" class="w-11 h-11 rounded-xl object-cover border border-[#DDD4C0] shrink-0">
        </template>
        <template x-if="!previewUrl">
            <span class="w-11 h-11 rounded-full bg-[#E6DEC8] group-hover:bg-[#0B2538] text-[#0B2538] group-hover:text-white flex items-center justify-center shrink-0 transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0-12l-4 4m4-4l4 4" />
                </svg>
            </span>
        </template>

        <div class="min-w-0 flex-1">
            <div class="text-xs font-semibold text-[#102332] truncate" x-text="fileName || '{{ $placeholder }}'"></div>
            @if ($hint)
                <div class="text-[11px] text-[#5F6368] mt-0.5 truncate">{{ $hint }}</div>
            @endif
        </div>

        <span class="px-3.5 py-1.5 rounded-full bg-[#0B2538] text-white text-xs font-semibold shrink-0">
            {{ $buttonLabel }}
        </span>

        <input type="file" name="{{ $name }}"
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($required) required @endif
            @change="handleFile($event)"
            {{ $attributes->merge(['class' => 'hidden']) }}>
    </label>
</div>
