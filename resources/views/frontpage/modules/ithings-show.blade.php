<x-frontpage.layout :title="$product->name . ' - iThings'" page-class="ithings-detail">
    @php
        $allPhotos = $product->all_photos;
        $ogImage = $allPhotos[0] ?? asset('img/placeholder/product-image-default.svg');
        $ogDescription = \Illuminate\Support\Str::limit(strip_tags((string) ($product->description ?: 'Produk resmi iThings HIMATIF UNEJ - ' . $product->formatted_price)), 150);
    @endphp
    @push('meta')
        <meta property="og:type" content="product">
        <meta property="og:title" content="{{ $product->name }} - {{ $product->formatted_price }} | iThings HIMATIF">
        <meta property="og:description" content="{{ $ogDescription }}">
        <meta property="og:image" content="{{ $ogImage }}">
        <meta property="og:url" content="{{ url()->current() }}">
    @endpush
    <div class="ithings-header">
        <div class="header-title-section opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
            <span class="ithings-title">iThings</span>
            <span class="ithings-subtitle">PRODUK HIMATIF</span>
        </div>

        <div class="theme-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
            <h1 class="product-show-title">{{ $product->name }}</h1>
            <div class="product-meta">
                <span class="product-category">{{ $product->category?->name ?? 'Umum' }}</span>
                @if ($product->size)
                    <span class="product-size-meta">Ukuran {{ $product->size }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="ithings-wrapper">
        <div class="product-content-section">
            <div class="product-content-grid">
                <div class="product-main-content">
                    <div class="product-detail-card opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate
                        x-data="{
                            photos: @js($allPhotos),
                            activePhoto: @js($allPhotos[0]),
                            showSizeChart: false,
                            copiedShare: false,
                            copyShareLink() {
                                navigator.clipboard?.writeText(window.location.href);
                                this.copiedShare = true;
                                setTimeout(() => this.copiedShare = false, 2000);
                            }
                        }">
                        <div class="product-featured-image">
                            <img loading="lazy" decoding="async" :src="activePhoto" alt="{{ $product->name }}" class="detail-image">
                            <div class="product-status-badge-detail {{ $product->isAvailableForOrder() ? 'status-available' : 'status-unavailable' }}">
                                {{ $product->isAvailableForOrder() ? $product->order_type_label : 'Habis / Belum Tersedia' }}
                            </div>
                            @if ($product->badge_label)
                                <div class="absolute top-[25px] left-[25px] rounded-full bg-[#013049] text-[#FEF9F1] px-4 py-2 text-xs font-extrabold uppercase shadow-lg">
                                    {{ $product->badge_label }}
                                </div>
                            @endif
                        </div>

                        <template x-if="photos.length > 1">
                            <div class="flex gap-2.5 px-6 pt-5 overflow-x-auto">
                                <template x-for="(photo, idx) in photos" :key="idx">
                                    <button type="button" @click="activePhoto = photo"
                                        :class="activePhoto === photo ? 'border-[#910E19] ring-2 ring-[#910E19]/30' : 'border-[#013049]/15 opacity-75 hover:opacity-100'"
                                        class="w-16 h-16 rounded-xl overflow-hidden border-2 shrink-0 bg-white cursor-pointer transition">
                                        <img :src="photo" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                    </button>
                                </template>
                            </div>
                        </template>

                        <div class="product-detail-content opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
                            <div class="product-price-section">
                                @if ($product->formatted_compare_price)
                                    <div class="flex items-center gap-2.5 mb-1">
                                        <span class="text-lg font-bold text-slate-400 line-through">{{ $product->formatted_compare_price }}</span>
                                        <span class="rounded-full bg-[#910E19] text-[#FEF9F1] px-2.5 py-0.5 text-xs font-black">Hemat {{ $product->discount_percent }}%</span>
                                    </div>
                                @endif
                                <h2 class="product-price-large">{{ $product->formatted_price }}</h2>
                                <div class="flex flex-wrap items-center gap-2 mt-3">
                                    @if (($product->sold_count ?? 0) > 0)
                                        <span class="inline-flex items-center rounded-full bg-[#013049]/10 text-[#013049] px-3 py-1 text-xs font-extrabold">
                                            Sudah dipesan {{ (int) $product->sold_count }} pcs
                                        </span>
                                    @endif
                                    @if ($product->size_chart_photo)
                                        <button type="button" @click="showSizeChart = true"
                                            class="inline-flex items-center rounded-full border-2 border-[#013049] text-[#013049] hover:bg-[#013049] hover:text-[#FEF9F1] px-3.5 py-1 text-xs font-extrabold transition cursor-pointer">
                                            Lihat Panduan Ukuran
                                        </button>
                                    @endif
                                    <button type="button" @click="copyShareLink()"
                                        class="inline-flex items-center rounded-full bg-white border border-[#013049]/25 text-[#013049] px-3.5 py-1 text-xs font-extrabold cursor-pointer">
                                        <span x-text="copiedShare ? 'Link Disalin!' : 'Salin Link Produk'"></span>
                                    </button>
                                    <a href="https://wa.me/?text={{ rawurlencode($product->name . ' (' . $product->formatted_price . ') - ' . url()->current()) }}"
                                        target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center rounded-full bg-[#25d366] text-white px-3.5 py-1 text-xs font-extrabold">
                                        Bagikan ke WA
                                    </a>
                                </div>
                            </div>

                            @if ($product->size_chart_photo)
                                <div x-show="showSizeChart" x-cloak @click.self="showSizeChart = false" @keydown.escape.window="showSizeChart = false"
                                    class="fixed inset-0 z-[10000] bg-[#013049]/75 flex items-center justify-center p-4">
                                    <div class="bg-[#FEF9F1] rounded-3xl max-w-2xl w-full p-5 shadow-2xl">
                                        <div class="flex items-center justify-between mb-3">
                                            <h3 class="text-lg font-black text-[#013049] m-0">Panduan Ukuran</h3>
                                            <button type="button" @click="showSizeChart = false" class="rounded-full bg-[#013049] text-[#FEF9F1] px-3 py-1 text-xs font-bold cursor-pointer">Tutup</button>
                                        </div>
                                        <img src="{{ asset('storage/'.$product->size_chart_photo) }}" alt="Panduan ukuran {{ $product->name }}" class="w-full max-h-[75vh] object-contain rounded-xl bg-white">
                                    </div>
                                </div>
                            @endif

                            @if ($product->description)
                                <div class="product-description">
                                    <h3>Deskripsi Produk</h3>
                                    <p>{{ $product->description }}</p>
                                </div>
                            @endif

                            <div class="product-specifications">
                                <h3>Spesifikasi</h3>
                                <table class="spec-table">
                                    <tr>
                                        <td class="spec-label">Status</td>
                                        <td class="spec-value">
                                            <span class="spec-status-badge {{ $product->status ? 'status-available' : 'status-unavailable' }}">
                                                {{ $product->status ? 'Tersedia' : 'Belum Tersedia' }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="spec-label">Kategori</td>
                                        <td class="spec-value">{{ $product->category?->name ?? '-' }}</td>
                                    </tr>
                                    @if ($product->size)
                                        <tr>
                                            <td class="spec-label">Ukuran</td>
                                            <td class="spec-value">{{ $product->size }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td class="spec-label">Tipe Pemesanan</td>
                                        <td class="spec-value">{{ $product->order_type_label }}</td>
                                    </tr>
                                    @if ($product->order_type === 'ready' && $product->stock !== null)
                                        <tr>
                                            <td class="spec-label">Sisa Stok</td>
                                            <td class="spec-value">{{ $product->stock }} pcs</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td class="spec-label">Harga</td>
                                        <td class="spec-value">{{ $product->formatted_price }}</td>
                                    </tr>
                                </table>
                            </div>

                            @if ($activeBatch)
                                <div class="mt-6 rounded-2xl bg-[#013049] text-[#FEF9F1] p-4 text-sm">
                                    <div class="font-extrabold">Batch Aktif: {{ $activeBatch->name }}</div>
                                    <div class="text-xs text-[#FEF9F1]/80 mt-1">
                                        @if ($activeBatch->pickup_schedule)
                                            Pengambilan serentak: <strong>{{ $activeBatch->pickup_schedule }}</strong>
                                        @else
                                            Pengambilan di Sekretariat dilakukan serentak sesuai jadwal batch.
                                        @endif
                                        @if ($activeBatch->pickup_location)
                                            | {{ $activeBatch->pickup_location }}
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if ($product->isAvailableForOrder() && ($storeSettings['is_open'] ?? true))
                                @php
                                    $variantOptions = $product->variant_options;
                                    $photoUrl = $product->photo
                                        ? asset('storage/' . $product->photo)
                                        : asset('img/placeholder/product-image-default.svg');
                                @endphp
                                <div class="mt-7 p-5 rounded-2xl bg-white border-2 border-[#013049]/15 space-y-4"
                                    x-data="{
                                        variants: @js($variantOptions),
                                        selectedVariant: @js($variantOptions[0] ?? ''),
                                        qty: 1,
                                        notes: '',
                                        added: false,
                                        maxStock: {{ $product->order_type === 'ready' && $product->stock !== null ? (int) $product->stock : 100 }},
                                        add(goCheckout = false) {
                                            window.ithingsAddToCart({
                                                product_id: {{ $product->id }},
                                                name: @js($product->name),
                                                variant: this.selectedVariant,
                                                price: {{ (float) $product->price }},
                                                quantity: this.qty,
                                                item_notes: this.notes,
                                                photo_url: @js($photoUrl),
                                                order_type: @js($product->order_type),
                                            }, !goCheckout);
                                            if (goCheckout) {
                                                window.location.href = '{{ route('frontpage.ithings.checkout') }}';
                                            } else {
                                                this.added = true;
                                                setTimeout(() => this.added = false, 2000);
                                            }
                                        }
                                    }">
                                    <h3 class="text-lg font-black text-[#013049] m-0">Pesan Produk Ini</h3>

                                    <template x-if="variants.length > 0">
                                        <div>
                                            <div class="text-xs font-extrabold uppercase text-[#013049]/70 mb-2">Pilih Ukuran / Varian</div>
                                            <div class="flex flex-wrap gap-2">
                                                <template x-for="opt in variants" :key="opt">
                                                    <button type="button" @click="selectedVariant = opt"
                                                        :class="selectedVariant === opt ? 'bg-[#910E19] text-[#FEF9F1] border-[#910E19]' : 'bg-[#FEF9F1] text-[#013049] border-[#013049]/25'"
                                                        class="px-4 py-2 rounded-full border-2 text-xs font-extrabold transition cursor-pointer"
                                                        x-text="opt"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                        <div>
                                            <div class="text-xs font-extrabold uppercase text-[#013049]/70 mb-1.5">Jumlah</div>
                                            <div class="inline-flex items-center rounded-full border-2 border-[#013049]/20 bg-[#FEF9F1]">
                                                <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-10 h-10 font-black text-[#013049] cursor-pointer">-</button>
                                                <input type="number" x-model.number="qty" min="1" :max="maxStock"
                                                    class="w-12 text-center bg-transparent font-extrabold text-sm text-[#013049] focus:outline-none">
                                                <button type="button" @click="qty = Math.min(maxStock, qty + 1)" class="w-10 h-10 font-black text-[#013049] cursor-pointer">+</button>
                                            </div>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <div class="text-xs font-extrabold uppercase text-[#013049]/70 mb-1.5">Catatan Item (Opsional)</div>
                                            <input type="text" x-model="notes" placeholder="Contoh: request lengan panjang / custom nama"
                                                class="w-full rounded-xl border-2 border-[#013049]/20 bg-[#FEF9F1] px-3.5 py-2 text-sm font-semibold text-[#013049] focus:border-[#910E19] focus:outline-none">
                                        </div>
                                    </div>

                                    <div class="flex flex-col sm:flex-row gap-3 pt-2">
                                        <button type="button" @click="add(false)"
                                            class="flex-1 rounded-full border-2 border-[#910E19] bg-[#FEF9F1] hover:bg-[#910E19] text-[#910E19] hover:text-[#FEF9F1] font-extrabold py-3 px-5 text-sm transition cursor-pointer">
                                            <span x-text="added ? 'Ditambahkan ke Keranjang!' : '+ Tambah ke Keranjang'"></span>
                                        </button>
                                        <button type="button" @click="add(true)"
                                            class="flex-1 rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] font-extrabold py-3 px-5 text-sm shadow-md transition cursor-pointer">
                                            Pesan Langsung
                                        </button>
                                    </div>
                                    <p class="text-[11px] font-semibold text-[#013049]/65 m-0">
                                        Tanpa payment gateway. Setelah Anda membuat pesanan, tim iThings akan menghubungi nomor WhatsApp Anda untuk konfirmasi.
                                    </p>
                                </div>
                            @elseif (! ($storeSettings['is_open'] ?? true))
                                <div class="mt-6 rounded-2xl bg-[#910E19]/10 border border-[#910E19]/30 p-4 text-sm font-bold text-[#910E19]">
                                    Pemesanan iThings sedang ditutup sementara.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="product-sidebar opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-300" data-animate>
                    <div class="sidebar-card">
                        <h3 class="sidebar-title">Produk Lainnya</h3>
                        <div class="sidebar-products">
                            @forelse ($relatedProducts as $related)
                                <div class="sidebar-product-item">
                                    <div class="sidebar-product-image">
                                        @if ($related->photo)
                                            <img loading="lazy" decoding="async" src="{{ asset('storage/' . $related->photo) }}" alt="{{ $related->name }}">
                                        @else
                                            <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}" alt="{{ $related->name }}">
                                        @endif
                                    </div>
                                    <div class="sidebar-product-content">
                                        <a href="{{ route('frontpage.ithings.show', $related->slug) }}" class="sidebar-product-title">
                                            {{ $related->name }}
                                        </a>
                                        <div class="sidebar-product-price">{{ $related->formatted_price }}</div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-gray-600 text-sm">Tidak ada produk lainnya</p>
                            @endforelse
                        </div>

                        <div class="mt-6 text-center">
                            <a href="{{ route('frontpage.ithings.index') }}" class="view-all-link">
                                Tampilkan Semua Produk →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-image-section">
            <div class="footer-image-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="footer-image-wrapper">
                    <img loading="lazy" decoding="async" src="{{ asset('img/bagian/9.png') }}" alt="Bagian 9" class="footer-image">
                </div>
            </div>
        </div>
    </div>

    @include('frontpage.modules._ithings-cart-drawer')

    @push('styles')
        <style>
            body.ithings-detail { background-color: #013049 !important; }
            .ithings-header {
                background-color: #FEF9F1; padding: 60px 20px 120px 20px; text-align: center;
                border-radius: 0 0 120px 120px; position: relative; margin-bottom: 40px;
            }
            .header-title-section {
                display: flex; align-items: center; gap: 20px; margin: 0 auto 30px auto;
                justify-content: flex-start; max-width: 1000px; flex-wrap: wrap;
            }
            .ithings-title {
                font-size: 1.8rem; font-weight: 700; color: white; background: #910E19;
                padding: 15px 30px; border-radius: 50px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            .ithings-subtitle { font-size: 1.5rem; font-weight: 900; color: #013049; letter-spacing: 2px; }
            .theme-card { max-width: 1000px; margin: 0 auto; text-align: left; }
            .product-show-title { color: #013049; font-size: 2.5rem; font-weight: 800; margin-bottom: 15px; line-height: 1.3; }
            .product-meta { color: #666; font-size: 1.1rem; font-weight: 600; }
            .product-category { background: #910E19; color: #FEF9F1; padding: 5px 15px; border-radius: 15px; font-weight: 700; }
            .product-size-meta { color: #666; margin-left: 10px; }
            .ithings-wrapper { background-color: #013049; min-height: 100vh; padding: 0 20px; }
            .product-content-section { max-width: 1400px; margin: 0 auto; }
            .product-content-grid { display: grid; grid-template-columns: 1fr 350px; gap: 30px; align-items: start; }
            .product-main-content { background: #FEF9F1; border-radius: 20px; overflow: hidden; box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3); }
            .product-featured-image { width: 100%; max-height: 600px; overflow: hidden; background: #f5f5f5; position: relative; }
            .detail-image { width: 100%; height: 100%; object-fit: cover; display: block; }
            .product-status-badge-detail {
                position: absolute; top: 25px; right: 25px; padding: 12px 24px; border-radius: 8px;
                color: white; font-weight: 700; font-size: 1rem; text-transform: uppercase;
            }
            .product-detail-content { padding: 40px; }
            .product-price-section { margin-bottom: 30px; padding-bottom: 30px; border-bottom: 2px solid #e0e0e0; }
            .product-price-large { color: #910E19; font-size: 3rem; font-weight: 800; margin: 0; }
            .product-description { margin-bottom: 30px; }
            .product-description h3, .product-specifications h3 { color: #013049; font-size: 1.5rem; font-weight: 700; margin-bottom: 15px; }
            .product-description p { color: #333; font-size: 1.1rem; line-height: 1.8; }
            .spec-table { width: 100%; border-collapse: collapse; }
            .spec-table tr { border-bottom: 1px solid #e0e0e0; }
            .spec-table td { padding: 15px 0; font-size: 1rem; }
            .spec-label { color: #666; font-weight: 600; width: 30%; }
            .spec-value { color: #013049; font-weight: 700; }
            .spec-status-badge { display: inline-block; padding: 8px 16px; border-radius: 6px; color: white; font-weight: 700; font-size: 0.9rem; text-transform: uppercase; }
            .status-available { background: #28a745; }
            .status-unavailable { background: #6c757d; }
            .product-sidebar { position: sticky; top: 100px; }
            .sidebar-card { background: #FEF9F1; border-radius: 20px; padding: 30px; box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3); }
            .sidebar-title { color: #013049; font-size: 1.5rem; font-weight: 700; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid #910E19; }
            .sidebar-products { display: flex; flex-direction: column; gap: 16px; }
            .sidebar-product-item { display: flex; gap: 14px; align-items: center; }
            .sidebar-product-image { width: 64px; height: 64px; border-radius: 10px; overflow: hidden; flex-shrink: 0; background: #eee; }
            .sidebar-product-image img { width: 100%; height: 100%; object-fit: cover; }
            .sidebar-product-title { color: #013049; font-weight: 700; text-decoration: none; display: block; margin-bottom: 4px; }
            .sidebar-product-price { color: #910E19; font-weight: 700; font-size: 0.95rem; }
            .view-all-link {
                display: inline-block; background: #910E19; color: #FEF9F1; font-weight: 700;
                padding: 12px 24px; border-radius: 9999px; text-decoration: none;
            }
            .footer-image-section { width: 100%; text-align: center; margin: 48px 0 0 0; }
            .footer-image-container {
                background: #FEF9F1; width: 100vw; position: relative; left: 50%; right: 50%;
                margin-left: -50vw; margin-right: -50vw; padding: 32px 0; display: flex; justify-content: center; align-items: center;
            }
            .footer-image-wrapper { width: 100%; text-align: center; position: relative; }
            .footer-image { max-width: 1600px; width: 100%; height: auto; display: block; margin: 0 auto; position: absolute; top: -40px; left: 50%; transform: translateX(-50%); }
            .whatsapp-float {
                position: fixed; bottom: 28px; right: 28px; z-index: 9999;
                background: #25d366; color: #fff; font-weight: 700; padding: 14px 24px;
                border-radius: 9999px; box-shadow: 0 10px 25px rgba(37, 211, 102, 0.4);
                text-decoration: none;
            }
            @media (max-width: 992px) { .product-content-grid { grid-template-columns: 1fr; } }
            @media (max-width: 768px) { .footer-image-section { display: none; } }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.ithings-header [data-animate]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-y-8');
                        el.classList.add('opacity-100', 'translate-y-0');
                    });
                }, 300);
            });
        </script>
    @endpush
</x-frontpage.layout>
