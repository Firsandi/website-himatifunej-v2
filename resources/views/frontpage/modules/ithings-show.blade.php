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
                            activeIdx: 0,
                            get activePhoto() { return this.photos[this.activeIdx] || this.photos[0]; },
                            prevPhoto() { this.activeIdx = (this.activeIdx - 1 + this.photos.length) % this.photos.length; },
                            nextPhoto() { this.activeIdx = (this.activeIdx + 1) % this.photos.length; },
                            showSizeChart: false
                        }">
                        <div class="product-featured-image">
                            <img loading="lazy" decoding="async" :src="activePhoto" alt="{{ $product->name }}" class="detail-image">

                            <template x-if="photos.length > 1">
                                <div>
                                    <button type="button" @click="prevPhoto()" aria-label="Gambar sebelumnya"
                                        class="absolute left-2 sm:left-3 top-1/2 -translate-y-1/2 z-20 w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-[#013049]/80 hover:bg-[#910E19] text-[#FEF9F1] flex items-center justify-center shadow-lg transition cursor-pointer">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                        </svg>
                                    </button>
                                    <button type="button" @click="nextPhoto()" aria-label="Gambar berikutnya"
                                        class="absolute right-2 sm:right-3 top-1/2 -translate-y-1/2 z-20 w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-[#013049]/80 hover:bg-[#910E19] text-[#FEF9F1] flex items-center justify-center shadow-lg transition cursor-pointer">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                    <div class="absolute bottom-2.5 sm:bottom-3 left-1/2 -translate-x-1/2 z-20 rounded-full bg-[#013049]/85 text-[#FEF9F1] px-2.5 py-0.5 sm:px-3 sm:py-1 text-[11px] sm:text-xs font-extrabold shadow"
                                        x-text="(activeIdx + 1) + ' / ' + photos.length"></div>
                                </div>
                            </template>

                            <div class="product-status-badge-detail {{ $product->isAvailableForOrder() ? 'status-available' : 'status-unavailable' }}">
                                {{ $product->isAvailableForOrder() ? $product->order_type_label : 'Habis / Belum Tersedia' }}
                            </div>
                            @if ($product->badge_label)
                                <div class="absolute top-3 left-3 sm:top-[25px] sm:left-[25px] rounded-full bg-[#013049] text-[#FEF9F1] px-2.5 py-1 sm:px-4 sm:py-2 text-[10px] sm:text-xs font-extrabold uppercase shadow-lg">
                                    {{ $product->badge_label }}
                                </div>
                            @endif
                        </div>

                        <template x-if="photos.length > 1">
                            <div class="flex gap-2 sm:gap-2.5 px-3.5 pt-3 sm:px-6 sm:pt-5 overflow-x-auto">
                                <template x-for="(photo, idx) in photos" :key="idx">
                                    <button type="button" @click="activeIdx = idx"
                                        :class="activeIdx === idx ? 'border-[#910E19] ring-2 ring-[#910E19]/30' : 'border-[#013049]/15 opacity-75 hover:opacity-100'"
                                        class="w-12 h-12 sm:w-16 sm:h-16 rounded-lg sm:rounded-xl overflow-hidden border-2 shrink-0 bg-white cursor-pointer transition">
                                        <img :src="photo" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                    </button>
                                </template>
                            </div>
                        </template>

                        <div class="product-detail-content opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
                            <div class="product-price-section">
                                @if ($product->formatted_compare_price)
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-sm sm:text-lg font-bold text-slate-400 line-through">{{ $product->formatted_compare_price }}</span>
                                        <span class="rounded-full bg-[#910E19] text-[#FEF9F1] px-2 py-0.5 sm:px-2.5 text-[10px] sm:text-xs font-black">Hemat {{ $product->discount_percent }}%</span>
                                    </div>
                                @endif
                                <h2 class="product-price-large">{{ $product->formatted_price }}</h2>
                                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 mt-2 sm:mt-3">
                                    @if (($product->sold_count ?? 0) > 0)
                                        <span class="inline-flex items-center rounded-full bg-[#013049]/10 text-[#013049] px-2.5 py-0.5 sm:px-3 sm:py-1 text-[11px] sm:text-xs font-extrabold">
                                            Sudah dipesan {{ (int) $product->sold_count }} pcs
                                        </span>
                                    @endif
                                    @if ($product->size_chart_photo)
                                        <button type="button" @click="showSizeChart = true"
                                            class="inline-flex items-center rounded-full border-2 border-[#013049] text-[#013049] hover:bg-[#013049] hover:text-[#FEF9F1] px-3 py-0.5 sm:px-3.5 sm:py-1 text-[11px] sm:text-xs font-extrabold transition cursor-pointer">
                                            Lihat Panduan Ukuran
                                        </button>
                                    @endif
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

                            @if ($product->isAvailableForOrder() && ($storeSettings['is_open'] ?? true))
                                @php
                                    $variantOptions = $product->variant_options;
                                    $optionGroups = $product->normalizedOptionGroups();
                                    $photoUrl = $product->photo
                                        ? asset('storage/' . $product->photo)
                                        : asset('img/placeholder/product-image-default.svg');
                                @endphp
                                <div class="mt-4 sm:mt-7 p-3.5 sm:p-5 rounded-xl sm:rounded-2xl bg-white border-2 border-[#013049]/15 space-y-3 sm:space-y-4 pb-4 sm:pb-6"
                                    x-data="{
                                        basePrice: {{ (float) $product->price }},
                                        variants: @js($variantOptions),
                                        optionGroups: @js($optionGroups),
                                        selectedVariant: @js($variantOptions[0] ?? ''),
                                        selectedOptions: {},
                                        qty: 1,
                                        notes: '',
                                        added: false,
                                        maxStock: {{ $product->order_type === 'ready' && $product->stock !== null ? (int) $product->stock : 100 }},
                                        init() {
                                            this.optionGroups.forEach((g) => {
                                                if (g.choices && g.choices.length > 0 && g.required) {
                                                    this.selectedOptions[g.name] = g.choices[0].label;
                                                }
                                            });
                                        },
                                        get extraPrice() {
                                            let extra = 0;
                                            this.optionGroups.forEach((g) => {
                                                const chosen = this.selectedOptions[g.name];
                                                const found = (g.choices || []).find((c) => c.label === chosen);
                                                if (found) extra += Number(found.extra_price) || 0;
                                            });
                                            return extra;
                                        },
                                        get effectiveUnitPrice() {
                                            return this.basePrice + this.extraPrice;
                                        },
                                        get resolvedVariantLabel() {
                                            if (this.optionGroups.length > 0) {
                                                return this.optionGroups
                                                    .map((g) => {
                                                        const chosen = this.selectedOptions[g.name];
                                                        if (!chosen) return null;
                                                        const found = (g.choices || []).find((c) => c.label === chosen);
                                                        const extra = found ? Number(found.extra_price) || 0 : 0;
                                                        return extra > 0
                                                            ? `${g.name}: ${chosen} (+Rp ${extra.toLocaleString('id-ID')})`
                                                            : `${g.name}: ${chosen}`;
                                                    })
                                                    .filter(Boolean)
                                                    .join(' | ');
                                            }
                                            return this.selectedVariant;
                                        },
                                        formatRupiah(n) {
                                            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
                                        },
                                        add(goCheckout = false) {
                                            const itemPayload = {
                                                key: `${{{ $product->id }}}::${this.resolvedVariantLabel || ''}::${this.notes || ''}`,
                                                product_id: {{ $product->id }},
                                                name: @js($product->name),
                                                variant: this.resolvedVariantLabel,
                                                selected_options: { ...this.selectedOptions },
                                                price: this.effectiveUnitPrice,
                                                quantity: this.qty,
                                                item_notes: this.notes,
                                                photo_url: @js($photoUrl),
                                                order_type: @js($product->order_type),
                                            };

                                            if (goCheckout) {
                                                try {
                                                    sessionStorage.setItem('himatif_ithings_direct_order_v1', JSON.stringify([itemPayload]));
                                                } catch (e) {}
                                                window.location.href = '{{ route('frontpage.ithings.checkout', ['mode' => 'direct']) }}';
                                            } else {
                                                window.ithingsAddToCart(itemPayload, true);
                                                this.added = true;
                                                setTimeout(() => this.added = false, 2000);
                                            }
                                        }
                                    }">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="text-sm sm:text-lg font-black text-[#013049] m-0">Pesan Produk Ini</h3>
                                        <div class="text-right">
                                            <div class="text-[10px] sm:text-[11px] font-bold text-[#013049]/60">Harga Terpilih</div>
                                            <div class="text-base sm:text-lg font-black text-[#910E19]" x-text="formatRupiah(effectiveUnitPrice * qty)"></div>
                                        </div>
                                    </div>

                                    <!-- Dynamic Option Groups (Size + Surcharges / Sleeve / Bundle Slots) -->
                                    <template x-if="optionGroups.length > 0">
                                        <div class="space-y-3 sm:space-y-4">
                                            <template x-for="group in optionGroups" :key="group.name">
                                                <div>
                                                    <div class="text-[11px] sm:text-xs font-extrabold uppercase text-[#013049]/75 mb-1.5 sm:mb-2">
                                                        <span x-text="group.name"></span>
                                                        <span x-show="group.required" class="text-[#910E19]">*</span>
                                                    </div>
                                                    <div class="flex flex-wrap gap-1.5 sm:gap-2">
                                                        <template x-for="choice in group.choices" :key="choice.label">
                                                            <button type="button"
                                                                @click="selectedOptions[group.name] = choice.label"
                                                                :class="selectedOptions[group.name] === choice.label ? 'bg-[#910E19] text-[#FEF9F1] border-[#910E19]' : 'bg-[#FEF9F1] text-[#013049] border-[#013049]/25'"
                                                                class="px-3 py-1.5 min-h-[34px] sm:px-3.5 sm:py-2 sm:min-h-[40px] rounded-full border-2 text-[11px] sm:text-xs font-extrabold transition cursor-pointer">
                                                                <span x-text="choice.label"></span>
                                                                <span x-show="Number(choice.extra_price) > 0" class="opacity-85"
                                                                    x-text="' (+Rp ' + Number(choice.extra_price).toLocaleString('id-ID') + ')'"></span>
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="optionGroups.length === 0 && variants.length > 0">
                                        <div>
                                            <div class="text-[11px] sm:text-xs font-extrabold uppercase text-[#013049]/70 mb-1.5 sm:mb-2">Pilih Ukuran / Varian</div>
                                            <div class="flex flex-wrap gap-1.5 sm:gap-2">
                                                <template x-for="opt in variants" :key="opt">
                                                    <button type="button" @click="selectedVariant = opt"
                                                        :class="selectedVariant === opt ? 'bg-[#910E19] text-[#FEF9F1] border-[#910E19]' : 'bg-[#FEF9F1] text-[#013049] border-[#013049]/25'"
                                                        class="px-3 py-1.5 min-h-[34px] sm:px-4 sm:py-2 sm:min-h-[40px] rounded-full border-2 text-[11px] sm:text-xs font-extrabold transition cursor-pointer"
                                                        x-text="opt"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <div class="flex items-center justify-between gap-3">
                                        <div class="text-[11px] sm:text-xs font-extrabold uppercase text-[#013049]/70">Jumlah</div>
                                        <div class="inline-flex items-center rounded-full border-2 border-[#013049]/20 bg-[#FEF9F1]">
                                            <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-9 h-9 sm:w-11 sm:h-11 font-black text-[#013049] cursor-pointer">-</button>
                                            <input type="number" x-model.number="qty" min="1" :max="maxStock"
                                                class="w-10 sm:w-12 text-center bg-transparent font-extrabold text-xs sm:text-sm text-[#013049] focus:outline-none">
                                            <button type="button" @click="qty = Math.min(maxStock, qty + 1)" class="w-9 h-9 sm:w-11 sm:h-11 font-black text-[#013049] cursor-pointer">+</button>
                                        </div>
                                    </div>

                                    <div class="hidden sm:flex flex-row gap-3 pt-2">
                                        <button type="button" @click="add(false)"
                                            class="flex-1 min-h-[46px] rounded-full border-2 border-[#910E19] bg-[#FEF9F1] hover:bg-[#910E19] text-[#910E19] hover:text-[#FEF9F1] font-extrabold py-3 px-5 text-sm transition cursor-pointer">
                                            <span x-text="added ? 'Ditambahkan ke Keranjang!' : '+ Tambah ke Keranjang'"></span>
                                        </button>
                                        <button type="button" @click="add(true)"
                                            class="flex-1 min-h-[46px] rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] font-extrabold py-3 px-5 text-sm shadow-md transition cursor-pointer">
                                            Pesan Langsung
                                        </button>
                                    </div>

                                    <!-- Mobile Sticky Bottom Action Bar (teleported to body so CSS transforms never trap position:fixed) -->
                                    <template x-teleport="body">
                                        <div class="sm:hidden fixed inset-x-0 bottom-0 z-40 bg-[#FEF9F1]/95 backdrop-blur-md border-t border-[#013049]/15 px-3.5 py-2.5 shadow-[0_-6px_20px_rgba(1,48,73,0.14)]">
                                            <div class="flex items-center justify-between gap-2.5">
                                                <div class="min-w-0">
                                                    <div class="text-[10px] font-bold uppercase text-[#013049]/65">Total (<span x-text="qty"></span> pcs)</div>
                                                    <div class="text-sm font-black text-[#910E19] truncate" x-text="formatRupiah(effectiveUnitPrice * qty)"></div>
                                                </div>
                                                <div class="flex items-center gap-2 shrink-0">
                                                    <button type="button" @click="add(false)"
                                                        class="px-3 py-2 rounded-full border-2 border-[#910E19] bg-white text-[#910E19] text-[11px] font-extrabold cursor-pointer">
                                                        <span x-text="added ? 'Masuk!' : '+ Keranjang'"></span>
                                                    </button>
                                                    <button type="button" @click="add(true)"
                                                        class="px-3.5 py-2 rounded-full bg-[#910E19] text-white text-[11px] font-extrabold shadow-sm cursor-pointer">
                                                        Pesan
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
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

                        <div class="mt-5 text-center">
                            <a href="{{ route('frontpage.ithings.index') }}" class="view-all-link">
                                Tampilkan Semua Produk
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
            @media (max-width: 992px) { .product-content-grid { grid-template-columns: 1fr; gap: 18px; } }
            @media (max-width: 768px) {
                .footer-image-section { display: none; }
                .ithings-header { padding: 22px 16px 28px; border-radius: 0 0 32px 32px; margin-bottom: 18px; }
                .header-title-section { gap: 10px; margin: 0 auto 12px; }
                .ithings-title { font-size: 0.95rem; padding: 6px 16px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2); }
                .ithings-subtitle { font-size: 0.85rem; letter-spacing: 1px; }
                .product-show-title { font-size: 1.35rem; margin-bottom: 8px; line-height: 1.25; }
                .product-meta { font-size: 0.78rem; }
                .product-category { padding: 3px 10px; font-size: 0.7rem; }
                .ithings-wrapper { padding: 0 12px 92px; }
                .product-main-content { border-radius: 16px; }
                .product-featured-image { max-height: 360px; }
                .product-status-badge-detail { top: 12px; right: 12px; padding: 5px 12px; font-size: 0.7rem; border-radius: 999px; }
                .product-detail-content { padding: 16px; }
                .product-price-section { margin-bottom: 14px; padding-bottom: 14px; }
                .product-price-large { font-size: 1.6rem; }
                .product-description { margin-bottom: 16px; }
                .product-description h3, .product-specifications h3 { font-size: 1rem; margin-bottom: 8px; }
                .product-description p { font-size: 0.875rem; line-height: 1.6; }
                .sidebar-card { padding: 16px; border-radius: 16px; }
                .sidebar-title { font-size: 1.05rem; margin-bottom: 14px; padding-bottom: 10px; }
                .sidebar-products { gap: 12px; }
                .sidebar-product-image { width: 52px; height: 52px; }
                .sidebar-product-title { font-size: 0.85rem; }
                .sidebar-product-price { font-size: 0.8rem; }
                .view-all-link { padding: 9px 18px; font-size: 0.8rem; }
                body.ithings-detail .ithings-cart-fab { bottom: 72px; }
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
                }, 300);
            });
        </script>
    @endpush
</x-frontpage.layout>
