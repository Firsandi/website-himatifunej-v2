<x-dashboard.layout title="Produk iThings" header="Katalog Produk iThings">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari produk..."
                class="w-full sm:w-64 dash-input py-2">
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Cari</button>
            @if ($search !== '')
                <a href="{{ route('dashboard.admin.ithings-products.index') }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>
        <a href="{{ route('dashboard.admin.ithings-products.create') }}" class="dash-btn dash-btn-primary">
            + Tambah Produk
        </a>
    </div>

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Produk</th>
                        <th class="dash-th">Kategori</th>
                        <th class="dash-th">Harga</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="flex items-center gap-3">
                                    @if ($product->photo)
                                        <img src="{{ asset('storage/'.$product->photo) }}" alt="{{ $product->name }}"
                                            class="w-11 h-11 rounded-xl object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 text-xs font-extrabold flex items-center justify-center shrink-0">
                                            IT
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#002F49] truncate">{{ $product->name }}</div>
                                        @if ($product->size)
                                            <div class="text-xs text-slate-500">Ukuran: {{ $product->size }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="dash-td text-slate-600">{{ $product->category?->name ?? '-' }}</td>
                            <td class="dash-td font-bold text-[#002F49]">{{ $product->formatted_price }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $product->status ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $product->status ? 'Tersedia' : 'Habis' }}
                                </span>
                            </td>
                            <td class="dash-td text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('dashboard.admin.ithings-products.edit', $product) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                <form method="POST" action="{{ route('dashboard.admin.ithings-products.destroy', $product) }}" class="inline"
                                    onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada produk iThings.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$products" />
</x-dashboard.layout>
