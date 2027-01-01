<x-dashboard.layout title="Konten Website" header="Konten Website">
    <x-dashboard.page-header
        eyebrow="Berita & Web"
        title="Konten Website"
        help="site-settings"
        description="Ubah judul, deskripsi, dan informasi yang tampil di halaman depan website HIMATIF dengan mudah tanpa perlu mengedit kode." />

    <div class="space-y-5">
        @forelse ($settings as $setting)
            @php
                $rawData = is_array($setting->data) ? $setting->data : [];
                $visualFields = [];
                $canUseVisual = count($rawData) > 0;

                foreach ($rawData as $fieldKey => $fieldVal) {
                    if (is_array($fieldVal) && array_key_exists('content', $fieldVal) && ! is_array($fieldVal['content'])) {
                        $content = (string) ($fieldVal['content'] ?? '');
                        $type = (string) ($fieldVal['type'] ?? 'string');
                        $visualFields[] = [
                            'key' => (string) $fieldKey,
                            'label' => (string) ($fieldVal['name'] ?? \Illuminate\Support\Str::headline((string) $fieldKey)),
                            'content' => $content,
                            'multiline' => $type === 'text' || str_contains($content, "\n") || mb_strlen($content) > 90,
                        ];
                    } elseif (! is_array($fieldVal)) {
                        $content = (string) ($fieldVal ?? '');
                        $visualFields[] = [
                            'key' => (string) $fieldKey,
                            'label' => \Illuminate\Support\Str::headline((string) $fieldKey),
                            'content' => $content,
                            'multiline' => str_contains($content, "\n") || mb_strlen($content) > 90,
                        ];
                    } else {
                        $canUseVisual = false;
                        break;
                    }
                }
            @endphp

            <form method="POST" action="{{ route('dashboard.admin.site-settings.update', $setting) }}"
                x-data="{ mode: @js($canUseVisual ? 'visual' : 'json') }"
                class="dash-card p-5 sm:p-6 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="editor_mode" :value="mode">

                <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-[#F2ECE0]">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="dash-badge dash-badge-danger uppercase tracking-wider text-[10px]">{{ $setting->group }}</span>
                            <span class="text-[11px] font-mono text-[#5F6368]">{{ $setting->key }}</span>
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold text-[#0B2538] mt-1">{{ $setting->label }}</h3>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($canUseVisual)
                            <button type="button"
                                @click="mode = mode === 'visual' ? 'json' : 'visual'"
                                class="dash-btn-sm dash-btn-soft cursor-pointer">
                                <span x-text="mode === 'visual' ? 'Mode JSON' : 'Mode Form'"></span>
                            </button>
                        @endif
                        <button type="submit" class="dash-btn-sm dash-btn-secondary px-4 py-2 cursor-pointer">
                            Simpan Perubahan
                        </button>
                    </div>
                </div>

                <div>
                    <label class="dash-label">Nama Bagian</label>
                    <input type="text" name="label" value="{{ $setting->label }}" required class="dash-input py-2">
                </div>

                @if ($canUseVisual)
                    <div x-show="mode === 'visual'" class="space-y-3.5">
                        @foreach ($visualFields as $vf)
                            <div>
                                <label class="dash-label">{{ $vf['label'] }}</label>
                                @if ($vf['multiline'])
                                    <textarea name="fields[{{ $vf['key'] }}]" rows="4"
                                        :disabled="mode !== 'visual'"
                                        class="dash-input w-full text-sm leading-relaxed">{{ $vf['content'] }}</textarea>
                                @else
                                    <input type="text" name="fields[{{ $vf['key'] }}]" value="{{ $vf['content'] }}"
                                        :disabled="mode !== 'visual'"
                                        class="dash-input w-full text-sm py-2.5">
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                <div x-show="mode === 'json'" @if ($canUseVisual) x-cloak @endif>
                    <label class="dash-label">Data (JSON Lanjutan)</label>
                    <textarea name="data_json" rows="6" :disabled="mode !== 'json'" :required="mode === 'json'"
                        class="w-full font-mono text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 bg-[#F2ECE0]/60">{{ json_encode($setting->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</textarea>
                    <p class="text-[11px] text-[#5F6368] mt-1">Khusus pengguna teknis / PEMTEK. Pastikan tanda kutip dan koma JSON valid.</p>
                </div>
            </form>
        @empty
            <div class="dash-card p-10 text-center text-[#5F6368] text-sm">
                Belum ada pengaturan konten halaman.
            </div>
        @endforelse
    </div>
</x-dashboard.layout>
