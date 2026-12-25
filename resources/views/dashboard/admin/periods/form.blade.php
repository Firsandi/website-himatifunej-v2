<x-dashboard.layout title="Edit Kabinet Periode" header="Edit Kabinet Periode">
    <div class="bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6 max-w-2xl">
        <form action="{{ route('dashboard.admin.periods.update', $period) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="rounded-xl bg-[#FAF8F4] border border-[#DDD4C0]/70 p-4 space-y-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#5F6368] mb-1">Nama Periode (Otomatis)</label>
                    <input type="text" value="{{ $period->name }}" disabled
                        class="w-full rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-semibold text-[#102332] cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#5F6368] mb-1">Slug / Tahun Awal (Otomatis)</label>
                    <input type="text" value="{{ $period->slug }}" disabled
                        class="w-full rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-mono text-[#102332] cursor-not-allowed">
                </div>

                <p class="text-xs text-[#5F6368]">
                    Nama periode dan tahun dikunci otomatis oleh sistem untuk mencegah kesalahan penulisan.
                </p>
            </div>

            <div>
                <label class="block text-sm font-bold text-[#102332] mb-1.5">Nama Kabinet (Opsional)</label>
                <input type="text" name="cabinet_name" value="{{ old('cabinet_name', $period->cabinet_name) }}"
                    placeholder="Contoh: Kabinet Sinergi"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                @error('cabinet_name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            @if ($period->is_active)
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-800 font-medium">
                    Periode ini sedang berstatus <strong>Aktif</strong>. Untuk mengganti periode aktif, gunakan tombol <strong>Set Aktif</strong> pada periode lain di halaman daftar periode.
                </div>
            @elseif (auth()->user()?->canManageCriticalSystem())
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', false))
                        class="rounded border-slate-300 text-[#8C2518]">
                    <span>Jadikan periode aktif sekarang</span>
                </label>
            @endif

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
