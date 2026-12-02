<x-dashboard.layout title="Konten Halaman" header="Pengaturan Konten Halaman">
    <x-dashboard.page-header
        eyebrow="Pengaturan Website"
        title="Konten Halaman"
        description="Sesuaikan teks hero, profil singkat HIMATIF, tautan media sosial, dan informasi kontak dalam format JSON." />

    <div class="space-y-5">
        @forelse ($settings as $setting)
            <form method="POST" action="{{ route('dashboard.admin.site-settings.update', $setting) }}"
                class="dash-card p-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#F2ECE0]">
                    <div>
                        <span class="dash-badge dash-badge-danger uppercase tracking-wider text-[10px]">{{ $setting->group }}</span>
                        <h3 class="text-base font-extrabold text-[#0B2538] mt-1 font-mono">{{ $setting->key }}</h3>
                    </div>
                    <button type="submit" class="dash-btn-sm dash-btn-secondary px-4 py-2">
                        Simpan Perubahan
                    </button>
                </div>

                <div>
                    <label class="dash-label">Label</label>
                    <input type="text" name="label" value="{{ $setting->label }}" required class="dash-input py-2">
                </div>

                <div>
                    <label class="dash-label">Data (JSON)</label>
                    <textarea name="data_json" rows="6" required
                        class="w-full font-mono text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 bg-[#F2ECE0]/60">{{ json_encode($setting->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</textarea>
                </div>
            </form>
        @empty
            <div class="dash-card p-10 text-center text-[#5F6368] text-sm">
                Belum ada pengaturan konten halaman.
            </div>
        @endforelse
    </div>
</x-dashboard.layout>
