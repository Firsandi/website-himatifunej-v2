<x-dashboard.layout title="Kategori iThings" header="Kategori Produk iThings">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Nama Kategori</th>
                        <th class="px-5 py-3.5 text-center">Produk</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr x-data="{ editing: false }">
                            <td class="px-5 py-3.5">
                                <span x-show="!editing" class="font-semibold text-[#002F49]">{{ $category->name }}</span>
                                <form x-show="editing" x-cloak method="POST"
                                    action="{{ route('dashboard.admin.ithings-categories.update', $category) }}" class="flex gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $category->name }}" required
                                        class="rounded-lg border border-slate-300 px-3 py-1 text-sm">
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-[#002F49] text-white text-xs font-semibold">Simpan</button>
                                    <button type="button" @click="editing = false" class="px-2 py-1 text-xs text-slate-500">Batal</button>
                                </form>
                            </td>
                            <td class="px-5 py-3.5 text-center">{{ $category->products_count }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <button type="button" @click="editing = !editing"
                                    class="px-3 py-1 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('dashboard.admin.ithings-categories.destroy', $category) }}" class="inline"
                                    onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 rounded-lg border border-red-200 text-red-600 text-xs font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-slate-500">Belum ada kategori iThings.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit">
            <h3 class="text-base font-bold text-[#002F49] mb-4">Tambah Kategori</h3>
            <form method="POST" action="{{ route('dashboard.admin.ithings-categories.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Kategori</label>
                    <input type="text" name="name" required placeholder="Contoh: Jaket Himpunan"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-semibold">
                    + Simpan Kategori
                </button>
            </form>
        </div>
    </div>

    <div class="mt-4">
        <x-dashboard.pagination :paginator="$categories" />
    </div>
</x-dashboard.layout>
