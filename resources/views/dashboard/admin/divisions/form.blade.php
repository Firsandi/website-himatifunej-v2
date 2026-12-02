<x-dashboard.layout :title="$division->exists ? 'Edit Divisi' : 'Tambah Divisi'" :header="$division->exists ? 'Edit Divisi' : 'Tambah Divisi'">
    <div class="max-w-2xl bg-white rounded-2xl border border-[#DDD4C0]/70 shadow-sm p-6">
        <form action="{{ $division->exists ? route('dashboard.admin.divisions.update', $division) : route('dashboard.admin.divisions.store') }}"
            method="POST" class="space-y-5">
            @csrf
            @if ($division->exists) @method('PUT') @endif

            <div>
                <label for="name" class="block text-sm font-bold text-[#102332] mb-1.5">Nama Divisi</label>
                <input id="name" type="text" name="name" value="{{ old('name', $division->name) }}" required
                    placeholder="Contoh: Media dan Teknologi"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="short_name" class="block text-sm font-bold text-[#102332] mb-1.5">Singkatan</label>
                    <input id="short_name" type="text" name="short_name" value="{{ old('short_name', $division->short_name) }}"
                        placeholder="Contoh: MEDIATEK"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    @error('short_name')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="sort_order" class="block text-sm font-bold text-[#102332] mb-1.5">Urutan Tampil</label>
                    <input id="sort_order" type="number" name="sort_order" min="0"
                        value="{{ old('sort_order', $division->sort_order ?? 0) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    @error('sort_order')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="parent_id" class="block text-sm font-bold text-[#102332] mb-1.5">Divisi Induk (Opsional)</label>
                <select id="parent_id" name="parent_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    <option value="">-- Tidak ada (Divisi Utama) --</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $division->parent_id) === (string) $parent->id)>
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </select>
                @error('parent_id')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-bold text-[#102332] mb-1.5">Deskripsi</label>
                <textarea id="description" name="description" rows="4"
                    placeholder="Deskripsi singkat tugas & fungsi divisi"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">{{ old('description', $division->description) }}</textarea>
                @error('description')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#102332] cursor-pointer">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $division->exists ? $division->is_active : true))
                    class="rounded border-slate-300 text-[#8C2518]">
                <span>Aktif ditampilkan</span>
            </label>

            <div class="pt-2 flex items-center gap-3">
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#721D13] text-white text-sm font-bold cursor-pointer transition">
                    Simpan Divisi
                </button>
                <a href="{{ route('dashboard.admin.divisions.index') }}"
                    class="px-5 py-2.5 rounded-xl bg-slate-100 text-[#102332] text-sm font-bold">
                    Kembali
                </a>
            </div>
        </form>
    </div>
</x-dashboard.layout>
