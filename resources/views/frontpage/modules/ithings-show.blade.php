<x-frontpage.layout :title="$product->name . ' - iThings'" page-class="ithings-detail">
    @php
        $allPhotos = $product->all_photos;
        $model3dUrl = $product->model_3d_url;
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

    <div class="bg-[#FEF9F1] pt-16 pb-4 sm:pt-24 sm:pb-10 px-3 sm:px-6 rounded-b-[24px] sm:rounded-b-[64px]">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-bold text-[#013049]/75">
                <a href="{{ route('frontpage.ithings.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] px-3.5 py-1.5 text-xs font-extrabold transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Katalog iThings</span>
                </a>
                <span class="text-[#013049]/35">/</span>
                <span class="text-[#013049] font-extrabold">{{ $product->category?->name ?? 'Umum' }}</span>
            </div>
            <div class="hidden sm:flex items-center gap-2">
                <span class="rounded-full px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide {{ $product->isAvailableForOrder() ? 'bg-emerald-600 text-white' : 'bg-slate-500 text-white' }}">
                    {{ $product->isAvailableForOrder() ? $product->order_type_label : 'Habis / Belum Tersedia' }}
                </span>
                @if ($product->badge_label)
                    <span class="rounded-full bg-[#013049] text-[#FEF9F1] px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide">
                        {{ $product->badge_label }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-[#013049] py-4 sm:py-10 px-3 sm:px-6 pb-24 sm:pb-14">
        <div class="max-w-6xl mx-auto space-y-8 sm:space-y-12"
            x-data="{
                photos: @js($allPhotos),
                activeIdx: 0,
                touchStartX: 0,
                touchDeltaX: 0,
                get activePhoto() { return this.photos[this.activeIdx] || this.photos[0]; },
                prevPhoto() { this.activeIdx = (this.activeIdx - 1 + this.photos.length) % this.photos.length; },
                nextPhoto() { this.activeIdx = (this.activeIdx + 1) % this.photos.length; },
                onGalleryTouchStart(e) {
                    if (this.photos.length <= 1) return;
                    this.touchStartX = e.touches[0].clientX;
                    this.touchDeltaX = 0;
                },
                onGalleryTouchMove(e) {
                    if (this.photos.length <= 1) return;
                    this.touchDeltaX = e.touches[0].clientX - this.touchStartX;
                },
                onGalleryTouchEnd() {
                    if (this.photos.length <= 1) return;
                    if (this.touchDeltaX < -40) this.nextPhoto();
                    else if (this.touchDeltaX > 40) this.prevPhoto();
                    this.touchDeltaX = 0;
                },
                showSizeChart: false,
                showLightbox: false,
                showShareModal: false,
                shareLinkCopied: false,
                copyShareLink() {
                    navigator.clipboard?.writeText(window.location.href);
                    this.shareLinkCopied = true;
                    setTimeout(() => this.shareLinkCopied = false, 2000);
                },
                nativeShare() {
                    if (navigator.share) {
                        navigator.share({ title: @js($product->name), url: window.location.href }).catch(() => {});
                    }
                },
                has3d: @js(filled($model3dUrl)),
                model3dUrl: @js($model3dUrl),
                viewMode: 'photo',
                viewer3d: null,
                viewer3dLoading: false,
                viewer3dError: '',
                viewer3dAutoRotate: true,
                open3dMode() {
                    if (!this.has3d) return;
                    this.viewMode = '3d';
                    this.$nextTick(() => {
                        if (this.viewer3d || !this.$refs.canvas3d) return;
                        this.viewer3dLoading = true;
                        this.viewer3dError = '';
                        const tryMount = (attempts = 0) => {
                            if (typeof window.mountIthings3DViewer === 'function') {
                                this.viewer3d = window.mountIthings3DViewer(this.$refs.canvas3d, this.model3dUrl, {
                                    onLoaded: () => { this.viewer3dLoading = false; },
                                    onError: (msg) => { this.viewer3dLoading = false; this.viewer3dError = msg; },
                                    onAutoRotateChange: (val) => { this.viewer3dAutoRotate = val; }
                                });
                            } else if (attempts < 40) {
                                setTimeout(() => tryMount(attempts + 1), 100);
                            } else {
                                this.viewer3dLoading = false;
                                this.viewer3dError = 'Modul 3D belum siap. Muat ulang halaman untuk mencoba lagi.';
                            }
                        };
                        tryMount();
                    });
                },
                set3dAngle(preset) {
                    if (this.viewer3d) this.viewer3d.setView(preset);
                },
                toggle3dAutoRotate() {
                    this.viewer3dAutoRotate = !this.viewer3dAutoRotate;
                    if (this.viewer3d) this.viewer3d.setAutoRotate(this.viewer3dAutoRotate);
                }
            }">

            <!-- Main 2-Column Product Showcase Card -->
            <div class="bg-[#FEF9F1] rounded-[20px] sm:rounded-[32px] shadow-2xl overflow-hidden border border-white/10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-0">
                    <!-- Left Column: Proportional Sticky Gallery -->
                    <div class="lg:col-span-5 bg-[#F5EFE2] p-3 sm:p-6 lg:p-7 flex flex-col justify-start border-b lg:border-b-0 lg:border-r border-[#013049]/10">
                        <div class="lg:sticky lg:top-24 space-y-2.5 sm:space-y-4">
                            @if ($model3dUrl)
                                <div class="inline-flex w-full p-1 rounded-full bg-[#013049]/10 border border-[#013049]/12">
                                    <button type="button" @click="viewMode = 'photo'"
                                        :class="viewMode === 'photo' ? 'bg-[#013049] text-[#FEF9F1] shadow-sm' : 'text-[#013049]/75 hover:text-[#013049]'"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-full py-2 px-3 text-xs font-extrabold transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>Foto Produk</span>
                                    </button>
                                    <button type="button" @click="open3dMode()"
                                        :class="viewMode === '3d' ? 'bg-[#910E19] text-[#FEF9F1] shadow-sm' : 'text-[#013049]/75 hover:text-[#013049]'"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-full py-2 px-3 text-xs font-extrabold transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.27 6.96L12 12.01l8.73-5.05M12 22.08V12" />
                                        </svg>
                                        <span>Lihat 3D 360°</span>
                                    </button>
                                </div>
                            @endif

                            <!-- Photo Stage (supports swipe left/right on mobile) -->
                            <div x-show="viewMode === 'photo'"
                                @touchstart.passive="onGalleryTouchStart($event)"
                                @touchmove.passive="onGalleryTouchMove($event)"
                                @touchend="onGalleryTouchEnd()"
                                class="relative rounded-xl sm:rounded-2xl overflow-hidden bg-white border border-[#013049]/10 shadow-sm aspect-[4/3] sm:aspect-square max-h-[260px] sm:max-h-[440px] w-full flex items-center justify-center group select-none">
                                <img loading="lazy" decoding="async" :src="activePhoto" alt="{{ $product->name }}"
                                    onerror="this.onerror=null;this.src='{{ asset('img/placeholder/product-image-default.svg') }}';"
                                    @click="showLightbox = true"
                                    class="w-full h-full object-contain p-2 sm:p-3 cursor-zoom-in transition duration-300 group-hover:scale-[1.02]">

                                <button type="button" @click="showLightbox = true" aria-label="Perbesar gambar"
                                    class="absolute bottom-3 right-3 z-10 inline-flex items-center gap-1.5 rounded-full bg-[#013049]/85 hover:bg-[#910E19] text-[#FEF9F1] px-3 py-1.5 text-[11px] font-extrabold shadow-md transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m-3-3h6" />
                                    </svg>
                                    <span>Perbesar</span>
                                </button>

                                <div class="sm:hidden absolute top-2.5 right-2.5 z-10 rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase shadow {{ $product->isAvailableForOrder() ? 'bg-emerald-600 text-white' : 'bg-slate-500 text-white' }}">
                                    {{ $product->isAvailableForOrder() ? $product->order_type_label : 'Habis' }}
                                </div>
                                @if ($product->badge_label)
                                    <div class="sm:hidden absolute top-2.5 left-2.5 z-10 rounded-full bg-[#013049] text-[#FEF9F1] px-2.5 py-1 text-[10px] font-extrabold uppercase shadow">
                                        {{ $product->badge_label }}
                                    </div>
                                @endif

                                <template x-if="photos.length > 1">
                                    <div>
                                        <button type="button" @click.stop="prevPhoto()" aria-label="Gambar sebelumnya"
                                            class="absolute left-2.5 top-1/2 -translate-y-1/2 z-20 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#013049]/80 hover:bg-[#910E19] text-[#FEF9F1] flex items-center justify-center shadow-lg transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                            </svg>
                                        </button>
                                        <button type="button" @click.stop="nextPhoto()" aria-label="Gambar berikutnya"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 z-20 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#013049]/80 hover:bg-[#910E19] text-[#FEF9F1] flex items-center justify-center shadow-lg transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                        <div class="absolute bottom-3 left-3 z-10 rounded-full bg-[#013049]/80 text-[#FEF9F1] px-2.5 py-1 text-[10px] font-extrabold"
                                            x-text="(activeIdx + 1) + ' / ' + photos.length"></div>
                                    </div>
                                </template>
                            </div>

                            <template x-if="photos.length > 1">
                                <div x-show="viewMode === 'photo'" class="flex gap-2 overflow-x-auto pb-1">
                                    <template x-for="(photo, idx) in photos" :key="idx">
                                        <button type="button" @click="activeIdx = idx"
                                            :class="activeIdx === idx ? 'border-[#910E19] ring-2 ring-[#910E19]/25 opacity-100' : 'border-[#013049]/15 opacity-70 hover:opacity-100'"
                                            class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl overflow-hidden border-2 shrink-0 bg-white cursor-pointer transition p-0.5">
                                            <img :src="photo" alt="{{ $product->name }}" class="w-full h-full object-contain rounded-lg">
                                        </button>
                                    </template>
                                </div>
                            </template>

                            @if ($model3dUrl)
                                <!-- Interactive 3D Stage -->
                                <div x-show="viewMode === '3d'" x-cloak class="space-y-2.5">
                                    <div class="relative rounded-xl sm:rounded-2xl overflow-hidden bg-gradient-to-b from-[#FAF5EB] to-[#EDE5D5] border border-[#013049]/15 shadow-inner aspect-[4/3] sm:aspect-square max-h-[260px] sm:max-h-[440px] w-full">
                                        <div x-ref="canvas3d" class="w-full h-full cursor-grab active:cursor-grabbing"></div>

                                        <div x-show="viewer3dLoading" class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-[#FAF5EB]/90 text-[#013049]">
                                            <div class="w-8 h-8 rounded-full border-3 border-[#013049]/20 border-t-[#910E19] animate-spin"></div>
                                            <span class="text-xs font-extrabold">Memuat model 3D...</span>
                                        </div>

                                        <div x-show="viewer3dError" x-cloak class="absolute inset-0 flex items-center justify-center p-5 text-center bg-[#FAF5EB]/95">
                                            <p class="text-xs font-bold text-[#910E19]" x-text="viewer3dError"></p>
                                        </div>

                                        <div class="pointer-events-none absolute top-3 left-3 rounded-full bg-[#013049]/85 text-[#FEF9F1] px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider shadow-sm">
                                            3D Interaktif
                                        </div>

                                        <div class="pointer-events-none absolute bottom-3 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-[#013049]/75 text-[#FEF9F1] px-3 py-1 text-[10px] font-bold">
                                            Geser untuk putar 360° | Scroll untuk zoom
                                        </div>
                                    </div>

                                    <!-- Quick Camera Angle Presets -->
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <button type="button" @click="set3dAngle('front')"
                                                class="rounded-full bg-white hover:bg-[#013049] hover:text-[#FEF9F1] text-[#013049] border border-[#013049]/15 px-3 py-1 text-[11px] font-extrabold transition cursor-pointer">
                                                Depan
                                            </button>
                                            <button type="button" @click="set3dAngle('back')"
                                                class="rounded-full bg-white hover:bg-[#013049] hover:text-[#FEF9F1] text-[#013049] border border-[#013049]/15 px-3 py-1 text-[11px] font-extrabold transition cursor-pointer">
                                                Belakang
                                            </button>
                                            <button type="button" @click="set3dAngle('right')"
                                                class="rounded-full bg-white hover:bg-[#013049] hover:text-[#FEF9F1] text-[#013049] border border-[#013049]/15 px-3 py-1 text-[11px] font-extrabold transition cursor-pointer">
                                                Kanan
                                            </button>
                                            <button type="button" @click="set3dAngle('left')"
                                                class="rounded-full bg-white hover:bg-[#013049] hover:text-[#FEF9F1] text-[#013049] border border-[#013049]/15 px-3 py-1 text-[11px] font-extrabold transition cursor-pointer">
                                                Kiri
                                            </button>
                                        </div>

                                        <button type="button" @click="toggle3dAutoRotate()"
                                            :class="viewer3dAutoRotate ? 'bg-[#910E19] text-[#FEF9F1] border-[#910E19]' : 'bg-white text-[#013049] border-[#013049]/15'"
                                            class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-[11px] font-extrabold transition cursor-pointer">
                                            <span x-text="viewer3dAutoRotate ? 'Auto-Putar: On' : 'Auto-Putar: Off'"></span>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Right Column: Product Info, Order Panel & Description -->
                    <div class="lg:col-span-7 p-3.5 sm:p-6 lg:p-8 flex flex-col gap-3.5 sm:gap-5">
                        <!-- Title & Price Header -->
                        <div class="space-y-2 pb-3 sm:pb-4 border-b border-[#013049]/10">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <span class="inline-flex items-center rounded-full bg-[#910E19]/10 text-[#910E19] px-2.5 py-0.5 text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wide">
                                    {{ $product->category?->name ?? 'Umum' }}
                                </span>
                                @if ($product->size)
                                    <span class="inline-flex items-center rounded-full bg-[#013049]/8 text-[#013049] px-2.5 py-0.5 text-[10px] sm:text-[11px] font-bold">
                                        Ukuran {{ $product->size }}
                                    </span>
                                @endif
                            </div>

                            <h1 class="text-lg sm:text-2xl lg:text-3xl font-black text-[#013049] leading-snug m-0">
                                {{ $product->name }}
                            </h1>

                            <div class="pt-0.5">
                                @if ($product->formatted_compare_price)
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <span class="text-xs sm:text-base font-bold text-slate-400 line-through">{{ $product->formatted_compare_price }}</span>
                                        <span class="rounded-full bg-[#910E19] text-[#FEF9F1] px-2 py-0.5 text-[10px] sm:text-xs font-black">Hemat {{ $product->discount_percent }}%</span>
                                    </div>
                                @endif
                                <div class="text-xl sm:text-3xl lg:text-4xl font-black text-[#910E19] tracking-tight">
                                    {{ $product->formatted_price }}
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @if (($product->sold_count ?? 0) > 0)
                                    <span class="inline-flex items-center rounded-full bg-[#013049]/10 text-[#013049] px-3 py-1 text-[11px] sm:text-xs font-extrabold">
                                        Sudah dipesan {{ (int) $product->sold_count }} pcs
                                    </span>
                                @endif
                                @if ($product->order_type === 'ready' && $product->stock !== null)
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-800 px-3 py-1 text-[11px] sm:text-xs font-extrabold">
                                        Stok tersedia: {{ (int) $product->stock }} pcs
                                    </span>
                                @endif
                                @if ($product->size_chart_photo)
                                    <button type="button" @click="showSizeChart = true"
                                        class="inline-flex items-center rounded-full border-2 border-[#013049] text-[#013049] hover:bg-[#013049] hover:text-[#FEF9F1] px-3.5 py-1 text-[11px] sm:text-xs font-extrabold transition cursor-pointer">
                                        Lihat Panduan Ukuran
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Order Panel (Identical Checkout/Cart Flow) -->
                        @if ($product->isAvailableForOrder() && ($storeSettings['is_open'] ?? true))
                            @php
                                $variantOptions = $product->variant_options;
                                $optionGroups = $product->normalizedOptionGroups();
                                $photoUrl = $product->photo
                                    ? asset('storage/' . $product->photo)
                                    : asset('img/placeholder/product-image-default.svg');
                            @endphp
                            <div class="p-4 sm:p-5 rounded-2xl bg-white border-2 border-[#013049]/15 shadow-xs space-y-4"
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
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-[#013049]/10">
                                    <h2 class="text-sm sm:text-base font-black text-[#013049] m-0">Pesan Produk Ini</h2>
                                    <div class="text-right">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-[#013049]/60">Subtotal</div>
                                        <div class="text-base sm:text-lg font-black text-[#910E19]" x-text="formatRupiah(effectiveUnitPrice * qty)"></div>
                                    </div>
                                </div>

                                <!-- Dynamic Option Groups (Size + Surcharges / Sleeve / Bundle Slots) -->
                                <template x-if="optionGroups.length > 0">
                                    <div class="space-y-3.5">
                                        <template x-for="group in optionGroups" :key="group.name">
                                            <div>
                                                <div class="text-[11px] sm:text-xs font-extrabold uppercase text-[#013049]/75 mb-2">
                                                    <span x-text="group.name"></span>
                                                    <span x-show="group.required" class="text-[#910E19]">*</span>
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <template x-for="choice in group.choices" :key="choice.label">
                                                        <button type="button"
                                                            @click="selectedOptions[group.name] = choice.label"
                                                            :class="selectedOptions[group.name] === choice.label ? 'bg-[#910E19] text-[#FEF9F1] border-[#910E19] shadow-sm' : 'bg-[#FEF9F1] text-[#013049] border-[#013049]/20 hover:border-[#013049]/50'"
                                                            class="px-3.5 py-2 min-h-[38px] rounded-full border-2 text-xs font-extrabold transition cursor-pointer">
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
                                        <div class="text-[11px] sm:text-xs font-extrabold uppercase text-[#013049]/70 mb-2">Pilih Ukuran / Varian</div>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="opt in variants" :key="opt">
                                                <button type="button" @click="selectedVariant = opt"
                                                    :class="selectedVariant === opt ? 'bg-[#910E19] text-[#FEF9F1] border-[#910E19] shadow-sm' : 'bg-[#FEF9F1] text-[#013049] border-[#013049]/20 hover:border-[#013049]/50'"
                                                    class="px-4 py-2 min-h-[38px] rounded-full border-2 text-xs font-extrabold transition cursor-pointer"
                                                    x-text="opt"></button>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <div class="flex items-center justify-between gap-3 pt-1">
                                    <div class="text-[11px] sm:text-xs font-extrabold uppercase text-[#013049]/70">Jumlah</div>
                                    <div class="inline-flex items-center rounded-full border-2 border-[#013049]/20 bg-[#FEF9F1]">
                                        <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-9 h-9 sm:w-10 sm:h-10 font-black text-[#013049] cursor-pointer">-</button>
                                        <input type="number" x-model.number="qty" min="1" :max="maxStock"
                                            class="w-10 sm:w-12 text-center bg-transparent font-extrabold text-xs sm:text-sm text-[#013049] focus:outline-none">
                                        <button type="button" @click="qty = Math.min(maxStock, qty + 1)" class="w-9 h-9 sm:w-10 sm:h-10 font-black text-[#013049] cursor-pointer">+</button>
                                    </div>
                                </div>

                                <div class="hidden sm:flex flex-row gap-3 pt-2">
                                    <button type="button" @click="add(false)"
                                        class="flex-1 min-h-[46px] rounded-full border-2 border-[#910E19] bg-[#FEF9F1] hover:bg-[#910E19] text-[#910E19] hover:text-[#FEF9F1] font-extrabold py-2.5 px-5 text-sm transition cursor-pointer">
                                        <span x-text="added ? 'Ditambahkan ke Keranjang!' : '+ Tambah ke Keranjang'"></span>
                                    </button>
                                    <button type="button" @click="add(true)"
                                        class="flex-1 min-h-[46px] rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] font-extrabold py-2.5 px-5 text-sm shadow-md transition cursor-pointer">
                                        Pesan Langsung
                                    </button>
                                </div>

                                <!-- Mobile Sticky Bottom Action Bar (Shopee-style: Chat, Share, Cart, Order + Total Price) -->
                                @php
                                    $adminWaDigits = preg_replace('/\D+/', '', (string) ($storeSettings['whatsapp_number'] ?? ''));
                                    if ($adminWaDigits !== '' && str_starts_with($adminWaDigits, '0')) {
                                        $adminWaDigits = '62' . substr($adminWaDigits, 1);
                                    }
                                    $waChatHref = $adminWaDigits !== ''
                                        ? 'https://wa.me/' . $adminWaDigits . '?text=' . urlencode('Halo admin iThings, saya ingin bertanya tentang produk ' . $product->name . ' (' . url()->current() . ')')
                                        : 'https://wa.me/?text=' . urlencode('Cek ' . $product->name . ' (' . $product->formatted_price . ') di iThings HIMATIF UNEJ: ' . url()->current());
                                @endphp
                                <template x-teleport="body">
                                    <div class="sm:hidden fixed inset-x-0 bottom-0 z-50 bg-[#FEF9F1]/98 backdrop-blur-md border-t border-[#013049]/15 px-2.5 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-[0_-8px_24px_rgba(1,48,73,0.16)]">
                                        <div class="flex items-stretch gap-1.5">
                                            <!-- Chat WA -->
                                            <a href="{{ $waChatHref }}" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp"
                                                class="flex flex-col items-center justify-center w-[50px] py-1.5 rounded-xl bg-white border border-[#013049]/12 text-[#128C7E] active:scale-95 transition shrink-0">
                                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                                </svg>
                                                <span class="text-[9.5px] font-extrabold leading-none mt-1">Chat</span>
                                            </a>

                                            <!-- Share -->
                                            <button type="button" @click="showShareModal = true" aria-label="Bagikan produk"
                                                class="flex flex-col items-center justify-center w-[50px] py-1.5 rounded-xl bg-white border border-[#013049]/12 text-[#013049] active:scale-95 transition cursor-pointer shrink-0">
                                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                                </svg>
                                                <span class="text-[9.5px] font-extrabold leading-none mt-1">Share</span>
                                            </button>

                                            <!-- Add to Cart -->
                                            <button type="button" @click="add(false)" aria-label="Tambah ke Keranjang"
                                                class="flex flex-col items-center justify-center w-[62px] py-1.5 rounded-xl border-2 border-[#910E19] bg-white text-[#910E19] active:scale-95 transition cursor-pointer shrink-0">
                                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                                </svg>
                                                <span class="text-[9.5px] font-extrabold leading-none mt-1" x-text="added ? 'Masuk!' : 'Keranjang'"></span>
                                            </button>

                                            <!-- Primary Order CTA with Live Total Price -->
                                            <button type="button" @click="add(true)"
                                                class="flex-1 min-w-0 rounded-xl bg-[#910E19] active:bg-[#740a13] text-[#FEF9F1] px-2.5 py-2 flex flex-col items-center justify-center shadow-md cursor-pointer transition">
                                                <span class="text-[11px] font-black leading-tight tracking-wide">Pesan Sekarang</span>
                                                <span class="text-xs font-extrabold text-[#FEF9F1]/95 leading-tight truncate max-w-full" x-text="formatRupiah(effectiveUnitPrice * qty)"></span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        @elseif (! ($storeSettings['is_open'] ?? true))
                            <div class="rounded-2xl bg-[#910E19]/10 border border-[#910E19]/30 p-4 text-sm font-bold text-[#910E19]">
                                Pemesanan iThings sedang ditutup sementara.
                            </div>
                        @endif

                        <!-- Collapsible Product Description -->
                        @if ($product->description)
                            <div class="pt-2 border-t border-[#013049]/10" x-data="{ descExpanded: false }">
                                <button type="button" @click="descExpanded = !descExpanded"
                                    :aria-expanded="descExpanded"
                                    class="w-full flex items-center justify-between gap-2 py-1.5 text-left cursor-pointer group">
                                    <h3 class="text-sm sm:text-base font-black text-[#013049] uppercase tracking-wide m-0 group-hover:text-[#910E19] transition">
                                        Deskripsi Produk
                                    </h3>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#910E19] shrink-0">
                                        <span x-text="descExpanded ? 'Tutup' : 'Selengkapnya'"></span>
                                        <svg class="w-4 h-4 transition-transform duration-200" :class="descExpanded ? 'rotate-180' : ''"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </span>
                                </button>
                                <div class="mt-1.5">
                                    <p class="text-xs sm:text-sm text-[#013049]/85 leading-relaxed whitespace-pre-line m-0 transition-all"
                                        :class="descExpanded ? '' : 'line-clamp-3'">{{ $product->description }}</p>
                                </div>
                            </div>
                        @endif

                        <!-- Desktop Bottom-Right Quick Actions (Identical to Mobile: Chat & Share) -->
                        @php
                            $cardWaDigits = preg_replace('/\D+/', '', (string) ($storeSettings['whatsapp_number'] ?? ''));
                            if ($cardWaDigits !== '' && str_starts_with($cardWaDigits, '0')) {
                                $cardWaDigits = '62' . substr($cardWaDigits, 1);
                            }
                            $cardWaHref = $cardWaDigits !== ''
                                ? 'https://wa.me/' . $cardWaDigits . '?text=' . urlencode('Halo admin iThings, saya ingin bertanya tentang produk ' . $product->name . ' (' . url()->current() . ')')
                                : 'https://wa.me/?text=' . urlencode('Cek ' . $product->name . ' (' . $product->formatted_price . ') di iThings HIMATIF UNEJ: ' . url()->current());
                        @endphp
                        <div class="hidden sm:flex items-center justify-end gap-2 mt-auto pt-3 border-t border-[#013049]/10">
                            <a href="{{ $cardWaHref }}" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp"
                                class="inline-flex items-center gap-1.5 rounded-full bg-white hover:bg-[#25D366] text-[#128C7E] hover:text-white border border-[#013049]/15 px-3.5 py-1.5 text-xs font-extrabold transition">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                                <span>Chat</span>
                            </a>
                            <button type="button" @click="showShareModal = true" aria-label="Bagikan produk"
                                class="inline-flex items-center gap-1.5 rounded-full bg-white hover:bg-[#013049] text-[#013049] hover:text-[#FEF9F1] border border-[#013049]/15 px-3.5 py-1.5 text-xs font-extrabold transition cursor-pointer">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                </svg>
                                <span>Share</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Share Product Modal (Responsive Bottom Sheet on Mobile, Centered Card on Desktop) -->
            <template x-teleport="body">
                <div x-show="showShareModal" x-cloak x-transition.opacity
                    @click.self="showShareModal = false"
                    @keydown.escape.window="showShareModal = false"
                    style="z-index: 100000;"
                    class="fixed inset-0 flex items-end sm:items-center justify-center bg-[#013049]/65 backdrop-blur-[3px] p-0 sm:p-4">
                    <div x-show="showShareModal"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
                        class="w-full sm:max-w-md bg-[#FEF9F1] rounded-t-[28px] sm:rounded-[28px] border border-[#013049]/15 shadow-2xl overflow-hidden">
                        <div class="px-5 pt-4 pb-3 border-b border-[#013049]/10">
                            <div class="flex justify-center sm:hidden mb-3">
                                <span class="w-11 h-1 rounded-full bg-[#013049]/20"></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-[10px] font-extrabold uppercase tracking-widest text-[#910E19]">iThings HIMATIF</div>
                                    <h3 class="text-base font-black text-[#013049] m-0">Bagikan Produk</h3>
                                </div>
                                <button type="button" @click="showShareModal = false"
                                    class="w-8 h-8 rounded-full bg-white border border-[#013049]/15 text-[#013049] text-xs font-bold flex items-center justify-center cursor-pointer">
                                    ✕
                                </button>
                            </div>
                        </div>

                        <div class="p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4">
                            <!-- Mini Product Preview -->
                            <div class="flex items-center gap-3 rounded-2xl bg-white border border-[#013049]/10 p-2.5">
                                <img :src="photos[0]" alt="{{ $product->name }}" class="w-12 h-12 rounded-xl object-contain bg-[#FAF5EB] p-1 shrink-0">
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-extrabold text-[#013049] line-clamp-1">{{ $product->name }}</div>
                                    <div class="text-xs font-black text-[#910E19] mt-0.5">{{ $product->formatted_price }}</div>
                                </div>
                            </div>

                            <!-- Copy Link Input -->
                            <div class="flex items-center gap-2 rounded-2xl bg-white border border-[#013049]/15 p-1.5 pl-3">
                                <input type="text" readonly value="{{ url()->current() }}"
                                    class="flex-1 min-w-0 bg-transparent text-xs font-semibold text-[#013049]/80 focus:outline-none truncate">
                                <button type="button" @click="copyShareLink()"
                                    class="shrink-0 rounded-xl px-3.5 py-2 text-xs font-extrabold transition cursor-pointer"
                                    :class="shareLinkCopied ? 'bg-emerald-600 text-white' : 'bg-[#013049] hover:bg-[#02314A] text-[#FEF9F1]'">
                                    <span x-text="shareLinkCopied ? 'Tersalin!' : 'Salin Link'"></span>
                                </button>
                            </div>

                            <!-- Share Actions -->
                            <div class="grid grid-cols-2 gap-2.5">
                                <a href="https://wa.me/?text={{ urlencode('Cek ' . $product->name . ' (' . $product->formatted_price . ') di iThings HIMATIF UNEJ: ' . url()->current()) }}"
                                    target="_blank" rel="noopener noreferrer"
                                    class="flex items-center justify-center gap-2 rounded-2xl bg-[#25D366] hover:bg-[#1fb858] text-white py-2.5 px-3 text-xs font-extrabold shadow-xs transition">
                                    <span>Bagikan ke WA</span>
                                </a>
                                <button type="button" @click="if (navigator.share) { nativeShare(); } else { copyShareLink(); }"
                                    class="flex items-center justify-center gap-2 rounded-2xl bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] py-2.5 px-3 text-xs font-extrabold shadow-xs transition cursor-pointer">
                                    <span>Aplikasi Lain</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Lightbox Zoom Modal -->
            <template x-teleport="body">
                <div x-show="showLightbox" x-cloak @click.self="showLightbox = false" @keydown.escape.window="showLightbox = false"
                    style="z-index: 100000;"
                    class="fixed inset-0 bg-[#013049]/90 backdrop-blur-xs flex items-center justify-center p-4">
                    <div class="relative max-w-4xl w-full flex flex-col items-center gap-3">
                        <button type="button" @click="showLightbox = false"
                            class="self-end rounded-full bg-[#FEF9F1] text-[#013049] hover:bg-[#910E19] hover:text-[#FEF9F1] px-4 py-1.5 text-xs font-extrabold shadow cursor-pointer transition">
                            Tutup ✕
                        </button>
                        <img :src="activePhoto" alt="{{ $product->name }}" class="max-h-[82vh] max-w-full object-contain rounded-2xl bg-white p-2 shadow-2xl">
                    </div>
                </div>
            </template>

            <!-- Size Chart Modal -->
            @if ($product->size_chart_photo)
                <template x-teleport="body">
                    <div x-show="showSizeChart" x-cloak @click.self="showSizeChart = false" @keydown.escape.window="showSizeChart = false"
                        style="z-index: 100000;"
                        class="fixed inset-0 bg-[#013049]/80 backdrop-blur-xs flex items-center justify-center p-4">
                        <div class="bg-[#FEF9F1] rounded-3xl max-w-2xl w-full p-5 shadow-2xl">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-lg font-black text-[#013049] m-0">Panduan Ukuran</h3>
                                <button type="button" @click="showSizeChart = false" class="rounded-full bg-[#013049] text-[#FEF9F1] px-3.5 py-1 text-xs font-bold cursor-pointer">Tutup</button>
                            </div>
                            <img src="{{ asset('storage/'.$product->size_chart_photo) }}" alt="Panduan ukuran {{ $product->name }}" class="w-full max-h-[75vh] object-contain rounded-xl bg-white">
                        </div>
                    </div>
                </template>
            @endif

            <!-- Related Products (Full Width Bottom Grid) -->
            @if ($relatedProducts->isNotEmpty())
                <section class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg sm:text-2xl font-black text-[#FEF9F1] m-0">Produk Lainnya</h2>
                        <a href="{{ route('frontpage.ithings.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#FEF9F1] hover:bg-[#910E19] text-[#013049] hover:text-[#FEF9F1] px-4 py-2 text-xs font-extrabold transition">
                            <span>Lihat Semua</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-5">
                        @foreach ($relatedProducts as $related)
                            @php
                                $relPhotos = $related->all_photos;
                            @endphp
                            <article class="group bg-white rounded-2xl rounded-br-[40px] sm:rounded-3xl sm:rounded-br-[56px] border border-[#013049]/12 overflow-hidden shadow-lg hover:-translate-y-1 transition duration-200 flex flex-col">
                                <a href="{{ route('frontpage.ithings.show', $related->slug) }}" class="flex flex-col h-full text-left">
                                    <div class="p-2 pb-0 sm:p-2.5 sm:pb-0">
                                        <div class="relative aspect-square rounded-xl sm:rounded-2xl bg-white p-2 flex items-center justify-center overflow-hidden">
                                            <img loading="lazy" decoding="async"
                                                src="{{ $relPhotos[0] ?? asset('img/placeholder/product-image-default.svg') }}"
                                                onerror="this.onerror=null;this.src='{{ asset('img/placeholder/product-image-default.svg') }}';"
                                                alt="{{ $related->name }}"
                                                class="w-full h-full object-contain group-hover:scale-105 transition duration-300">

                                            @if ($related->badge_label)
                                                <span class="absolute top-1.5 left-1.5 rounded-full bg-[#013049] text-[#FEF9F1] px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wide shadow-sm">
                                                    {{ $related->badge_label }}
                                                </span>
                                            @endif

                                            @if ($related->model_3d_url)
                                                <span class="absolute bottom-1.5 left-1.5 rounded-full bg-[#013049]/90 text-[#FEF9F1] px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wide shadow-sm">
                                                    3D 360°
                                                </span>
                                            @endif

                                            @if (! $related->isAvailableForOrder())
                                                <span class="absolute top-1.5 right-1.5 rounded-full bg-slate-800/90 text-[#FEF9F1] px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wide">
                                                    Habis
                                                </span>
                                            @else
                                                <span class="absolute top-1.5 right-1.5 rounded-full bg-emerald-200 text-emerald-950 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wide shadow-sm">
                                                    {{ $related->order_type_label }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="p-2.5 sm:p-3.5 flex-1 flex flex-col">
                                        <h3 class="text-sm font-extrabold text-[#013049] group-hover:text-[#910E19] leading-snug line-clamp-2 transition m-0">
                                            {{ $related->name }}
                                        </h3>

                                        <div class="mt-1.5 sm:mt-2">
                                            @if ($related->formatted_compare_price)
                                                <div class="flex items-center gap-1.5 mb-0.5">
                                                    <span class="text-[10px] font-semibold text-[#013049]/50 line-through">{{ $related->formatted_compare_price }}</span>
                                                    <span class="rounded-full bg-[#910E19]/12 text-[#910E19] px-1.5 py-0.5 text-[9px] font-black">-{{ $related->discount_percent }}%</span>
                                                </div>
                                            @endif
                                            <span class="block text-[15px] sm:text-base font-black text-[#910E19] leading-tight">
                                                {{ $related->formatted_price }}
                                            </span>
                                        </div>

                                        <div class="mt-auto pt-2 flex items-center justify-between gap-1.5 pr-4">
                                            <span class="inline-flex items-center rounded-full bg-[#013049]/8 text-[#013049] px-2 py-0.5 text-[9px] sm:text-[10px] font-extrabold uppercase tracking-wide truncate max-w-[65%]">
                                                {{ $related->category?->name ?? 'iThings' }}
                                            </span>
                                            @if (($related->sold_count ?? 0) > 0)
                                                <span class="text-[10px] font-bold text-[#013049]/65 shrink-0">
                                                    Terjual {{ (int) $related->sold_count }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </section>
            @else
                <div class="text-center pt-2">
                    <a href="{{ route('frontpage.ithings.index') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[#FEF9F1] hover:bg-[#910E19] text-[#013049] hover:text-[#FEF9F1] px-6 py-3 text-xs sm:text-sm font-extrabold shadow-lg transition">
                        <span>Lihat Semua Produk di Katalog iThings</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            @endif
        </div>
    </div>

    <div class="bg-[#013049] hidden md:block">
        <div class="bg-[#FEF9F1] py-8 flex justify-center relative">
            <img loading="lazy" decoding="async" src="{{ asset('img/bagian/9.png') }}" alt="Bagian 9" class="max-w-[1600px] w-full h-auto block">
        </div>
    </div>

    @include('frontpage.modules._ithings-cart-drawer')

    @push('styles')
        <style>
            body.ithings-detail { background-color: #013049 !important; }
            @media (max-width: 768px) {
                body.ithings-detail .ithings-cart-fab { bottom: 72px; }
            }
        </style>
    @endpush

    @if ($model3dUrl)
        @push('scripts')
            @vite(['resources/js/ithings-3d-viewer.js'])
        @endpush
    @endif
</x-frontpage.layout>
