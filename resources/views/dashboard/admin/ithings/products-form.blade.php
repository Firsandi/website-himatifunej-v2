@php
    $isEdit = $product->exists;
    $action = $isEdit
        ? route('dashboard.admin.ithings-products.update', $product)
        : route('dashboard.admin.ithings-products.store');
@endphp

<x-dashboard.layout :title="$isEdit ? 'Edit Produk iThings' : 'Tambah Produk iThings'" :header="$isEdit ? 'Edit Produk iThings' : 'Tambah Produk iThings'">
    <div class="max-w-2xl bg-white rounded-2xl border border-[#DDD4C0]/70 p-6">
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Nama Produk</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Kategori</label>
                    <select name="category_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Harga (Rp)</label>
                    <input type="number" name="price" min="0" value="{{ old('price', $product->price ?? 0) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Ukuran / Varian</label>
                <input type="text" name="size" value="{{ old('size', $product->size) }}" placeholder="S, M, L, XL"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Deskripsi</label>
                <textarea name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('description', $product->description) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Foto Produk</label>
                <x-dashboard.file-input name="photo" accept="image/*" button-label="Pilih Foto" hint="JPG/PNG maks 2 MB" />
            </div>

            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                <input type="checkbox" name="status" value="1" {{ old('status', $product->status) ? 'checked' : '' }}
                    class="rounded border-slate-300 text-[#8C2518]">
                <span class="text-sm font-medium text-[#102332]">Produk Tersedia</span>
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#8C2518] hover:bg-[#740a13] text-white text-sm font-semibold">
                    Simpan Produk
                </button>
                <a href="{{ route('dashboard.admin.ithings-products.index') }}"
                    class="px-5 py-2.5 rounded-xl border border-slate-300 text-[#102332] text-sm font-semibold">Batal</a>
            </div>
        </form>
    </div>
</x-dashboard.layout>
