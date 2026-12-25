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

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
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
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Harga Jual (Rp)</label>
                    <input type="number" name="price" min="0" value="{{ old('price', $product->price ?? 0) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Harga Coret (Opsional)</label>
                    <input type="number" name="compare_price" min="0" value="{{ old('compare_price', $product->compare_price) }}"
                        placeholder="Harus lebih besar"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Badge Produk (Opsional)</label>
                <input type="text" name="badge_label" value="{{ old('badge_label', $product->badge_label) }}" maxlength="40"
                    placeholder="Contoh: Terlaris, Baru, Early Bird"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Ukuran / Varian Ringkas</label>
                <input type="text" name="size" value="{{ old('size', $product->size) }}" placeholder="S, M, L, XL (pisahkan dengan koma)"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                <p class="text-xs text-[#5F6368] mt-1">Dipakai untuk varian sederhana tanpa biaya tambahan. Jika produk punya tambahan harga (misal 2XL +5k, Lengan Panjang +5k) atau pilihan isi Bundle A/B/C, gunakan <strong>Grup Opsi &amp; Tambahan Harga</strong> di bawah.</p>
            </div>

            <!-- Dynamic Option Groups Builder (Surcharges & Bundle Slots) -->
            @php
                $initialOptionGroups = old('option_groups_json')
                    ? (json_decode((string) old('option_groups_json'), true) ?: [])
                    : $product->normalizedOptionGroups();
            @endphp
            <div class="rounded-2xl border border-[#DDD4C0] bg-[#FAF5EB]/70 p-4 space-y-3"
                x-data="{
                    groups: @js($initialOptionGroups),
                    addGroup() {
                        this.groups.push({ name: '', required: true, choices: [{ label: '', extra_price: 0 }] });
                    },
                    removeGroup(idx) {
                        this.groups.splice(idx, 1);
                    },
                    addChoice(gIdx) {
                        this.groups[gIdx].choices.push({ label: '', extra_price: 0 });
                    },
                    removeChoice(gIdx, cIdx) {
                        this.groups[gIdx].choices.splice(cIdx, 1);
                    },
                    applyShirtPreset() {
                        this.groups = [
                            {
                                name: 'Size',
                                required: true,
                                choices: [
                                    { label: 'S', extra_price: 0 },
                                    { label: 'M', extra_price: 0 },
                                    { label: 'L', extra_price: 0 },
                                    { label: 'XL', extra_price: 0 },
                                    { label: '2XL', extra_price: 5000 },
                                    { label: '3XL', extra_price: 10000 }
                                ]
                            },
                            {
                                name: 'Model Lengan',
                                required: true,
                                choices: [
                                    { label: 'Lengan Pendek', extra_price: 0 },
                                    { label: 'Lengan Panjang', extra_price: 5000 }
                                ]
                            }
                        ];
                    },
                    applyBundlePreset() {
                        this.groups = [
                            { name: 'Desain T-Shirt', required: true, choices: [{ label: 'TS 01', extra_price: 0 }, { label: 'TS 02 B', extra_price: 0 }, { label: 'TS 02 W', extra_price: 0 }] },
                            { name: 'Size T-Shirt', required: true, choices: [{ label: 'S', extra_price: 0 }, { label: 'M', extra_price: 0 }, { label: 'L', extra_price: 0 }, { label: 'XL', extra_price: 0 }, { label: '2XL', extra_price: 5000 }, { label: '3XL', extra_price: 10000 }] },
                            { name: 'Model T-Shirt', required: true, choices: [{ label: 'Lengan Pendek', extra_price: 0 }, { label: 'Lengan Panjang', extra_price: 5000 }] },
                            { name: 'Desain Tumbler', required: true, choices: [{ label: 'TR 01', extra_price: 0 }, { label: 'TR 02', extra_price: 0 }, { label: 'TR 03', extra_price: 0 }] }
                        ];
                    }
                }">
                <input type="hidden" name="option_groups_json" :value="JSON.stringify(groups)">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-bold text-[#0B2538]">Grup Opsi, Tambahan Harga &amp; Slot Bundle (Opsional)</div>
                        <p class="text-xs text-[#5F6368]">Tambahan harga otomatis dihitung di server dan tampil langsung saat pembeli memilih opsi.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="applyShirtPreset()" class="px-2.5 py-1 rounded-full bg-white border border-[#DDD4C0] text-[11px] font-bold text-[#0B2538] hover:bg-[#F2ECE0] cursor-pointer">
                            Preset Kaos (Size + Lengan)
                        </button>
                        <button type="button" @click="applyBundlePreset()" class="px-2.5 py-1 rounded-full bg-white border border-[#DDD4C0] text-[11px] font-bold text-[#0B2538] hover:bg-[#F2ECE0] cursor-pointer">
                            Preset Bundle
                        </button>
                        <button type="button" @click="addGroup()" class="px-2.5 py-1 rounded-full bg-[#0B2538] text-[11px] font-bold text-white cursor-pointer">
                            + Grup Opsi
                        </button>
                    </div>
                </div>

                <template x-if="groups.length === 0">
                    <div class="text-xs text-[#5F6368] italic py-2">Belum ada grup opsi tambahan. Klik preset atau "+ Grup Opsi" untuk menambahkan.</div>
                </template>

                <div class="space-y-3">
                    <template x-for="(group, gIdx) in groups" :key="gIdx">
                        <div class="rounded-xl bg-white border border-[#DDD4C0] p-3.5 space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="text" x-model="group.name" placeholder="Nama grup (mis. Size / Model Lengan / Desain Tumbler)"
                                    class="flex-1 min-w-[180px] rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold">
                                <label class="inline-flex items-center gap-1.5 text-xs text-[#102332] cursor-pointer">
                                    <input type="checkbox" x-model="group.required" class="rounded border-slate-300 text-[#8C2518]">
                                    Wajib
                                </label>
                                <button type="button" @click="removeGroup(gIdx)" class="text-xs font-bold text-[#8C2518] hover:underline cursor-pointer">Hapus Grup</button>
                            </div>

                            <div class="space-y-1.5 pl-2 border-l-2 border-[#DDD4C0]">
                                <template x-for="(choice, cIdx) in group.choices" :key="cIdx">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="text" x-model="choice.label" placeholder="Pilihan (mis. 2XL / Lengan Panjang / TS 01)"
                                            class="flex-1 min-w-[140px] rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                        <div class="flex items-center gap-1">
                                            <span class="text-[11px] text-[#5F6368]">+Rp</span>
                                            <input type="number" min="0" step="500" x-model.number="choice.extra_price" placeholder="0"
                                                class="w-24 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                        </div>
                                        <button type="button" @click="removeChoice(gIdx, cIdx)" x-show="group.choices.length > 1"
                                            class="text-xs text-slate-500 hover:text-red-700 cursor-pointer px-1">&times;</button>
                                    </div>
                                </template>
                                <button type="button" @click="addChoice(gIdx)" class="text-[11px] font-bold text-[#0B2538] hover:underline cursor-pointer">
                                    + Tambah Pilihan
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" x-data="{ orderType: '{{ old('order_type', $product->order_type ?? 'po') }}' }">
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Tipe Pemesanan</label>
                    <select name="order_type" x-model="orderType" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="po">Pre-Order (PO)</option>
                        <option value="ready">Ready Stock</option>
                    </select>
                </div>
                <div x-show="orderType === 'ready'" x-cloak>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Sisa Stok (Opsional)</label>
                    <input type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}" placeholder="Kosongkan jika tak terbatas"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Deskripsi</label>
                <textarea name="description" rows="4" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('description', $product->description) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Foto Produk Utama</label>
                <x-dashboard.file-input name="photo" accept="image/*" button-label="Pilih Foto" hint="JPG/PNG maks 2 MB" />
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Galeri Tambahan (Opsional, maks. 5 foto)</label>
                <input type="file" name="gallery_photos[]" accept="image/*" multiple
                    class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0B2538] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white">
                @if ($isEdit && is_array($product->gallery_photos) && count($product->gallery_photos) > 0)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-3">
                        @foreach ($product->gallery_photos as $path)
                            <label class="relative rounded-xl border border-slate-200 overflow-hidden bg-slate-50 cursor-pointer block">
                                <img src="{{ asset('storage/'.$path) }}" alt="Galeri" class="w-full h-24 object-cover">
                                <span class="flex items-center gap-1.5 px-2 py-1 text-[11px] font-semibold text-red-700 bg-white/95">
                                    <input type="checkbox" name="remove_gallery_photos[]" value="{{ $path }}" class="rounded border-slate-300 text-red-600">
                                    Hapus
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Gambar Panduan Ukuran / Size Chart (Opsional)</label>
                <x-dashboard.file-input name="size_chart_photo" accept="image/*" button-label="Pilih Size Chart" hint="JPG/PNG maks 2 MB" />
                @if ($isEdit && $product->size_chart_photo)
                    <div class="mt-2 flex items-center gap-3">
                        <img src="{{ asset('storage/'.$product->size_chart_photo) }}" alt="Size chart" class="h-16 rounded-lg border border-slate-200 object-contain">
                        <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-700 cursor-pointer">
                            <input type="checkbox" name="remove_size_chart" value="1" class="rounded border-slate-300 text-red-600">
                            Hapus size chart saat ini
                        </label>
                    </div>
                @endif
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Model 3D Interaktif (.glb, Opsional)</label>
                <input type="file" name="model_3d" accept=".glb,model/gltf-binary"
                    class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0B2538] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white">
                <p class="text-xs text-[#5F6368] mt-1">Format <code>.glb</code> (maks. 15 MB) untuk pratinjau putar 360° di halaman detail produk.</p>
                @if ($isEdit && $product->model_3d)
                    <div class="mt-2 flex items-center gap-3">
                        <span class="inline-flex items-center rounded-full bg-[#0B2538]/10 px-3 py-1 text-xs font-semibold text-[#0B2538]">
                            File 3D terpasang ({{ basename($product->model_3d) }})
                        </span>
                        <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-700 cursor-pointer">
                            <input type="checkbox" name="remove_model_3d" value="1" class="rounded border-slate-300 text-red-600">
                            Hapus model 3D
                        </label>
                    </div>
                @endif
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
