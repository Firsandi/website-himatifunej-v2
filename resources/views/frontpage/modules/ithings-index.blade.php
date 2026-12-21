<x-frontpage.layout title="iThings - Produk HIMATIF" page-class="ithings">
    <div class="ithings-header">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="header-decoration-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="header-decoration-right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-right alt="">

        <h1 class="ithings-title opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>iTHINGS</h1>
        <p class="ithings-subtitle opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
            PRODUK HIMATIF</p>
        <div class="theme-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-400" data-animate>
            <p style="font-size: 1.2rem; line-height: 1.6; font-weight: 600;">
                {{ $storeSettings['store_notice'] ?? 'Temukan berbagai produk eksklusif dari Himpunan Mahasiswa Teknologi Informasi' }}
            </p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                @if ($activeBatch)
                    @php
                        $daysLeft = null;
                        if ($activeBatch->close_date) {
                            $daysLeft = (int) now()->setTimezone('Asia/Jakarta')->startOfDay()->diffInDays($activeBatch->close_date->copy()->startOfDay(), false);
                        }
                    @endphp
                    <div class="inline-flex flex-wrap items-center justify-center gap-2 rounded-2xl bg-[#013049] text-[#FEF9F1] px-5 py-2.5 text-sm font-bold shadow-md">
                        <span>Batch Aktif: {{ $activeBatch->name }}</span>
                        @if ($activeBatch->close_date)
                            <span class="rounded-full bg-[#910E19] px-2.5 py-0.5 text-xs">
                                @if ($daysLeft > 0)
                                    Sisa {{ $daysLeft }} hari PO
                                @elseif ($daysLeft === 0)
                                    Hari terakhir PO
                                @else
                                    Tutup PO: {{ $activeBatch->close_date->format('d M Y') }}
                                @endif
                            </span>
                        @endif
                        @if ($activeBatch->pickup_schedule)
                            <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-xs">Ambil Serentak: {{ $activeBatch->pickup_schedule }}</span>
                        @endif
                    </div>
                @endif
                @if (! ($storeSettings['is_open'] ?? true))
                    <span class="inline-flex items-center rounded-full bg-[#910E19] text-[#FEF9F1] px-4 py-2 text-xs font-extrabold uppercase tracking-wider">
                        Pemesanan Ditutup Sementara
                    </span>
                @endif
                <a href="{{ route('frontpage.ithings.track') }}"
                    class="inline-flex items-center rounded-full border-2 border-[#013049] bg-white text-[#013049] hover:bg-[#013049] hover:text-[#FEF9F1] px-5 py-2 text-xs font-extrabold transition">
                    Lacak Pesanan
                </a>
            </div>
        </div>
    </div>

    <!-- Carousel Section -->
    @if ($carouselProducts->isNotEmpty())
        <div class="carousel-section-fullwidth">
            <div class="carousel-wrapper-fullwidth">
                <div class="carousel-track-fullwidth" id="carouselTrack">
                    @foreach ([$carouselProducts, $carouselProducts] as $loopProducts)
                        @foreach ($loopProducts as $product)
                            <div class="carousel-slide-fullwidth">
                                <a href="{{ route('frontpage.ithings.show', $product->slug) }}" class="carousel-link-fullwidth">
                                    <div class="carousel-image-wrapper">
                                        @if ($product->photo)
                                            <img loading="lazy" decoding="async" src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" />
                                        @else
                                            <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                                alt="{{ $product->name }}" />
                                        @endif
                                        <div class="carousel-overlay">
                                            <div class="carousel-product-name">{{ $product->name }}</div>
                                            <div class="carousel-product-price">{{ $product->formatted_price }}</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="ithings-wrapper">
        <!-- Search Section -->
        <div class="search-section">
            <form action="{{ route('frontpage.ithings.index') }}" method="GET"
                class="search-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="search-input-wrapper">
                    <input type="search" name="q" value="{{ $search }}" class="search-input"
                        placeholder="Masukan Keyword Produk..." />
                    <button type="submit" class="search-button" aria-label="Cari Produk"></button>
                    @if ($categoryId)
                        <input type="hidden" name="category" value="{{ $categoryId }}">
                    @endif
                </div>
            </form>
        </div>

        <!-- Category Filter & Sorting -->
        <div class="category-section">
            <div class="category-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <a href="{{ route('frontpage.ithings.index', array_filter(['q' => $search ?: null, 'sort' => $sort !== 'latest' ? $sort : null, 'order_type' => $orderType ?: null])) }}"
                    class="category-pill {{ ! $categoryId ? 'active' : '' }}">
                    Semua Produk
                </a>
                @foreach ($categories as $category)
                    <a href="{{ route('frontpage.ithings.index', array_filter(['q' => $search ?: null, 'category' => $category->id, 'sort' => $sort !== 'latest' ? $sort : null, 'order_type' => $orderType ?: null])) }}"
                        class="category-pill {{ (string) $categoryId === (string) $category->id ? 'active' : '' }}">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>

            <form action="{{ route('frontpage.ithings.index') }}" method="GET" class="mt-5 flex flex-wrap items-center justify-center gap-3 max-w-2xl mx-auto">
                @if ($search !== '')
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif
                @if ($categoryId)
                    <input type="hidden" name="category" value="{{ $categoryId }}">
                @endif
                <select name="order_type" onchange="this.form.submit()"
                    class="rounded-full border-2 border-[#FEF9F1]/40 bg-[#01243a] text-[#FEF9F1] px-4 py-2 text-xs font-bold focus:outline-none">
                    <option value="" {{ $orderType === '' ? 'selected' : '' }}>Semua Tipe</option>
                    <option value="po" {{ $orderType === 'po' ? 'selected' : '' }}>Pre-Order</option>
                    <option value="ready" {{ $orderType === 'ready' ? 'selected' : '' }}>Ready Stock</option>
                </select>
                <select name="sort" onchange="this.form.submit()"
                    class="rounded-full border-2 border-[#FEF9F1]/40 bg-[#01243a] text-[#FEF9F1] px-4 py-2 text-xs font-bold focus:outline-none">
                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Urutkan: Terbaru</option>
                    <option value="popular" {{ $sort === 'popular' ? 'selected' : '' }}>Urutkan: Terlaris</option>
                    <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Urutkan: Harga Terendah</option>
                    <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Urutkan: Harga Tertinggi</option>
                </select>
            </form>
        </div>

        <!-- Products Cards Grid -->
        <div class="products-cards-section">
            <div class="products-cards-grid">
                @forelse ($products as $index => $product)
                    <div class="product-card opacity-0 translate-y-8 transition-all duration-1000 ease-out"
                        style="transition-delay: {{ $index * 100 }}ms" data-animate>
                        <a href="{{ route('frontpage.ithings.show', $product->slug) }}" class="product-card-link">
                            <div class="product-card-image">
                                @if ($product->photo)
                                    <img loading="lazy" decoding="async" src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" />
                                @else
                                    <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                        alt="{{ $product->name }}" />
                                @endif
                                <div class="product-status-badge {{ $product->isAvailableForOrder() ? 'status-available' : 'status-unavailable' }}">
                                    {{ $product->isAvailableForOrder() ? $product->order_type_label : 'Habis / Tutup' }}
                                </div>
                                @if ($product->badge_label)
                                    <div class="absolute top-[15px] left-[15px] rounded-full bg-[#013049] text-[#FEF9F1] px-3 py-1 text-xs font-extrabold uppercase shadow">
                                        {{ $product->badge_label }}
                                    </div>
                                @endif
                            </div>
                            <div class="product-card-content">
                                <h3 class="product-card-title">{{ $product->name }}</h3>
                                @if ($product->size)
                                    <p class="product-size">Ukuran: {{ $product->size }}</p>
                                @endif
                                @if (($product->sold_count ?? 0) > 0)
                                    <p class="text-xs font-bold text-[#FEF9F1]/85 mb-2">Sudah dipesan {{ (int) $product->sold_count }} pcs</p>
                                @endif
                                <div class="product-price-section">
                                    @if ($product->formatted_compare_price)
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="text-sm font-semibold text-[#FEF9F1]/65 line-through">{{ $product->formatted_compare_price }}</span>
                                            <span class="rounded-full bg-[#FEF9F1] text-[#910E19] px-2 py-0.5 text-[11px] font-black">-{{ $product->discount_percent }}%</span>
                                        </div>
                                    @endif
                                    <span class="product-price">{{ $product->formatted_price }}</span>
                                </div>
                                <div class="view-detail-btn">
                                    Lihat Detail →
                                </div>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="no-products text-center py-16 text-[#FEF9F1] w-full">
                        <h3 class="text-2xl font-bold mb-2">Tidak ada produk ditemukan</h3>
                        <p class="opacity-80">Silakan coba kata kunci atau kategori lain</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Pagination Section -->
        @if ($products->lastPage() > 1)
            <div class="pagination-section">
                <div class="pagination-wrapper opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                    @if (! $products->onFirstPage())
                        <a href="{{ $products->url(1) }}" class="pagination-btn" aria-label="Halaman Pertama">«</a>
                        <a href="{{ $products->previousPageUrl() }}" class="pagination-btn" aria-label="Sebelumnya">‹</a>
                    @endif

                    <div class="page-info">
                        {{ $products->currentPage() }}/{{ $products->lastPage() }}
                    </div>

                    @if ($products->hasMorePages())
                        <a href="{{ $products->nextPageUrl() }}" class="pagination-btn" aria-label="Berikutnya">›</a>
                        @if ($products->lastPage() > 2)
                            <a href="{{ $products->url($products->lastPage()) }}" class="pagination-btn" aria-label="Halaman Terakhir">»</a>
                        @endif
                    @endif
                </div>
            </div>
        @endif

        <!-- Footer Image -->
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
            body.ithings { background-color: #013049 !important; }
            .ithings-header {
                background-color: #FEF9F1; padding: 60px 20px 80px 20px; text-align: center;
                border-radius: 0 0 120px 120px; width: 100%; position: relative;
            }
            .ithings-wrapper { background-color: #013049; min-height: 100vh; width: 100%; padding: 0 20px; display: flex; flex-direction: column; }
            .ithings-title {
                font-size: 3.5rem; font-weight: 700; color: white; background: #910E19;
                padding: 20px 40px; border-radius: 50px; display: inline-block; margin: 0 0 30px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            .ithings-subtitle { font-size: 3.5rem; color: #000; margin-bottom: 30px; font-weight: 900; }
            .theme-card { max-width: 900px; margin: 0 auto; color: #000; font-weight: 600; }
            .carousel-section-fullwidth {
                width: 100vw; position: relative; left: 50%; right: 50%; margin-left: -50vw; margin-right: -50vw;
                padding: 80px 0; background: linear-gradient(180deg, #013049 0%, #01243a 100%); overflow: hidden;
            }
            .carousel-wrapper-fullwidth { position: relative; overflow: hidden; width: 100%; }
            .carousel-track-fullwidth { display: flex; gap: 25px; animation: carousel-scroll 40s linear infinite; will-change: transform; }
            .carousel-track-fullwidth:hover { animation-play-state: paused; }
            @keyframes carousel-scroll { 0% { transform: translateX(0); } 100% { transform: translateX(calc(-50% - 12.5px)); } }
            .carousel-slide-fullwidth { flex: 0 0 350px; height: 380px; position: relative; }
            .carousel-link-fullwidth { display: block; width: 100%; height: 100%; text-decoration: none; position: relative; }
            .carousel-image-wrapper { width: 100%; height: 100%; border-radius: 20px; overflow: hidden; position: relative; box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4); }
            .carousel-image-wrapper img { width: 100%; height: 100%; object-fit: cover; }
            .carousel-overlay {
                position: absolute; bottom: 0; left: 0; right: 0;
                background: linear-gradient(to top, rgba(0, 0, 0, 0.9) 0%, rgba(0, 0, 0, 0.7) 50%, transparent 100%);
                padding: 30px 25px;
            }
            .carousel-product-name { color: #FEF9F1; font-size: 1.2rem; font-weight: 700; margin-bottom: 6px; }
            .carousel-product-price { color: #FEF9F1; font-size: 1.5rem; font-weight: 800; }
            .search-section { padding: 60px 0 30px 0; text-align: center; background-color: #013049; }
            .search-container { max-width: 1000px; margin: 0 auto; width: 100%; }
            .search-input-wrapper { display: flex; justify-content: center; align-items: center; width: 100%; position: relative; }
            .search-input {
                flex: 1; padding: 10px 55px 10px 24px; border: 3px solid #FEF9F1; border-radius: 999px;
                font-size: 1.1rem; background: rgba(254, 249, 241, 0.05); color: #FEF9F1; outline: none;
            }
            .search-input::placeholder { color: #FEF9F1; font-size: 1.05rem; text-align: center; }
            .search-button {
                position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
                background: none; border: none; cursor: pointer; width: 36px; height: 36px;
                display: flex; align-items: center; justify-content: center;
            }
            .search-button::before {
                content: ''; display: inline-block; width: 22px; height: 22px;
                background-image: url('data:image/svg+xml;utf8,<svg fill="none" stroke="%23FEF9F1" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>');
                background-size: contain; background-repeat: no-repeat;
            }
            .category-section { padding: 20px 0 40px 0; text-align: center; background-color: #013049; }
            .category-container { display: flex; gap: 12px; max-width: 1200px; margin: 0 auto; flex-wrap: wrap; justify-content: center; }
            .category-pill {
                background: rgba(254, 249, 241, 0.1); color: #FEF9F1; padding: 12px 28px; border-radius: 50px;
                text-decoration: none; font-weight: 600; font-size: 0.95rem; transition: all 0.3s ease;
            }
            .category-pill.active { background: #910E19; color: #FEF9F1; box-shadow: 0 8px 20px rgba(145, 14, 25, 0.3); }
            .products-cards-section { padding: 40px 0; background-color: #013049; }
            .products-cards-grid { display: flex; flex-wrap: wrap; gap: 30px; max-width: 1400px; margin: 0 auto; justify-content: center; }
            .product-card {
                width: 350px; flex: 0 0 350px; background: #910E19; border-radius: 20px;
                overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3); transition: all 0.3s ease;
            }
            .product-card:hover { transform: translateY(-10px); }
            .product-card-link { display: block; text-decoration: none; color: inherit; height: 100%; }
            .product-card-image { position: relative; height: 280px; overflow: hidden; }
            .product-card-image img { width: 100%; height: 100%; object-fit: cover; }
            .product-status-badge {
                position: absolute; top: 15px; right: 15px; padding: 8px 16px; border-radius: 20px;
                font-size: 0.85rem; font-weight: 700; text-transform: uppercase;
            }
            .status-available { background: #28a745; color: #FEF9F1; }
            .status-unavailable { background: #6c757d; color: #FEF9F1; }
            .product-card-content { padding: 25px; display: flex; flex-direction: column; }
            .product-card-title { font-size: 1.4rem; font-weight: 700; color: #FEF9F1; margin-bottom: 12px; min-height: 55px; }
            .product-size { color: rgba(254, 249, 241, 0.8); font-size: 0.9rem; margin-bottom: 15px; }
            .product-price-section { margin-bottom: 20px; padding: 15px 0; border-top: 2px solid rgba(254, 249, 241, 0.2); border-bottom: 2px solid rgba(254, 249, 241, 0.2); }
            .product-price { color: #FEF9F1; font-size: 2rem; font-weight: 800; display: block; }
            .view-detail-btn {
                color: #910E19; font-weight: 700; font-size: 0.95rem; text-align: center;
                background: #FEF9F1; padding: 12px 20px; border-radius: 10px; margin-top: auto;
            }
            .pagination-section { text-align: center; padding: 60px 0; background-color: #013049; }
            .pagination-wrapper { display: flex; align-items: center; justify-content: center; gap: 8px; }
            .pagination-btn {
                background: #910E19; color: #FEF9F1; width: 40px; height: 40px; border-radius: 6px;
                font-size: 2.1rem; font-weight: 700; line-height: 1; display: flex; align-items: center; justify-content: center; text-decoration: none;
            }
            .page-info {
                color: #FEF9F1; font-weight: 700; font-size: 1rem; background: #910E19;
                height: 40px; min-width: 60px; display: flex; align-items: center; justify-content: center; border-radius: 6px;
            }
            .footer-image-section { width: 100%; text-align: center; margin: auto 0 0 0; }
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
                text-decoration: none; transition: transform 0.2s ease;
            }
            .whatsapp-float:hover { transform: scale(1.05); }
            @media (max-width: 768px) {
                .footer-image-section { display: none; }
                .ithings-title { font-size: 2.2rem; padding: 15px 30px; }
                .ithings-subtitle { font-size: 1.8rem; }
                .product-card { width: 100%; flex: 1 1 100%; max-width: 380px; }
            }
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
                    document.querySelectorAll('.ithings-header [data-animate-left]').forEach((el) => {
                        el.classList.remove('opacity-0', '-translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                    document.querySelectorAll('.ithings-header [data-animate-right]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                }, 300);
            });
        </script>
    @endpush
</x-frontpage.layout>
