<x-dashboard.layout title="Produk iThings" header="Katalog Produk iThings">
    <x-dashboard.page-header
        eyebrow="Layanan & Merchandise"
        title="Katalog iThings"
        help="ithings-products"
        description="Kelola produk merchandise resmi HIMATIF, harga, stok, dan kategori iThings.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.ithings-products.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Produk
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <x-dashboard.filter-bar
        :action="route('dashboard.admin.ithings-products.index')"
        :search-value="$search"
        search-placeholder="Cari nama produk..."
        :reset-url="route('dashboard.admin.ithings-products.index')"
        :has-filters="false" />

    <!-- Mobile Stacked Cards (< md) -->
    <div class="md:hidden space-y-3 mb-4">
        @forelse ($products as $product)
            <div class="dash-card p-3.5 space-y-2.5">
                <div class="flex items-start gap-3">
                    @if ($product->photo)
                        <img src="{{ asset('storage/'.$product->photo) }}" alt="{{ $product->name }}"
                            class="w-12 h-12 rounded-xl object-cover border border-[#DDD4C0]/70 shrink-0">
                    @else
                        <div class="w-12 h-12 rounded-xl bg-[#FAF5EB] text-[#8C2518] text-xs font-extrabold flex items-center justify-center border border-[#DDD4C0] shrink-0">
                            IT
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="font-bold text-sm text-[#0B2538] leading-snug">{{ $product->name }}</div>
                            <span class="dash-badge {{ $product->status ? 'dash-badge-success' : 'dash-badge-neutral' }} shrink-0">
                                {{ $product->status ? 'Tersedia' : 'Habis' }}
                            </span>
                        </div>
                        <div class="text-xs font-extrabold text-[#8C2518] mt-0.5">{{ $product->formatted_price }}</div>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                            @if ($product->category?->name)
                                <span class="dash-badge dash-badge-neutral">{{ $product->category->name }}</span>
                            @endif
                            <span class="dash-badge {{ $product->order_type === 'ready' ? 'dash-badge-info' : 'dash-badge-warning' }}">
                                {{ $product->order_type_label }}
                            </span>
                            @if ($product->order_type === 'ready' && $product->stock !== null)
                                <span class="text-[11px] font-semibold text-[#5F6368]">Stok: {{ $product->stock }}</span>
                            @endif
                            @if ($product->size)
                                <span class="text-[11px] text-[#5F6368]">Ukuran: {{ $product->size }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-[#F2ECE0]">
                    <a href="{{ route('dashboard.admin.ithings-products.edit', $product) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                    <form method="POST" action="{{ route('dashboard.admin.ithings-products.destroy', $product) }}" class="inline"
                        data-confirm="Hapus produk ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="dash-card p-6 text-center text-sm text-[#5F6368]">Belum ada produk iThings.</div>
        @endforelse
    </div>

    <div class="hidden md:block dash-table-wrap">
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
