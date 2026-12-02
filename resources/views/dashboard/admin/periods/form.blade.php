<x-dashboard.layout :title="$period->exists ? 'Edit Periode' : 'Tambah Periode'" :header="$period->exists ? 'Edit Periode' : 'Tambah Periode'">
    <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 max-w-2xl">
        <form action="{{ $period->exists ? route('dashboard.admin.periods.update', $period) : route('dashboard.admin.periods.store') }}"
            method="POST" class="space-y-5">
            @csrf
            @if ($period->exists) @method('PUT') @endif

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Nama Periode</label>
                <input type="text" name="name" value="{{ old('name', $period->name) }}" required
                    placeholder="Contoh: HIMATIF PERIODE 2026 / 2027"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Slug / Tahun Awal</label>
                <input type="text" name="slug" value="{{ old('slug', $period->slug) }}" required
                    placeholder="Contoh: 2026"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Nama Kabinet (Opsional)</label>
                <input type="text" name="cabinet_name" value="{{ old('cabinet_name', $period->cabinet_name) }}"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $period->is_active))
                    class="rounded border-slate-300 text-[#8C2518]">
                <span>Jadikan periode aktif sekarang</span>
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] text-white text-sm font-bold cursor-pointer">
                    Simpan
                </button>
                <a href="{{ route('dashboard.admin.periods.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-dashboard.layout>
