<x-dashboard.layout title="Kategori Berita" header="Kategori Berita">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 h-fit">
            <h2 class="text-base font-extrabold text-[#002F49] mb-4">Tambah Kategori</h2>
            <form action="{{ route('dashboard.admin.categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Nama Kategori</label>
                    <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                </div>
                <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-[#910E19] text-white text-sm font-bold cursor-pointer">
                    Simpan Kategori
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5">Nama Kategori</th>
                        <th class="px-6 py-3.5">Jumlah Berita</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($categories as $category)
                        <tr>
                            <td class="px-6 py-4 font-bold text-slate-900">{{ $category->name }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $category->posts_count }}</td>
                            <td class="px-6 py-4 text-right">
                                <form action="{{ route('dashboard.admin.categories.destroy', $category) }}" method="POST"
                                    onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-bold cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$categories" />
</x-dashboard.layout>
