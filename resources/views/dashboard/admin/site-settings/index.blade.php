<x-dashboard.layout title="Konten Website" header="Konten Website">
    <x-dashboard.page-header
        eyebrow="Berita & Web"
        title="Konten Website"
        help="site-settings"
        description="Ubah judul, deskripsi, dan informasi yang tampil di halaman depan website HIMATIF dengan mudah tanpa perlu mengedit kode." />

    <div class="space-y-5">
        <!-- Foto BPH Halaman Beranda (3 Slot) -->
        <div class="dash-card p-5 sm:p-6 space-y-5"
            x-data="{
                saving: false,
                toast: null,
                toastType: 'success',
                toastTimer: null,
                previews: {
                    hero: @js($homeBphPhotos['hero']['url']),
                    activities: @js($homeBphPhotos['activities']['url']),
                    vision_mission: @js($homeBphPhotos['vision_mission']['url']),
                },
                defaults: {
                    hero: @js($homeBphPhotos['hero']['default_url']),
                    activities: @js($homeBphPhotos['activities']['default_url']),
                    vision_mission: @js($homeBphPhotos['vision_mission']['default_url']),
                },
                isCustom: {
                    hero: @js($homeBphPhotos['hero']['is_custom']),
                    activities: @js($homeBphPhotos['activities']['is_custom']),
                    vision_mission: @js($homeBphPhotos['vision_mission']['is_custom']),
                },
                resets: { hero: false, activities: false, vision_mission: false },
                showToast(msg, type = 'success') {
                    this.toast = msg;
                    this.toastType = type;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toast = null; }, 4000);
                },
                onFileChange(slot, event) {
                    const file = event.target.files?.[0];
                    if (!file) return;
                    this.resets[slot] = false;
                    this.previews[slot] = URL.createObjectURL(file);
                },
                markReset(slot, inputEl) {
                    this.resets[slot] = true;
                    this.previews[slot] = this.defaults[slot];
                    if (inputEl) inputEl.value = '';
                },
                async submitPhotos(event) {
                    event.preventDefault();
                    if (this.saving) return;
                    this.saving = true;
                    try {
                        const form = event.target;
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: new FormData(form),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
                            this.showToast(firstError || data?.message || 'Gagal menyimpan foto beranda.', 'error');
                            return;
                        }
                        if (data?.photos) {
                            for (const slot of ['hero', 'activities', 'vision_mission']) {
                                if (data.photos[slot]) {
                                    this.previews[slot] = data.photos[slot].url + '?t=' + Date.now();
                                    this.isCustom[slot] = Boolean(data.photos[slot].is_custom);
                                    this.resets[slot] = false;
                                }
                            }
                        }
                        form.querySelectorAll('input[type=file]').forEach((el) => { el.value = ''; });
                        this.showToast(data?.message || 'Foto BPH halaman beranda berhasil diperbarui.', 'success');
                    } catch (e) {
                        this.showToast('Koneksi gagal saat menyimpan foto. Coba lagi.', 'error');
                    } finally {
                        this.saving = false;
                    }
                }
            }">
            <div x-show="toast" x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-2"
                role="status"
                class="fixed top-20 right-4 sm:right-6 z-50 max-w-sm rounded-2xl border px-4 py-3 shadow-lg flex items-center gap-3 text-sm font-semibold"
                :class="toastType === 'error' ? 'bg-[#F9ECEA] border-[#8C2518]/30 text-[#8C2518]' : 'bg-emerald-50 border-emerald-200 text-emerald-800'">
                <span class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 text-xs font-bold"
                    :class="toastType === 'error' ? 'bg-[#8C2518] text-white' : 'bg-emerald-600 text-white'"
                    x-text="toastType === 'error' ? '!' : '✓'"></span>
                <span x-text="toast" class="flex-1"></span>
                <button type="button" @click="toast = null" aria-label="Tutup" class="opacity-60 hover:opacity-100 cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('dashboard.admin.site-settings.home-bph-photos') }}"
                enctype="multipart/form-data" @submit="submitPhotos($event)" class="space-y-5">
                @csrf

                <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-[#F2ECE0]">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="dash-badge dash-badge-danger uppercase tracking-wider text-[10px]">beranda</span>
                            <span class="text-[11px] font-mono text-[#5F6368]">home_bph_photos</span>
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold text-[#0B2538] mt-1">Foto BPH Halaman Beranda</h3>
                        <p class="text-xs text-[#5F6368] mt-0.5">
                            Ganti 3 foto BPH yang tampil di halaman utama tanpa ubah kode. Disarankan pakai <strong>PNG/WebP transparan (tanpa background)</strong>, maks 5 MB per foto.
                        </p>
                    </div>
                    <button type="submit" :disabled="saving"
                        class="dash-btn-sm dash-btn-secondary px-4 py-2 cursor-pointer disabled:opacity-60 shrink-0">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Foto Beranda'"></span>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($homeBphPhotos as $slot => $meta)
                        <div class="rounded-2xl border border-[#DDD4C0]/80 bg-[#FAF8F4] p-4 flex flex-col justify-between gap-3">
                            <div class="space-y-2.5">
                                <div>
                                    <div class="text-sm font-bold text-[#0B2538]">{{ $meta['label'] }}</div>
                                    <p class="text-[11px] text-[#5F6368] mt-0.5">{{ $meta['hint'] }}</p>
                                </div>

                                <div class="relative h-52 rounded-xl overflow-hidden border border-[#DDD4C0]/70 bg-gradient-to-b from-[#FAF5EB] to-[#0B2538]/90 flex items-end justify-center p-2">
                                    <img :src="previews.{{ $slot }}" alt="{{ $meta['alt'] }}"
                                        class="max-h-full max-w-full object-contain drop-shadow-md">
                                    <span x-show="isCustom.{{ $slot }} && !resets.{{ $slot }}" x-cloak
                                        class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold shadow-xs">
                                        Custom
                                    </span>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-[#5F6368] mb-1">Nama / Keterangan Foto (opsional)</label>
                                    <input type="text" name="{{ $slot }}_alt" value="{{ $meta['alt'] }}"
                                        class="dash-input w-full text-xs py-2 bg-white">
                                </div>
                            </div>

                            <div class="pt-2 border-t border-[#EAE2D3] flex flex-wrap items-center gap-2">
                                <input type="hidden" name="reset_{{ $slot }}" :value="resets.{{ $slot }} ? 1 : 0">
                                <label class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#0B2538] hover:bg-[#163a54] text-white text-xs font-bold cursor-pointer transition flex-1">
                                    <span>Ganti Foto</span>
                                    <input type="file" name="{{ $slot }}_photo" accept="image/png,image/webp,image/jpeg"
                                        x-ref="input_{{ $slot }}"
                                        @change="onFileChange('{{ $slot }}', $event)" class="hidden">
                                </label>
                                <button type="button"
                                    x-show="isCustom.{{ $slot }} || previews.{{ $slot }} !== defaults.{{ $slot }}" x-cloak
                                    @click="markReset('{{ $slot }}', $refs.input_{{ $slot }})"
                                    class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#F9ECEA] border border-[#DDD4C0] text-[#8C2518] text-xs font-bold cursor-pointer transition">
                                    Reset
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </form>
        </div>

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
