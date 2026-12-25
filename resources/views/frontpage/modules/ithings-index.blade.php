<x-frontpage.layout title="iThings - Produk HIMATIF" page-class="ithings">
    <div class="ithings-header">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/3.png') }}"
            class="header-decoration-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-left alt="">
        <img loading="lazy" decoding="async" src="{{ asset('img/bagian/4.png') }}"
            class="header-decoration-right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-right alt="">

        <div class="relative z-10 max-w-4xl mx-auto">
            <h1 class="ithings-title opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>iTHINGS</h1>
            <p class="ithings-subtitle opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
                PRODUK HIMATIF
            </p>

            <div class="theme-card opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-300" data-animate>
                @if (session('info'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)" x-transition
                        class="max-w-2xl mx-auto mb-4 rounded-[20px] border bg-[#F9ECEA] border-[#8C2518]/25 text-[#8C2518] px-5 py-3 flex items-center justify-between gap-4 text-xs sm:text-sm font-semibold shadow-xs text-left">
                        <span>{{ session('info') }}</span>
                        <button type="button" @click="show = false" aria-label="Tutup notifikasi"
                            class="opacity-60 hover:opacity-100 font-bold cursor-pointer shrink-0 text-sm leading-none">✕</button>
                    </div>
                @endif

                <p class="text-xs sm:text-base leading-relaxed font-semibold text-[#013049]/80 max-w-2xl mx-auto">
                    {{ $storeSettings['store_notice'] ?? 'Temukan berbagai produk eksklusif dari Himpunan Mahasiswa Teknologi Informasi' }}
                </p>

                <!-- Active Batch / Store Status -->
                @if ($activeBatch || ! ($storeSettings['is_open'] ?? true))
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        @if ($activeBatch)
                            @php
                                $daysLeft = null;
                                if ($activeBatch->close_date) {
                                    $daysLeft = (int) now()->setTimezone('Asia/Jakarta')->startOfDay()->diffInDays($activeBatch->close_date->copy()->startOfDay(), false);
                                }
                            @endphp
                            <div class="inline-flex flex-wrap items-center justify-center gap-2 rounded-full bg-[#013049] text-[#FEF9F1] px-3.5 py-1.5 sm:px-4 sm:py-2 text-[11px] sm:text-xs font-bold shadow-sm">
                                <span>{{ $activeBatch->name }}</span>
                                @if ($activeBatch->close_date)
                                    <span class="rounded-full bg-[#910E19] px-2.5 py-0.5 text-[10px] sm:text-[11px] font-extrabold">
                                        @if ($daysLeft > 0)
                                            Sisa {{ $daysLeft }} hari
                                        @elseif ($daysLeft === 0)
                                            Hari terakhir PO
                                        @else
                                            Tutup {{ $activeBatch->close_date->format('d M Y') }}
                                        @endif
                                    </span>
                                @endif
                            </div>
                        @endif
                        @if (! ($storeSettings['is_open'] ?? true))
                            <span class="inline-flex items-center rounded-full bg-[#910E19] text-[#FEF9F1] px-3.5 py-1.5 sm:px-4 sm:py-2 text-[11px] sm:text-xs font-extrabold uppercase tracking-wider shadow-sm">
                                Pemesanan Ditutup
                            </span>
                        @endif
                    </div>
                @endif

                <!-- Store Highlights -->
                <div class="mt-5 sm:mt-6 flex flex-wrap items-center justify-center gap-2 sm:gap-3">
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-white/90 border border-[#013049]/12 px-3 py-1.5 text-[11px] sm:text-xs font-bold text-[#013049] shadow-xs">
                        <svg class="w-3.5 h-3.5 text-[#910E19] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Ambil di Sekretariat</span>
                    </div>
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-white/90 border border-[#013049]/12 px-3 py-1.5 text-[11px] sm:text-xs font-bold text-[#013049] shadow-xs">
                        <svg class="w-3.5 h-3.5 text-[#910E19] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h11M9 21V3m0 0L5 7m4-4l4 4m4 4h4l-1 9H13l-1-9z" />
                        </svg>
                        <span>Kirim Seluruh Indonesia</span>
                    </div>
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-white/90 border border-[#013049]/12 px-3 py-1.5 text-[11px] sm:text-xs font-bold text-[#013049] shadow-xs">
                        <svg class="w-3.5 h-3.5 text-[#910E19] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Pembayaran QRIS &amp; Tunai</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Showcase Marquee (only rendered when enough products exist to fill the track smoothly) -->
    @if ($carouselProducts->count() >= 4)
        @php
            $marqueeRepeat = max(1, (int) ceil(6 / $carouselProducts->count()));
            $marqueeHalf = collect();
            for ($i = 0; $i < $marqueeRepeat; $i++) {
                $marqueeHalf = $marqueeHalf->concat($carouselProducts);
            }
        @endphp
        <div class="carousel-section-fullwidth">
            <div class="carousel-wrapper-fullwidth">
                <div class="carousel-track-fullwidth" id="carouselTrack">
                    @foreach ([$marqueeHalf, $marqueeHalf] as $loopProducts)
                        @foreach ($loopProducts as $product)
                            <div class="carousel-slide-fullwidth">
                                <a href="{{ route('frontpage.ithings.show', $product->slug) }}" class="carousel-link-fullwidth group">
                                    <div class="carousel-image-wrapper">
                                        @if ($product->photo)
                                            <img loading="lazy" decoding="async" src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" class="transition-transform duration-500 ease-out group-hover:scale-105" />
                                        @else
                                            <img loading="lazy" decoding="async" src="{{ asset('img/placeholder/product-image-default.svg') }}"
                                                alt="{{ $product->name }}" class="transition-transform duration-500 ease-out group-hover:scale-105" />
                                        @endif
                                        <span class="absolute top-3 right-3 rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide shadow-sm {{ $product->order_type === 'ready' ? 'bg-emerald-100 text-emerald-900' : 'bg-[#013049]/90 text-[#FEF9F1]' }}">
                                            {{ $product->order_type_label }}
                                        </span>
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
        <!-- Search, Quick Categories & Unified Filter Popover -->
        @php
            $activeFilterCount = ($categoryId ? 1 : 0) + ($orderType !== '' ? 1 : 0) + ($sort !== 'latest' ? 1 : 0);
        @endphp
        <div class="search-section relative z-30" x-data="{ filterOpen: false, guideOpen: false }" @click.outside="filterOpen = false; guideOpen = false">
            <div class="search-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="flex items-center gap-2 sm:gap-2.5 max-w-2xl mx-auto">
                    <form id="ithings-search-form" action="{{ route('frontpage.ithings.index') }}" method="GET" class="flex-1 min-w-0">
                        <div class="search-input-wrapper">
                            <input type="search" name="q" value="{{ $search }}" class="search-input"
                                placeholder="Cari produk iThings..." />
                            <button type="submit" class="search-button" aria-label="Cari Produk"></button>
                            <input type="hidden" name="category" value="{{ $categoryId ?? '' }}">
                        </div>
                    </form>

                    <!-- Single Unified Filter Button -->
                    <button type="button" @click="filterOpen = !filterOpen; if (filterOpen) guideOpen = false"
                        :aria-expanded="filterOpen"
                        aria-label="Buka Filter Produk"
                        class="relative shrink-0 inline-flex items-center justify-center gap-1.5 h-[42px] sm:h-[48px] px-3.5 sm:px-4 rounded-full border-2 transition-all duration-200 cursor-pointer leading-none"
                        :class="filterOpen ? 'bg-[#910E19] border-[#910E19] text-[#FEF9F1] shadow-lg' : 'bg-[#FEF9F1]/10 border-[#FEF9F1]/45 text-[#FEF9F1] hover:bg-[#FEF9F1]/20'">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0 block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span class="hidden sm:inline text-xs font-extrabold uppercase tracking-wider leading-none">Filter</span>
                        <span id="ithings-filter-badge"
                            class="{{ $activeFilterCount > 0 ? 'inline-flex' : 'hidden' }} items-center justify-center min-w-[18px] h-[18px] sm:min-w-[20px] sm:h-[20px] px-1 rounded-full bg-[#910E19] text-[#FEF9F1] text-[10px] sm:text-[11px] font-black leading-none">
                            {{ $activeFilterCount }}
                        </span>
                    </button>

                    <!-- Panduan Pemesanan Button -->
                    <button type="button" @click="guideOpen = !guideOpen; if (guideOpen) filterOpen = false"
                        :aria-expanded="guideOpen"
                        aria-label="Panduan Pemesanan"
                        class="relative shrink-0 inline-flex items-center justify-center gap-1.5 h-[42px] sm:h-[48px] px-3.5 sm:px-4 rounded-full border-2 transition-all duration-200 cursor-pointer leading-none"
                        :class="guideOpen ? 'bg-[#910E19] border-[#910E19] text-[#FEF9F1] shadow-lg' : 'bg-[#FEF9F1]/10 border-[#FEF9F1]/45 text-[#FEF9F1] hover:bg-[#FEF9F1]/20'">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0 block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="hidden sm:inline text-xs font-extrabold uppercase tracking-wider leading-none">Panduan</span>
                    </button>
                </div>

                <!-- Quick Category Pills -->
                @if ($categories->isNotEmpty())
                    <div class="mt-4 flex items-center justify-center flex-wrap gap-2 max-w-3xl mx-auto">
                        <a href="{{ route('frontpage.ithings.index', array_filter(['q' => $search ?: null, 'sort' => $sort !== 'latest' ? $sort : null, 'order_type' => $orderType ?: null])) }}"
                            data-category-pill data-category-id=""
                            class="quick-cat-pill {{ ! $categoryId ? 'active' : '' }}">
                            Semua Produk
                        </a>
                        @foreach ($categories as $category)
                            <a href="{{ route('frontpage.ithings.index', array_filter(['q' => $search ?: null, 'category' => $category->id, 'sort' => $sort !== 'latest' ? $sort : null, 'order_type' => $orderType ?: null])) }}"
                                data-category-pill data-category-id="{{ $category->id }}"
                                class="quick-cat-pill {{ (string) $categoryId === (string) $category->id ? 'active' : '' }}">
                                {{ $category->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                <!-- Panduan Pemesanan Panel -->
                <div x-show="guideOpen" x-cloak x-transition
                    class="max-w-2xl mx-auto mt-3 rounded-2xl sm:rounded-3xl bg-[#FEF9F1] text-[#013049] p-4 sm:p-5 shadow-2xl border border-[#013049]/15 text-left">
                    <div class="flex items-center justify-between gap-2 pb-2.5 mb-3 border-b border-[#013049]/10">
                        <span class="text-xs sm:text-sm font-black text-[#013049]">Cara Pemesanan di iThings</span>
                        <button type="button" @click="guideOpen = false" class="text-[11px] font-bold text-[#910E19] hover:underline cursor-pointer">Tutup</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <div class="rounded-xl bg-white p-3 border border-[#013049]/10">
                            <div class="font-extrabold text-[#013049]">1. Pilih Produk &amp; Varian</div>
                            <p class="text-[#013049]/75 mt-1 leading-relaxed">Buka produk yang diinginkan, pilih ukuran atau varian, lalu klik Pesan Langsung atau masukkan ke keranjang.</p>
                        </div>
                        <div class="rounded-xl bg-white p-3 border border-[#013049]/10">
                            <div class="font-extrabold text-[#013049]">2. Isi Data &amp; Metode Bayar</div>
                            <p class="text-[#013049]/75 mt-1 leading-relaxed">Lengkapi data pembeli, pilih Ambil Sendiri atau Kirim Ekspedisi, lalu pilih pembayaran QRIS atau Tunai.</p>
                        </div>
                        <div class="rounded-xl bg-white p-3 border border-[#013049]/10">
                            <div class="font-extrabold text-[#013049]">3. Selesaikan Pembayaran</div>
                            <p class="text-[#013049]/75 mt-1 leading-relaxed">Unduh atau pindai QRIS lalu unggah bukti transfer dan klik Pesan (atau pilih Tunai).</p>
                        </div>
                        <div class="rounded-xl bg-white p-3 border border-[#013049]/10">
                            <div class="font-extrabold text-[#013049]">4. Konfirmasi &amp; Lacak Status</div>
                            <p class="text-[#013049]/75 mt-1 leading-relaxed">Kirim konfirmasi pesanan via WhatsApp ke admin dan pantau status pesanan melalui tombol Lacak Pesanan.</p>
                        </div>
                    </div>
                </div>

                <!-- Unified Filter Panel -->
                <div x-show="filterOpen" x-cloak x-transition
                    class="max-w-2xl mx-auto mt-3 rounded-2xl sm:rounded-3xl bg-[#FEF9F1] text-[#013049] p-4 sm:p-5 shadow-2xl border border-[#013049]/15 text-left space-y-3 sm:space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#013049]/65">Kategori Produk</span>
                            <button type="button" id="ithings-reset-filters"
                                class="text-xs font-extrabold text-[#910E19] hover:underline cursor-pointer">
                                Reset Filter
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('frontpage.ithings.index', array_filter(['q' => $search ?: null, 'sort' => $sort !== 'latest' ? $sort : null, 'order_type' => $orderType ?: null])) }}"
                                data-category-pill data-category-id=""
                                class="filter-chip {{ ! $categoryId ? 'active' : '' }}">
                                Semua Produk
                            </a>
                            @foreach ($categories as $category)
                                <a href="{{ route('frontpage.ithings.index', array_filter(['q' => $search ?: null, 'category' => $category->id, 'sort' => $sort !== 'latest' ? $sort : null, 'order_type' => $orderType ?: null])) }}"
                                    data-category-pill data-category-id="{{ $category->id }}"
                                    class="filter-chip {{ (string) $categoryId === (string) $category->id ? 'active' : '' }}">
                                    {{ $category->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <form id="ithings-filter-form" action="{{ route('frontpage.ithings.index') }}" method="GET"
                        class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-[#013049]/10"
                        x-data="{
                            openMenu: null,
                            orderType: @js($orderType),
                            sort: @js($sort),
                            orderTypeOptions: [
                                { value: '', label: 'Semua Tipe' },
                                { value: 'po', label: 'Pre-Order' },
                                { value: 'ready', label: 'Ready Stock' },
                            ],
                            sortOptions: [
                                { value: 'latest', label: 'Terbaru' },
                                { value: 'popular', label: 'Terlaris' },
                                { value: 'price_asc', label: 'Harga Terendah' },
                                { value: 'price_desc', label: 'Harga Tertinggi' },
                            ],
                            labelFor(options, val) {
                                return (options.find((o) => o.value === val) || options[0]).label;
                            },
                            pickOrderType(val) {
                                this.openMenu = null;
                                if (this.orderType === val) return;
                                this.orderType = val;
                                this.$nextTick(() => this.$refs.orderTypeInput.dispatchEvent(new Event('change', { bubbles: true })));
                            },
                            pickSort(val) {
                                this.openMenu = null;
                                if (this.sort === val) return;
                                this.sort = val;
                                this.$nextTick(() => this.$refs.sortInput.dispatchEvent(new Event('change', { bubbles: true })));
                            }
                        }"
                        @ithings-filter-synced.window="orderType = $event.detail.orderType; sort = $event.detail.sort; openMenu = null;"
                        @click.outside="openMenu = null"
                        @keydown.escape.window="openMenu = null">
                        <input type="hidden" name="q" value="{{ $search }}">
                        <input type="hidden" name="category" value="{{ $categoryId ?? '' }}">
                        <input type="hidden" name="order_type" x-ref="orderTypeInput" value="{{ $orderType }}" :value="orderType">
                        <input type="hidden" name="sort" x-ref="sortInput" value="{{ $sort }}" :value="sort">

                        <!-- Tipe Pemesanan -->
                        <div class="relative">
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#013049]/65 mb-1.5">Tipe Pemesanan</label>
                            <button type="button" @click="openMenu = openMenu === 'order_type' ? null : 'order_type'"
                                :aria-expanded="openMenu === 'order_type'"
                                aria-haspopup="listbox"
                                class="w-full flex items-center justify-between gap-2 rounded-2xl border bg-white px-3.5 py-2.5 text-xs font-bold text-[#013049] focus:outline-none cursor-pointer transition-all duration-200"
                                :class="openMenu === 'order_type' ? 'border-[#910E19] ring-2 ring-[#910E19]/20' : 'border-[#DDD4C0] hover:border-[#013049]/40'">
                                <span class="truncate" x-text="labelFor(orderTypeOptions, orderType)"></span>
                                <svg class="w-4 h-4 shrink-0 text-[#013049]/70 transition-transform duration-200"
                                    :class="openMenu === 'order_type' ? 'rotate-180 text-[#910E19]' : ''"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="openMenu === 'order_type'" x-cloak
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-1.5 scale-[0.98]"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 -translate-y-1.5 scale-[0.98]"
                                role="listbox"
                                class="absolute left-0 right-0 z-40 mt-1.5 rounded-2xl bg-[#FEF9F1] shadow-2xl border border-[#013049]/15 p-1.5 space-y-1">
                                <template x-for="opt in orderTypeOptions" :key="opt.value">
                                    <button type="button" role="option"
                                        :aria-selected="orderType === opt.value"
                                        @click="pickOrderType(opt.value)"
                                        class="w-full flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-xs font-bold transition-all duration-150 cursor-pointer"
                                        :class="orderType === opt.value ? 'bg-[#910E19] text-[#FEF9F1] shadow-sm' : 'text-[#013049] hover:bg-[#013049]/8'">
                                        <span x-text="opt.label"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Urutkan -->
                        <div class="relative">
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#013049]/65 mb-1.5">Urutkan</label>
                            <button type="button" @click="openMenu = openMenu === 'sort' ? null : 'sort'"
                                :aria-expanded="openMenu === 'sort'"
                                aria-haspopup="listbox"
                                class="w-full flex items-center justify-between gap-2 rounded-2xl border bg-white px-3.5 py-2.5 text-xs font-bold text-[#013049] focus:outline-none cursor-pointer transition-all duration-200"
                                :class="openMenu === 'sort' ? 'border-[#910E19] ring-2 ring-[#910E19]/20' : 'border-[#DDD4C0] hover:border-[#013049]/40'">
                                <span class="truncate" x-text="labelFor(sortOptions, sort)"></span>
                                <svg class="w-4 h-4 shrink-0 text-[#013049]/70 transition-transform duration-200"
                                    :class="openMenu === 'sort' ? 'rotate-180 text-[#910E19]' : ''"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="openMenu === 'sort'" x-cloak
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-1.5 scale-[0.98]"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 -translate-y-1.5 scale-[0.98]"
                                role="listbox"
                                class="absolute left-0 right-0 z-40 mt-1.5 rounded-2xl bg-[#FEF9F1] shadow-2xl border border-[#013049]/15 p-1.5 space-y-1">
                                <template x-for="opt in sortOptions" :key="opt.value">
                                    <button type="button" role="option"
                                        :aria-selected="sort === opt.value"
                                        @click="pickSort(opt.value)"
                                        class="w-full flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-xs font-bold transition-all duration-150 cursor-pointer"
                                        :class="sort === opt.value ? 'bg-[#910E19] text-[#FEF9F1] shadow-sm' : 'text-[#013049] hover:bg-[#013049]/8'">
                                        <span x-text="opt.label"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div id="ithings-catalog-results" class="transition-all duration-300 ease-out">
            @php
                $hasAnyActiveQuery = $search !== '' || $categoryId || $orderType !== '' || $sort !== 'latest';
            @endphp

            <!-- Catalog Results Bar -->
            @if ($products->total() > 0)
                <div class="{{ $products->total() === 1 ? 'max-w-4xl' : 'max-w-6xl' }} mx-auto pt-4 sm:pt-6 px-1 flex flex-wrap items-center justify-between gap-2 text-xs text-[#FEF9F1]/75">
                    <div class="font-bold">
                        Menampilkan <span class="text-[#FEF9F1] font-extrabold">{{ $products->count() }}</span>
                        @if ($products->total() > $products->count())
                            dari <span class="text-[#FEF9F1] font-extrabold">{{ $products->total() }}</span>
                        @endif
                        produk
                        @if ($search !== '')
                            untuk "<span class="text-[#FEF9F1] font-extrabold">{{ $search }}</span>"
                        @endif
                    </div>

                    @if ($hasAnyActiveQuery)
                        <a href="{{ route('frontpage.ithings.index') }}" data-reset-inline
                            class="inline-flex items-center gap-1 rounded-full bg-[#FEF9F1]/12 hover:bg-[#FEF9F1]/22 border border-[#FEF9F1]/25 px-3 py-1 text-[11px] font-bold text-[#FEF9F1] transition">
                            <span>Reset Pencarian &amp; Filter</span>
                        </a>
                    @endif
                </div>
            @endif

            <!-- Products Section -->
            <div class="products-cards-section">
                @if ($products->total() === 1 && $products->count() === 1)
                    {{-- Flagship Spotlight Layout for Single-Product Drops --}}
                    @php
                        $featuredProduct = $products->first();
                        $featuredPhotos = $featuredProduct->all_photos;
                        $featuredVariants = $featuredProduct->variant_options;
                        $featuredExcerpt = \Illuminate\Support\Str::limit(
                            trim(preg_replace('/\s+/', ' ', strip_tags((string) $featuredProduct->description))),
                            170
                        );
                    @endphp
                    <article class="flagship-card group max-w-4xl mx-auto opacity-0 translate-y-8 transition-all duration-700 ease-out" data-animate>
                        <a href="{{ route('frontpage.ithings.show', $featuredProduct->slug) }}"
                            class="grid grid-cols-1 md:grid-cols-12 items-stretch rounded-[28px] sm:rounded-[34px] bg-[#FEF9F1] text-[#013049] overflow-hidden border border-[#FEF9F1]/30 shadow-[0_24px_60px_rgba(0,0,0,0.38)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_30px_70px_rgba(0,0,0,0.48)]">
                            <!-- Left Image Frame -->
                            <div class="md:col-span-5 p-3.5 sm:p-5 bg-[#F5EFE4] flex items-center justify-center">
                                <div class="relative w-full aspect-square rounded-2xl sm:rounded-[24px] overflow-hidden bg-white shadow-inner">
                                    <img loading="lazy" decoding="async" src="{{ $featuredPhotos[0] }}" alt="{{ $featuredProduct->name }}"
                                        onerror="this.onerror=null;this.src='{{ asset('img/placeholder/product-image-default.svg') }}';"
                                        class="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]" />

                                    @if ($featuredProduct->badge_label)
                                        <span class="absolute top-3 left-3 rounded-full bg-[#910E19] text-[#FEF9F1] px-3 py-1 text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wide shadow-md">
                                            {{ $featuredProduct->badge_label }}
                                        </span>
                                    @endif

                                    @if ($featuredProduct->model_3d_url)
                                        <span class="absolute bottom-3 left-3 inline-flex items-center gap-1 rounded-full bg-[#013049]/90 text-[#FEF9F1] px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide shadow-md">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z" />
                                            </svg>
                                            <span>3D 360°</span>
                                        </span>
                                    @endif

                                    @if (! $featuredProduct->isAvailableForOrder())
                                        <span class="absolute top-3 right-3 rounded-full bg-slate-800/95 text-[#FEF9F1] px-3 py-1 text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wide shadow-md">
                                            Habis
                                        </span>
                                    @else
                                        <span class="absolute top-3 right-3 rounded-full px-3 py-1 text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wide shadow-md {{ $featuredProduct->order_type === 'ready' ? 'bg-emerald-100 text-emerald-900' : 'bg-[#013049] text-[#FEF9F1]' }}">
                                            {{ $featuredProduct->order_type_label }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Right Details -->
                            <div class="md:col-span-7 p-5 sm:p-7 md:p-8 flex flex-col justify-between text-left">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 mb-3">
                                        <span class="inline-flex items-center rounded-full bg-[#013049]/10 text-[#013049] px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider">
                                            {{ $featuredProduct->category?->name ?? 'iThings' }}
                                        </span>
                                        @if (($featuredProduct->sold_count ?? 0) > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-[#910E19]/10 text-[#910E19] px-3 py-1 text-[11px] font-extrabold">
                                                Terjual {{ (int) $featuredProduct->sold_count }}
                                            </span>
                                        @endif
                                    </div>

                                    <h2 class="text-xl sm:text-2xl md:text-3xl font-black text-[#013049] leading-tight group-hover:text-[#910E19] transition-colors">
                                        {{ $featuredProduct->name }}
                                    </h2>

                                    <div class="mt-3 flex flex-wrap items-baseline gap-2.5">
                                        <span class="text-2xl sm:text-3xl font-black text-[#910E19] tracking-tight">
                                            {{ $featuredProduct->formatted_price }}
                                        </span>
                                        @if ($featuredProduct->formatted_compare_price)
                                            <span class="text-sm font-bold text-[#013049]/45 line-through">
                                                {{ $featuredProduct->formatted_compare_price }}
                                            </span>
                                            <span class="rounded-full bg-[#910E19] text-[#FEF9F1] px-2.5 py-0.5 text-[11px] font-black">
                                                -{{ $featuredProduct->discount_percent }}%
                                            </span>
                                        @endif
                                    </div>

                                    @if ($featuredExcerpt !== '')
                                        <p class="mt-3.5 text-xs sm:text-sm text-[#013049]/75 leading-relaxed">
                                            {{ $featuredExcerpt }}
                                        </p>
                                    @endif

                                    @if (! empty($featuredVariants))
                                        <div class="mt-4">
                                            <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#013049]/55 mb-1.5">Pilihan Ukuran / Varian</span>
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach (array_slice($featuredVariants, 0, 7) as $variant)
                                                    <span class="rounded-lg bg-white border border-[#013049]/15 px-2.5 py-1 text-[11px] font-extrabold text-[#013049]">
                                                        {{ $variant }}
                                                    </span>
                                                @endforeach
                                                @if (count($featuredVariants) > 7)
                                                    <span class="rounded-lg bg-[#013049]/8 px-2.5 py-1 text-[11px] font-extrabold text-[#013049]/75">
                                                        +{{ count($featuredVariants) - 7 }} lainnya
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-6 pt-4 border-t border-[#013049]/10 flex flex-wrap items-center justify-between gap-3">
                                    <span class="text-xs font-bold text-[#013049]/65">
                                        @if ($featuredProduct->isAvailableForOrder())
                                            Tersedia untuk pemesanan
                                        @else
                                            Stok sedang habis
                                        @endif
                                    </span>
                                    <span class="inline-flex items-center gap-2 rounded-full bg-[#910E19] group-hover:bg-[#740a13] text-[#FEF9F1] px-5 py-2.5 text-xs sm:text-sm font-extrabold shadow-md transition-all">
                                        <span>Lihat Detail &amp; Pesan</span>
                                        <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                        </svg>
                                    </span>
                                </div>
                            </div>
                        </a>
                    </article>
                @else
                    {{-- Multi-Product Responsive Grid --}}
                    <div class="products-cards-grid">
                        @forelse ($products as $index => $product)
                            @php
                                $cardPhotos = $product->all_photos;
                            @endphp
                            <article class="product-card group opacity-0 translate-y-8 transition-all duration-700 ease-out"
                                style="transition-delay: {{ $index * 60 }}ms" data-animate>
                                <a href="{{ route('frontpage.ithings.show', $product->slug) }}" class="product-card-link">
                                    <div class="p-2.5 pb-0 sm:p-3.5 sm:pb-0">
                                        <div class="product-card-image rounded-xl sm:rounded-2xl">
                                            <img loading="lazy" decoding="async" src="{{ $cardPhotos[0] }}" alt="{{ $product->name }}"
                                                onerror="this.onerror=null;this.src='{{ asset('img/placeholder/product-image-default.svg') }}';"
                                                class="transition-transform duration-500 ease-out group-hover:scale-[1.04]" />

                                            @if ($product->badge_label)
                                                <span class="absolute top-2 left-2 rounded-full bg-[#910E19] text-[#FEF9F1] px-2.5 py-0.5 sm:py-1 text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wide shadow-sm">
                                                    {{ $product->badge_label }}
                                                </span>
                                            @endif

                                            @if ($product->model_3d_url)
                                                <span class="absolute bottom-2 left-2 inline-flex items-center gap-1 rounded-full bg-[#013049]/90 text-[#FEF9F1] px-2 py-0.5 text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wide shadow-sm">
                                                    <span>3D 360°</span>
                                                </span>
                                            @endif

                                            @if (! $product->isAvailableForOrder())
                                                <span class="absolute top-2 right-2 rounded-full bg-slate-800/95 text-[#FEF9F1] px-2.5 py-0.5 sm:py-1 text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wide shadow-sm">
                                                    Habis
                                                </span>
                                            @else
                                                <span class="absolute top-2 right-2 rounded-full px-2.5 py-0.5 sm:py-1 text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wide shadow-sm {{ $product->order_type === 'ready' ? 'bg-emerald-100 text-emerald-900' : 'bg-[#013049]/95 text-[#FEF9F1]' }}">
                                                    {{ $product->order_type_label }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="product-card-content">
                                        <div class="flex items-center justify-between gap-1.5 mb-1.5">
                                            <span class="inline-flex items-center rounded-full bg-[#013049]/10 text-[#013049] px-2.5 py-0.5 text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wide truncate max-w-[65%]">
                                                {{ $product->category?->name ?? 'iThings' }}
                                            </span>

                                            @if (($product->sold_count ?? 0) > 0)
                                                <span class="text-[10px] sm:text-[11px] font-bold text-[#013049]/65 shrink-0">
                                                    Terjual {{ (int) $product->sold_count }}
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="product-card-title group-hover:text-[#910E19] transition-colors">
                                            {{ $product->name }}
                                        </h3>

                                        <div class="mt-auto pt-3 flex items-end justify-between gap-2">
                                            <div>
                                                @if ($product->formatted_compare_price)
                                                    <div class="flex items-center gap-1.5 mb-0.5">
                                                        <span class="text-[10px] sm:text-xs font-semibold text-[#013049]/45 line-through">{{ $product->formatted_compare_price }}</span>
                                                        <span class="rounded-full bg-[#910E19] text-[#FEF9F1] px-1.5 py-0.5 text-[9px] sm:text-[10px] font-black">-{{ $product->discount_percent }}%</span>
                                                    </div>
                                                @endif
                                                <span class="product-price">{{ $product->formatted_price }}</span>
                                            </div>

                                            <span class="inline-flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#910E19] text-[#FEF9F1] shrink-0 shadow-sm transition-transform duration-200 group-hover:translate-x-0.5 group-hover:bg-[#740a13]" aria-hidden="true">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                                </svg>
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            </article>
                        @empty
                            <div class="no-products col-span-full text-center py-12 sm:py-16 px-4 text-[#FEF9F1] w-full">
                                <div class="max-w-md mx-auto rounded-3xl bg-[#02314A] border border-[#FEF9F1]/15 p-8 shadow-xl">
                                    <h3 class="text-lg sm:text-xl font-extrabold mb-1.5">Tidak ada produk ditemukan</h3>
                                    <p class="text-xs sm:text-sm text-[#FEF9F1]/75">Silakan coba kata kunci, kategori, atau filter lainnya.</p>
                                    @if ($hasAnyActiveQuery)
                                        <a href="{{ route('frontpage.ithings.index') }}" data-reset-inline
                                            class="mt-4 inline-flex items-center justify-center rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] px-5 py-2 text-xs font-extrabold transition">
                                            Tampilkan Semua Produk
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforelse
                    </div>
                @endif
            </div>

            <!-- Pagination Section (only shown when multiple pages exist) -->
            @if ($products->hasPages())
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
        </div>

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
                background-color: #FEF9F1;
                padding: 44px 20px 60px 20px;
                text-align: center;
                border-radius: 0 0 88px 88px;
                width: 100%;
                position: relative;
                overflow: hidden;
            }
            .ithings-wrapper {
                background-color: #013049;
                width: 100%;
                padding: 0 20px;
                display: flex;
                flex-direction: column;
            }
            .ithings-title {
                font-size: 2.75rem;
                font-weight: 900;
                color: #FEF9F1;
                background: #910E19;
                padding: 14px 36px;
                border-radius: 999px;
                display: inline-block;
                margin: 0 0 18px;
                letter-spacing: 0.03em;
                box-shadow: 0 12px 28px rgba(145, 14, 25, 0.28);
            }
            .ithings-subtitle {
                font-size: 2.75rem;
                color: #013049;
                margin-bottom: 16px;
                font-weight: 900;
                letter-spacing: -0.01em;
                line-height: 1.15;
            }
            .theme-card { max-width: 820px; margin: 0 auto; color: #013049; font-weight: 600; }

            .carousel-section-fullwidth {
                width: 100vw;
                position: relative;
                left: 50%;
                right: 50%;
                margin-left: -50vw;
                margin-right: -50vw;
                padding: 52px 0 36px;
                background: linear-gradient(180deg, #013049 0%, #01243a 100%);
                overflow: hidden;
            }
            .carousel-wrapper-fullwidth {
                position: relative;
                overflow: hidden;
                width: 100%;
                -webkit-mask-image: linear-gradient(to right, transparent 0%, black 7%, black 93%, transparent 100%);
                mask-image: linear-gradient(to right, transparent 0%, black 7%, black 93%, transparent 100%);
            }
            .carousel-track-fullwidth {
                display: flex;
                gap: 22px;
                width: max-content;
                animation: carousel-scroll 42s linear infinite;
                will-change: transform;
            }
            .carousel-track-fullwidth:hover { animation-play-state: paused; }
            @keyframes carousel-scroll {
                0% { transform: translateX(0); }
                100% { transform: translateX(calc(-50% - 11px)); }
            }
            .carousel-slide-fullwidth { flex: 0 0 300px; height: 320px; position: relative; }
            .carousel-link-fullwidth { display: block; width: 100%; height: 100%; text-decoration: none; position: relative; }
            .carousel-image-wrapper {
                width: 100%;
                height: 100%;
                border-radius: 22px;
                overflow: hidden;
                position: relative;
                border: 1px solid rgba(254, 249, 241, 0.16);
                box-shadow: 0 16px 40px rgba(0, 0, 0, 0.36);
            }
            .carousel-image-wrapper img { width: 100%; height: 100%; object-fit: cover; }
            .carousel-overlay {
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
                background: linear-gradient(to top, rgba(1, 24, 38, 0.96) 0%, rgba(1, 24, 38, 0.78) 55%, transparent 100%);
                padding: 36px 20px 18px;
            }
            .carousel-product-name { color: #FEF9F1; font-size: 1.05rem; font-weight: 800; margin-bottom: 4px; line-height: 1.3; }
            .carousel-product-price { color: #FEF9F1; font-size: 1.25rem; font-weight: 900; }

            .search-section { padding: 36px 0 8px 0; text-align: center; background-color: #013049; }
            .search-container { max-width: 1000px; margin: 0 auto; width: 100%; }
            .search-input-wrapper { display: flex; justify-content: center; align-items: center; width: 100%; position: relative; }
            .search-input {
                flex: 1;
                height: 48px;
                padding: 10px 50px 10px 22px;
                border: 2px solid rgba(254, 249, 241, 0.45);
                border-radius: 999px;
                font-size: 0.95rem;
                background: rgba(254, 249, 241, 0.08);
                color: #FEF9F1;
                outline: none;
                transition: border-color 0.2s ease, background-color 0.2s ease;
            }
            .search-input:focus { border-color: #FEF9F1; background: rgba(254, 249, 241, 0.14); }
            .search-input::placeholder { color: rgba(254, 249, 241, 0.72); font-size: 0.95rem; }
            .search-button {
                position: absolute;
                right: 8px;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                cursor: pointer;
                width: 36px;
                height: 36px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .search-button::before {
                content: '';
                display: inline-block;
                width: 20px;
                height: 20px;
                background-image: url('data:image/svg+xml;utf8,<svg fill="none" stroke="%23FEF9F1" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>');
                background-size: contain;
                background-repeat: no-repeat;
            }

            .quick-cat-pill {
                display: inline-flex;
                align-items: center;
                padding: 7px 16px;
                border-radius: 999px;
                font-size: 0.8rem;
                font-weight: 800;
                text-decoration: none;
                color: rgba(254, 249, 241, 0.85);
                background: rgba(254, 249, 241, 0.08);
                border: 1.5px solid rgba(254, 249, 241, 0.22);
                transition: all 0.2s ease;
                cursor: pointer;
            }
            .quick-cat-pill:hover {
                background: rgba(254, 249, 241, 0.18);
                border-color: rgba(254, 249, 241, 0.55);
                color: #FEF9F1;
                transform: translateY(-1px);
            }
            .quick-cat-pill.active {
                background: #FEF9F1;
                border-color: #FEF9F1;
                color: #013049;
                box-shadow: 0 6px 16px rgba(0, 0, 0, 0.22);
            }

            .filter-chip {
                background: #fff;
                color: #013049;
                padding: 8px 16px;
                border-radius: 999px;
                text-decoration: none;
                font-weight: 700;
                font-size: 0.8rem;
                border: 1.5px solid #DDD4C0;
                transition: transform 0.2s ease, background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
                cursor: pointer;
            }
            .filter-chip:hover {
                background: #F2ECE0;
                border-color: #013049;
                transform: translateY(-1px);
            }
            .filter-chip:active { transform: scale(0.96); }
            .filter-chip.active {
                background: #910E19;
                border-color: #910E19;
                color: #FEF9F1;
                box-shadow: 0 6px 14px rgba(145, 14, 25, 0.25);
            }

            .products-cards-section { padding: 24px 0 84px; background-color: #013049; }
            .products-cards-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 24px;
                max-width: 1080px;
                margin: 0 auto;
            }
            .product-card {
                background: #FEF9F1;
                border-radius: 26px;
                border: 1px solid rgba(254, 249, 241, 0.24);
                overflow: hidden;
                box-shadow: 0 16px 36px rgba(0, 0, 0, 0.3);
                transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease;
            }
            .product-card:hover { transform: translateY(-6px); box-shadow: 0 24px 48px rgba(0, 0, 0, 0.42); }
            .product-card-link { display: flex; flex-direction: column; text-decoration: none; color: #013049; height: 100%; }
            .product-card-image { position: relative; aspect-ratio: 1 / 1; overflow: hidden; background: #F5EFE4; }
            .product-card-image img { width: 100%; height: 100%; object-fit: cover; }
            .product-card-content { padding: 14px 18px 18px; display: flex; flex-direction: column; flex: 1; text-align: left; }
            .product-card-title {
                font-size: 1.05rem;
                font-weight: 800;
                color: #013049;
                line-height: 1.35;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            .product-price { color: #910E19; font-size: 1.25rem; font-weight: 900; display: block; line-height: 1.15; }

            .pagination-section { text-align: center; padding: 0 0 72px; background-color: #013049; }
            .pagination-wrapper { display: flex; align-items: center; justify-content: center; gap: 8px; }
            .pagination-btn {
                background: #910E19;
                color: #FEF9F1;
                width: 40px;
                height: 40px;
                border-radius: 10px;
                font-size: 1.6rem;
                font-weight: 700;
                line-height: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                text-decoration: none;
                transition: background-color 0.2s ease, transform 0.2s ease;
            }
            .pagination-btn:hover { background: #740a13; transform: translateY(-1px); }
            .page-info {
                color: #013049;
                font-weight: 800;
                font-size: 0.95rem;
                background: #FEF9F1;
                height: 40px;
                min-width: 64px;
                padding: 0 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 10px;
            }

            .footer-image-section { width: 100%; text-align: center; margin: auto 0 0 0; }
            .footer-image-container {
                background: #FEF9F1;
                width: 100vw;
                position: relative;
                left: 50%;
                right: 50%;
                margin-left: -50vw;
                margin-right: -50vw;
                padding: 32px 0;
                display: flex;
                justify-content: center;
                align-items: center;
            }
            .footer-image-wrapper { width: 100%; text-align: center; position: relative; }
            .footer-image {
                max-width: 1600px;
                width: 100%;
                height: auto;
                display: block;
                margin: 0 auto;
                position: absolute;
                top: -40px;
                left: 50%;
                transform: translateX(-50%);
            }

            @media (max-width: 1024px) {
                .products-cards-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
            }
            @media (max-width: 768px) {
                .footer-image-section { display: none; }
                .ithings-header { padding: 28px 16px 34px; border-radius: 0 0 36px 36px; }
                .ithings-title { font-size: 1.35rem; padding: 8px 22px; margin: 0 0 10px; box-shadow: 0 6px 18px rgba(145, 14, 25, 0.22); }
                .ithings-subtitle { font-size: 1.25rem; margin-bottom: 10px; }
                .ithings-wrapper { padding: 0 12px 72px; }
                .carousel-section-fullwidth { padding: 24px 0 16px; }
                .carousel-track-fullwidth { gap: 14px; }
                .carousel-slide-fullwidth { flex: 0 0 210px; height: 220px; }
                .carousel-image-wrapper { border-radius: 16px; }
                .carousel-overlay { padding: 18px 14px 12px; }
                .carousel-product-name { font-size: 0.875rem; margin-bottom: 2px; }
                .carousel-product-price { font-size: 1rem; }
                .search-section { padding: 20px 0 8px; }
                .search-input { height: 42px; padding: 8px 42px 8px 16px; font-size: 0.85rem; }
                .search-input::placeholder { font-size: 0.85rem; }
                .quick-cat-pill { padding: 6px 12px; font-size: 0.72rem; }
                .filter-chip { padding: 6px 12px; font-size: 0.75rem; }
                .products-cards-section { padding: 16px 0 28px; }
                .products-cards-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
                .no-products { grid-column: 1 / -1; }
                .product-card { border-radius: 18px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.24); }
                .product-card:hover { transform: none; }
                .product-card-content { padding: 10px 11px 13px; }
                .product-card-title { font-size: 0.85rem; line-height: 1.3; }
                .product-price { font-size: 0.95rem; }
                .pagination-section { padding: 8px 0 28px; }
                .pagination-btn { width: 34px; height: 34px; font-size: 1.3rem; }
                .page-info { height: 34px; min-width: 48px; font-size: 0.85rem; }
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
                }, 200);

                // Smooth AJAX category, filter, search, and pagination without full page reload
                const baseCatalogUrl = @json(route('frontpage.ithings.index'));
                const resultsContainer = document.getElementById('ithings-catalog-results');
                const searchForm = document.getElementById('ithings-search-form');
                const filterForm = document.getElementById('ithings-filter-form');
                const filterBadge = document.getElementById('ithings-filter-badge');
                const resetBtn = document.getElementById('ithings-reset-filters');
                const pills = Array.from(document.querySelectorAll('[data-category-pill]'));
                let activeFetchController = null;

                function syncFormStateFromUrl(urlObj) {
                    const cat = urlObj.searchParams.get('category') || '';
                    const q = urlObj.searchParams.get('q') || '';
                    const orderType = urlObj.searchParams.get('order_type') || '';
                    const sort = urlObj.searchParams.get('sort') || 'latest';

                    pills.forEach((pill) => {
                        pill.classList.toggle('active', (pill.dataset.categoryId || '') === cat);
                    });

                    const activeCount = (cat ? 1 : 0) + (orderType ? 1 : 0) + (sort !== 'latest' ? 1 : 0);
                    if (filterBadge) {
                        filterBadge.textContent = String(activeCount);
                        filterBadge.classList.toggle('hidden', activeCount === 0);
                        filterBadge.classList.toggle('inline-flex', activeCount > 0);
                    }

                    if (searchForm) {
                        const catInput = searchForm.querySelector('input[name="category"]');
                        const qInput = searchForm.querySelector('input[name="q"]');
                        if (catInput) catInput.value = cat;
                        if (qInput && qInput.value !== q) qInput.value = q;
                    }

                    if (filterForm) {
                        const catInput = filterForm.querySelector('input[name="category"]');
                        const qInput = filterForm.querySelector('input[name="q"]');
                        const typeInput = filterForm.querySelector('[name="order_type"]');
                        const sortInput = filterForm.querySelector('[name="sort"]');
                        if (catInput) catInput.value = cat;
                        if (qInput) qInput.value = q;
                        if (typeInput) typeInput.value = orderType;
                        if (sortInput) sortInput.value = sort;
                    }
                    window.dispatchEvent(new CustomEvent('ithings-filter-synced', { detail: { orderType, sort } }));
                }

                function buildCatalogUrl(overrides = {}) {
                    const url = new URL(baseCatalogUrl, window.location.origin);
                    const q = overrides.q !== undefined ? overrides.q : (searchForm?.querySelector('input[name="q"]')?.value.trim() || '');
                    const cat = overrides.category !== undefined ? overrides.category : (filterForm?.querySelector('input[name="category"]')?.value || '');
                    const orderType = overrides.order_type !== undefined ? overrides.order_type : (filterForm?.querySelector('[name="order_type"]')?.value || '');
                    const sort = overrides.sort !== undefined ? overrides.sort : (filterForm?.querySelector('[name="sort"]')?.value || 'latest');

                    if (q) url.searchParams.set('q', q);
                    if (cat) url.searchParams.set('category', cat);
                    if (orderType) url.searchParams.set('order_type', orderType);
                    if (sort && sort !== 'latest') url.searchParams.set('sort', sort);
                    if (overrides.page && overrides.page !== '1') url.searchParams.set('page', overrides.page);

                    return url;
                }

                async function loadCatalog(targetUrl, pushHistory = true) {
                    if (!resultsContainer) return;

                    const urlObj = targetUrl instanceof URL ? targetUrl : new URL(targetUrl, window.location.origin);
                    syncFormStateFromUrl(urlObj);

                    if (activeFetchController) activeFetchController.abort();
                    activeFetchController = new AbortController();

                    resultsContainer.style.opacity = '0.4';
                    resultsContainer.style.transform = 'translateY(6px)';

                    try {
                        const res = await fetch(urlObj.toString(), {
                            signal: activeFetchController.signal,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);

                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextResults = doc.getElementById('ithings-catalog-results');
                        if (!nextResults) {
                            window.location.href = urlObj.toString();
                            return;
                        }

                        resultsContainer.innerHTML = nextResults.innerHTML;
                        resultsContainer.querySelectorAll('[data-animate]').forEach((el) => {
                            el.classList.remove('opacity-0', 'translate-y-8');
                            el.classList.add('opacity-100', 'translate-y-0');
                        });

                        if (pushHistory) {
                            window.history.pushState({ catalogUrl: urlObj.toString() }, '', urlObj.toString());
                        }
                    } catch (err) {
                        if (err.name === 'AbortError') return;
                        window.location.href = urlObj.toString();
                        return;
                    }

                    requestAnimationFrame(() => {
                        resultsContainer.style.opacity = '1';
                        resultsContainer.style.transform = 'translateY(0)';
                    });
                }

                pills.forEach((pill) => {
                    pill.addEventListener('click', (e) => {
                        e.preventDefault();
                        const catId = pill.dataset.categoryId || '';
                        loadCatalog(buildCatalogUrl({ category: catId, page: null }));
                    });
                });

                if (searchForm) {
                    searchForm.addEventListener('submit', (e) => {
                        e.preventDefault();
                        loadCatalog(buildCatalogUrl({ page: null }));
                    });
                }

                if (filterForm) {
                    filterForm.querySelectorAll('[name="order_type"], [name="sort"]').forEach((el) => {
                        el.addEventListener('change', () => {
                            loadCatalog(buildCatalogUrl({ page: null }));
                        });
                    });
                }

                if (resetBtn) {
                    resetBtn.addEventListener('click', () => {
                        loadCatalog(buildCatalogUrl({ category: '', order_type: '', sort: 'latest', page: null }));
                    });
                }

                if (resultsContainer) {
                    resultsContainer.addEventListener('click', (e) => {
                        const pageLink = e.target.closest('.pagination-btn');
                        if (pageLink && pageLink.getAttribute('href')) {
                            e.preventDefault();
                            loadCatalog(pageLink.getAttribute('href'));
                            resultsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            return;
                        }

                        const inlineReset = e.target.closest('[data-reset-inline]');
                        if (inlineReset) {
                            e.preventDefault();
                            loadCatalog(buildCatalogUrl({ q: '', category: '', order_type: '', sort: 'latest', page: null }));
                        }
                    });
                }

                window.addEventListener('popstate', () => {
                    loadCatalog(window.location.href, false);
                });
            });
        </script>
    @endpush
</x-frontpage.layout>
