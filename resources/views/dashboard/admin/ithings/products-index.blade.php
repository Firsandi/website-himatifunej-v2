<x-dashboard.layout title="Produk iThings" header="Katalog Produk iThings">
    <x-dashboard.page-header
        eyebrow="Layanan & Merchandise"
        title="Katalog iThings"
        description="Kelola produk merchandise resmi HIMATIF, harga, stok, dan kategori iThings.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.ithings-products.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Produk
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="dash-card p-4 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari produk..."
                class="flex-1 min-w-[220px] dash-input py-2">
            <button type="submit" class="dash-btn dash-btn-secondary py-2">Cari</button>
            @if ($search !== '')
                <a href="{{ route('dashboard.admin.ithings-products.index') }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            @endif
        </form>
    </div>

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Produk</th>
                        <th class="dash-th">Kategori</th>
                        <th class="dash-th">Tipe / Stok</th>
                        <th class="dash-th">Harga</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2ECE0]">
                    @forelse ($products as $product)
                        <tr class="dash-tr">
                            <td class="dash-td">
                                <div class="flex items-center gap-3">
                                    @if ($product->photo)
                                        <img src="{{ asset('storage/'.$product->photo) }}" alt="{{ $product->name }}"
                                            class="w-11 h-11 rounded-xl object-cover border border-[#DDD4C0]/70 shrink-0">
                                    @else
                                        <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 text-xs font-extrabold flex items-center justify-center shrink-0">
                                            IT
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#0B2538] truncate">{{ $product->name }}</div>
                                        @if ($product->size)
                                            <div class="text-xs text-[#5F6368]">Ukuran: {{ $product->size }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="dash-td text-[#5F6368]">{{ $product->category?->name ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $product->order_type === 'ready' ? 'dash-badge-info' : 'dash-badge-warning' }}">
                                    {{ $product->order_type_label }}
                                </span>
                                @if ($product->order_type === 'ready' && $product->stock !== null)
                                    <div class="text-xs text-[#5F6368] mt-1">Stok: {{ $product->stock }}</div>
                                @endif
                            </td>
                            <td class="dash-td font-bold text-[#0B2538]">{{ $product->formatted_price }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $product->status ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $product->status ? 'Tersedia' : 'Habis' }}
                                </span>
                            </td>
                            <td class="dash-td text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('dashboard.admin.ithings-products.edit', $product) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                <form method="POST" action="{{ route('dashboard.admin.ithings-products.destroy', $product) }}" class="inline"
                                    data-confirm="Hapus produk ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-[#5F6368]">Belum ada produk iThings.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$products" />
</x-dashboard.layout>
