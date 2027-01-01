<x-dashboard.layout title="Kategori iThings" header="Kategori Produk iThings">
    <x-dashboard.page-header
        eyebrow="Marketplace & Merchandise"
        title="Kategori iThings"
        help="ithings-categories"
        description="Kelola kategori produk merchandise agar pembeli mudah menyaring katalog iThings." />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="dash-card p-6 h-fit">
            <h2 class="text-base font-extrabold text-[#0B2538] mb-4">Tambah Kategori</h2>
            <form method="POST" action="{{ route('dashboard.admin.ithings-categories.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="dash-label">Nama Kategori *</label>
                    <input type="text" name="name" required placeholder="Contoh: Jaket Himpunan" class="dash-input">
                </div>
                <button type="submit" class="w-full dash-btn dash-btn-primary">+ Simpan Kategori</button>
            </form>
        </div>

        <div class="lg:col-span-2">
            <!-- Mobile Stacked Cards (< md) -->
            <div class="md:hidden space-y-2.5">
                @forelse ($categories as $category)
                    <div x-data="{ editing: false }" class="dash-card p-3.5 space-y-2.5">
                        <div x-show="!editing" class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-[#0B2538] truncate">{{ $category->name }}</div>
                                <div class="text-xs text-[#5F6368] mt-0.5">{{ $category->products_count }} produk</div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" @click="editing = true" class="dash-btn-sm dash-btn-outline">Edit</button>
                                <form method="POST" action="{{ route('dashboard.admin.ithings-categories.destroy', $category) }}" class="inline"
                                    data-confirm="Hapus kategori ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
                            </div>
                        </div>
                        <form x-show="editing" x-cloak method="POST"
                            action="{{ route('dashboard.admin.ithings-categories.update', $category) }}" class="space-y-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $category->name }}" required class="dash-input py-2 text-xs">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" @click="editing = false" class="dash-btn-sm dash-btn-soft">Batal</button>
                                <button type="submit" class="dash-btn-sm dash-btn-secondary">Simpan</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="dash-card p-6 text-center text-sm text-[#5F6368]">Belum ada kategori iThings.</div>
                @endforelse
            </div>

            <div class="hidden md:block dash-table-wrap">
                <div class="overflow-x-auto">
                    <table class="dash-table">
                        <thead class="dash-thead">
                            <tr>
                                <th class="dash-th">Nama Kategori</th>
                                <th class="dash-th text-center">Produk</th>
                                <th class="dash-th text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F2ECE0]">
                            @forelse ($categories as $category)
                                <tr x-data="{ editing: false }" class="dash-tr">
                                    <td class="dash-td">
                                        <span x-show="!editing" class="font-bold text-[#0B2538]">{{ $category->name }}</span>
                                        <form x-show="editing" x-cloak method="POST"
                                            action="{{ route('dashboard.admin.ithings-categories.update', $category) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="name" value="{{ $category->name }}" required
                                                class="dash-input py-1.5 text-xs">
                                            <button type="submit" class="dash-btn-sm dash-btn-secondary">Simpan</button>
                                            <button type="button" @click="editing = false" class="dash-btn-sm dash-btn-soft">Batal</button>
                                        </form>
                                    </td>
                                    <td class="dash-td text-center text-[#5F6368]">{{ $category->products_count }}</td>
                                    <td class="dash-td text-right whitespace-nowrap space-x-1.5">
                                        <button type="button" @click="editing = !editing" class="dash-btn-sm dash-btn-outline">Edit</button>
                                        <form method="POST" action="{{ route('dashboard.admin.ithings-categories.destroy', $category) }}" class="inline"
                                            data-confirm="Hapus kategori ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-10 text-center text-[#5F6368]">Belum ada kategori iThings.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$categories" />
</x-dashboard.layout>
