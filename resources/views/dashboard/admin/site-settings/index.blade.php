<x-dashboard.layout title="Konten Halaman" header="Pengaturan Konten Halaman">
    <div class="space-y-6">
        @forelse ($settings as $setting)
            <form method="POST" action="{{ route('dashboard.admin.site-settings.update', $setting) }}"
                class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#910E19]">{{ $setting->group }}</span>
                        <h3 class="text-base font-bold text-[#002F49]">{{ $setting->key }}</h3>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] hover:bg-[#001d2e] text-white text-xs font-semibold">
                        Simpan Perubahan
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Label</label>
                    <input type="text" name="label" value="{{ $setting->label }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Data (JSON)</label>
                    <textarea name="data_json" rows="6" required
                        class="w-full font-mono text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 bg-slate-50">{{ json_encode($setting->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</textarea>
                </div>
            </form>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
                Belum ada pengaturan konten halaman.
            </div>
        @endforelse
    </div>
</x-dashboard.layout>
