<x-dashboard.layout title="Produk iThings" header="Katalog Produk iThings">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <form method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari produk..."
                class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#002F49] text-white text-sm font-semibold">Cari</button>
        </form>
        <a href="{{ route('dashboard.admin.ithings-products.create') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-semibold">
            + Tambah Produk
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Produk</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Harga</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($product->photo)
                                        <img src="{{ asset('storage/'.$product->photo) }}" alt="{{ $product->name }}"
                                            class="w-11 h-11 rounded-lg object-cover border border-slate-200">
                                    @endif
                                    <div>
                                        <div class="font-semibold text-[#002F49]">{{ $product->name }}</div>
                                        @if ($product->size)
                                            <div class="text-xs text-slate-500">Ukuran: {{ $product->size }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $product->category?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 font-semibold text-[#002F49]">{{ $product->formatted_price }}</td>
                            <td class="px-5 py-3.5">
                                @if ($product->status)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Tersedia</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Habis</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('dashboard.admin.ithings-products.edit', $product) }}"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700">Edit</a>
                                <form method="POST" action="{{ route('dashboard.admin.ithings-products.destroy', $product) }}" class="inline"
                                    onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada produk iThings.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        <x-dashboard.pagination :paginator="$products" />
    </div>
</x-dashboard.layout>
