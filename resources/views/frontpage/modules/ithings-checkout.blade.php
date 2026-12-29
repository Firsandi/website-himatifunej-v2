<x-frontpage.layout title="Checkout - iThings" page-class="ithings-checkout">
    <div class="bg-[#FEF9F1] pt-16 pb-6 px-4 rounded-b-[28px] sm:pt-24 sm:pb-10 sm:px-5 md:rounded-b-[72px] text-center">
        <span class="inline-block bg-[#910E19] text-[#FEF9F1] px-4 py-1 sm:px-5 sm:py-1.5 rounded-full text-[11px] sm:text-xs font-extrabold tracking-widest uppercase">
            iThings Checkout
        </span>
        <h1 class="text-2xl sm:text-3xl md:text-4xl font-black text-[#013049] mt-2 sm:mt-3">Form Pemesanan</h1>
        @if ($activeBatch)
            <div class="inline-flex flex-wrap items-center justify-center gap-1.5 mt-2.5 px-3 py-1 rounded-full bg-[#013049] text-[#FEF9F1] text-[11px] sm:text-xs font-bold">
                <span>{{ $activeBatch->name }}</span>
                @if ($activeBatch->pickup_schedule)
                    <span class="px-2 py-0.5 rounded-full bg-[#910E19]">{{ $activeBatch->pickup_schedule }}</span>
                @endif
            </div>
        @endif
    </div>

    <div class="bg-[#013049] py-5 px-3 sm:py-8 sm:px-5 min-h-[60vh]">
        <div class="max-w-5xl mx-auto"
            x-data="{
                products: @js($availableProducts),
                items: [],
                isDirectMode: new URLSearchParams(window.location.search).get('mode') === 'direct' || @js(old('checkout_source') === 'direct'),
                buyerType: @js(old('buyer_type', 'ti')),
                deliveryMethod: @js(old('delivery_method', 'pickup')),
                paymentMethod: @js(old('payment_method', 'qris')),
                promoInput: @js(old('promo_code', '')),
                appliedPromo: null,
                promoDiscount: 0,
                promoMessage: '',
                promoError: false,
                checkingPromo: false,
                submitting: false,
                provinces: [],
                regencies: [],
                districts: [],
                villages: [],
                selectedProvince: @js(old('shipping_province', '')),
                selectedRegency: @js(old('shipping_city', '')),
                selectedDistrict: @js(old('shipping_district', '')),
                selectedVillage: @js(old('shipping_village', '')),
                openRegionDropdown: null,
                regionQuery: '',
                manualRegionMode: false,
                regionApiFailed: false,
                loadingRegion: false,
                postalCodes: [],
                selectedPostalCode: @js(old('shipping_postal_code', '')),
                loadingPostal: false,
                computeItemPrice(live, selectedOptions, fallbackPrice) {
                    const base = live ? Number(live.price) : Number(fallbackPrice || 0);
                    if (!live || !Array.isArray(live.option_groups) || live.option_groups.length === 0) {
                        return base;
                    }
                    let extra = 0;
                    const chosenMap = selectedOptions && typeof selectedOptions === 'object' ? selectedOptions : {};
                    live.option_groups.forEach((g) => {
                        const chosen = chosenMap[g.name];
                        const found = (g.choices || []).find((c) => c.label === chosen);
                        if (found) extra += Number(found.extra_price) || 0;
                    });
                    return base + extra;
                },
                init() {
                    let stored = [];
                    try {
                        const storage = this.isDirectMode ? sessionStorage : localStorage;
                        const storageKey = this.isDirectMode ? 'himatif_ithings_direct_order_v1' : 'himatif_ithings_cart_v1';
                        stored = JSON.parse(storage.getItem(storageKey) || '[]');
                        if (!Array.isArray(stored)) stored = [];
                    } catch (e) { stored = []; }

                    this.items = stored.map((row) => {
                        const live = this.products[row.product_id];
                        const variantOptions = live && Array.isArray(live.variant_options) ? live.variant_options : [];
                        const optionGroups = live && Array.isArray(live.option_groups) ? live.option_groups : [];
                        const selectedOptions = row.selected_options && typeof row.selected_options === 'object'
                            ? row.selected_options
                            : {};
                        const resolvedVariant = optionGroups.length === 0 && variantOptions.length > 0 && !variantOptions.includes(row.variant)
                            ? variantOptions[0]
                            : (row.variant || '');

                        return {
                            ...row,
                            name: live ? live.name : row.name,
                            price: this.computeItemPrice(live, selectedOptions, row.price),
                            photo_url: live ? live.photo_url : row.photo_url,
                            available: live ? live.available : false,
                            variant_options: optionGroups.length > 0 ? [] : variantOptions,
                            selected_options: selectedOptions,
                            variant: resolvedVariant,
                        };
                    });

                    if (this.deliveryMethod === 'shipping') {
                        this.activateShippingMode();
                    }

                    if ((this.promoInput || '').trim() !== '' && this.items.length > 0) {
                        this.applyPromo();
                    }
                },
                async activateShippingMode() {
                    await this.loadProvinces();
                    await this.hydrateSavedRegions();
                },
                async hydrateSavedRegions() {
                    if (!this.selectedProvince || this.provinces.length === 0) return;
                    const prov = this.provinces.find((p) => String(p.name || '').toLowerCase() === String(this.selectedProvince).toLowerCase());
                    if (!prov) return;

                    try {
                        const regRes = await fetch(`{{ url('/ithings/wilayah/regencies') }}/${prov.id}`);
                        const regData = await regRes.json();
                        this.regencies = Array.isArray(regData) ? regData : [];
                    } catch (e) {
                        return;
                    }

                    if (!this.selectedRegency || this.regencies.length === 0) return;
                    const reg = this.regencies.find((r) => String(r.name || '').toLowerCase() === String(this.selectedRegency).toLowerCase());
                    if (!reg) return;

                    try {
                        const distRes = await fetch(`{{ url('/ithings/wilayah/districts') }}/${reg.id}`);
                        const distData = await distRes.json();
                        this.districts = Array.isArray(distData) ? distData : [];
                    } catch (e) {
                        return;
                    }

                    if (!this.selectedDistrict || this.districts.length === 0) return;
                    const dist = this.districts.find((d) => String(d.name || '').toLowerCase() === String(this.selectedDistrict).toLowerCase());
                    if (!dist) return;

                    try {
                        const vilRes = await fetch(`{{ url('/ithings/wilayah/villages') }}/${dist.id}`);
                        const vilData = await vilRes.json();
                        this.villages = Array.isArray(vilData) ? vilData : [];
                    } catch (e) {
                        return;
                    }

                    if (this.selectedVillage && typeof this.loadPostalCodes === 'function') {
                        await this.loadPostalCodes();
                    }
                },
                async loadProvinces() {
                    if (this.provinces.length > 0) return;
                    this.loadingRegion = true;
                    try {
                        const res = await fetch('{{ route('frontpage.ithings.regions.provinces') }}');
                        const data = await res.json();
                        this.provinces = Array.isArray(data) ? data : [];
                        if (this.provinces.length === 0) {
                            this.regionApiFailed = true;
                            this.manualRegionMode = true;
                        } else {
                            this.regionApiFailed = false;
                        }
                    } catch (e) {
                        this.provinces = [];
                        this.regionApiFailed = true;
                        this.manualRegionMode = true;
                    } finally {
                        this.loadingRegion = false;
                    }
                },
                filteredRegions(list) {
                    const q = (this.regionQuery || '').trim().toLowerCase();
                    if (!q) return list;
                    return list.filter((item) => String(item.name || '').toLowerCase().includes(q));
                },
                async selectProvince(prov) {
                    this.selectedProvince = prov.name;
                    this.selectedRegency = '';
                    this.selectedDistrict = '';
                    this.selectedVillage = '';
                    this.selectedPostalCode = '';
                    this.regencies = [];
                    this.districts = [];
                    this.villages = [];
                    this.postalCodes = [];
                    this.openRegionDropdown = null;
                    this.regionQuery = '';
                    this.loadingRegion = true;
                    try {
                        const res = await fetch(`{{ url('/ithings/wilayah/regencies') }}/${prov.id}`);
                        const data = await res.json();
                        this.regencies = Array.isArray(data) ? data : [];
                    } catch (e) {
                        this.regencies = [];
                    } finally {
                        this.loadingRegion = false;
                    }
                },
                async selectRegency(reg) {
                    this.selectedRegency = reg.name;
                    this.selectedDistrict = '';
                    this.selectedVillage = '';
                    this.selectedPostalCode = '';
                    this.districts = [];
                    this.villages = [];
                    this.postalCodes = [];
                    this.openRegionDropdown = null;
                    this.regionQuery = '';
                    this.loadingRegion = true;
                    try {
                        const res = await fetch(`{{ url('/ithings/wilayah/districts') }}/${reg.id}`);
                        const data = await res.json();
                        this.districts = Array.isArray(data) ? data : [];
                    } catch (e) {
                        this.districts = [];
                    } finally {
                        this.loadingRegion = false;
                    }
                },
                async selectDistrict(dist) {
                    this.selectedDistrict = dist.name;
                    this.selectedVillage = '';
                    this.selectedPostalCode = '';
                    this.villages = [];
                    this.postalCodes = [];
                    this.openRegionDropdown = null;
                    this.regionQuery = '';
                    this.loadingRegion = true;
                    try {
                        const res = await fetch(`{{ url('/ithings/wilayah/villages') }}/${dist.id}`);
                        const data = await res.json();
                        this.villages = Array.isArray(data) ? data : [];
                    } catch (e) {
                        this.villages = [];
                    } finally {
                        this.loadingRegion = false;
                    }
                    this.loadPostalCodes();
                },
                selectVillage(vil) {
                    this.selectedVillage = vil.name;
                    this.selectedPostalCode = '';
                    this.openRegionDropdown = null;
                    this.regionQuery = '';
                    this.loadPostalCodes();
                },
                async loadPostalCodes() {
                    if (!this.selectedRegency && !this.selectedDistrict && !this.selectedVillage) return;
                    this.loadingPostal = true;
                    try {
                        const params = new URLSearchParams({
                            province: this.selectedProvince || '',
                            city: this.selectedRegency || '',
                            district: this.selectedDistrict || '',
                            village: this.selectedVillage || '',
                        });
                        const res = await fetch(`{{ route('frontpage.ithings.regions.postal-codes') }}?${params.toString()}`);
                        const data = await res.json();
                        this.postalCodes = Array.isArray(data) ? data : [];
                        if (this.postalCodes.length === 1 && !this.selectedPostalCode) {
                            this.selectedPostalCode = this.postalCodes[0].kodepos;
                        }
                    } catch (e) {
                        this.postalCodes = [];
                    } finally {
                        this.loadingPostal = false;
                    }
                },
                filteredPostalCodes() {
                    const q = (this.regionQuery || '').trim().toLowerCase();
                    if (!q) return this.postalCodes;
                    return this.postalCodes.filter((item) =>
                        String(item.kodepos || '').includes(q)
                        || String(item.desakel || '').toLowerCase().includes(q)
                        || String(item.kecamatan || '').toLowerCase().includes(q)
                    );
                },
                saveCart() {
                    const storage = this.isDirectMode ? sessionStorage : localStorage;
                    const storageKey = this.isDirectMode ? 'himatif_ithings_direct_order_v1' : 'himatif_ithings_cart_v1';
                    storage.setItem(storageKey, JSON.stringify(this.items));
                },
                get subtotal() {
                    return this.items.reduce((sum, i) => sum + (Number(i.price) || 0) * (parseInt(i.quantity, 10) || 0), 0);
                },
                get netTotal() {
                    return Math.max(0, this.subtotal - (Number(this.promoDiscount) || 0));
                },
                async applyPromo() {
                    this.promoMessage = '';
                    this.promoError = false;
                    const code = (this.promoInput || '').trim();
                    if (!code) {
                        this.appliedPromo = null;
                        this.promoDiscount = 0;
                        return;
                    }
                    this.checkingPromo = true;
                    try {
                        const waEl = document.querySelector('input[name=&quot;buyer_whatsapp&quot;]') || document.querySelector('input[name=\'buyer_whatsapp\']');
                        const nimEl = document.querySelector('input[name=\'buyer_nim\']');
                        const res = await fetch('{{ route('frontpage.ithings.promo.check') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({
                                promo_code: code,
                                buyer_type: this.buyerType,
                                buyer_whatsapp: waEl ? waEl.value : '',
                                buyer_nim: nimEl ? nimEl.value : '',
                                items: this.items.map((i) => ({
                                    product_id: i.product_id,
                                    quantity: i.quantity,
                                    variant: i.variant || '',
                                    selected_options: i.selected_options || {},
                                })),
                            }),
                        });
                        const data = await res.json();
                        if (res.ok && data.valid) {
                            this.appliedPromo = data.code;
                            this.promoDiscount = Number(data.discount) || 0;
                            this.promoMessage = data.message || 'Kode promo berhasil diterapkan.';
                            this.promoError = false;
                        } else {
                            this.appliedPromo = null;
                            this.promoDiscount = 0;
                            this.promoMessage = data.message || 'Kode promo tidak valid atau tidak memenuhi syarat.';
                            this.promoError = true;
                        }
                    } catch (e) {
                        this.appliedPromo = null;
                        this.promoDiscount = 0;
                        this.promoMessage = 'Gagal memeriksa kode promo. Coba lagi.';
                        this.promoError = true;
                    } finally {
                        this.checkingPromo = false;
                    }
                },
                removePromo() {
                    this.appliedPromo = null;
                    this.promoInput = '';
                    this.promoDiscount = 0;
                    this.promoMessage = '';
                    this.promoError = false;
                },
                formatRupiah(n) {
                    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
                },
                remove(idx) {
                    this.items.splice(idx, 1);
                    this.saveCart();
                }
            }">

            @if (! $storeSettings['is_open'])
                <div class="rounded-3xl bg-[#FEF9F1] p-8 text-center text-[#013049] max-w-xl mx-auto shadow-xl">
                    <h2 class="text-2xl font-black text-[#910E19]">Pemesanan Sedang Ditutup</h2>
                    <p class="text-sm font-semibold mt-2">Saat ini pemesanan iThings sedang ditutup sementara. Silakan pantau informasi batch berikutnya.</p>
                    <a href="{{ route('frontpage.ithings.index') }}" class="inline-block mt-5 px-6 py-3 rounded-full bg-[#013049] text-[#FEF9F1] font-extrabold text-sm">
                        Kembali ke Katalog
                    </a>
                </div>
            @else
                @if ($errors->any())
                    <div class="mb-6 rounded-2xl bg-[#910E19] text-[#FEF9F1] p-5 shadow-lg">
                        <div class="font-extrabold text-sm mb-1">Periksa kembali data pesanan Anda:</div>
                        <ul class="list-disc pl-5 text-sm space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <template x-if="items.length === 0">
                    <div class="rounded-3xl bg-[#FEF9F1] p-10 text-center text-[#013049] max-w-xl mx-auto shadow-xl">
                        <h2 class="text-2xl font-black">Keranjang Belanja Kosong</h2>
                        <p class="text-sm font-semibold text-[#013049]/75 mt-2">Silakan pilih produk terlebih dahulu sebelum mengisi form pemesanan.</p>
                        <a href="{{ route('frontpage.ithings.index') }}" class="inline-block mt-6 px-6 py-3 rounded-full bg-[#910E19] text-[#FEF9F1] font-extrabold text-sm">
                            Lihat Katalog iThings
                        </a>
                    </div>
                </template>

                <form id="ithings-checkout-form" x-show="items.length > 0" x-cloak method="POST" action="{{ route('frontpage.ithings.checkout.preview') }}"
                    @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
                    <input type="hidden" name="checkout_source" :value="isDirectMode ? 'direct' : 'cart'">

                    <!-- Honeypot anti-spam -->
                    <div class="hidden" aria-hidden="true">
                        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <!-- Hidden cart item inputs -->
                    <div class="hidden">
                        <template x-for="(item, idx) in items" :key="item.key">
                            <div>
                                <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">
                                <input type="hidden" :name="`items[${idx}][variant]`" :value="item.variant || ''">
                                <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                                <input type="hidden" :name="`items[${idx}][item_notes]`" :value="item.item_notes || ''">
                                <template x-for="[optKey, optVal] in Object.entries(item.selected_options || {})" :key="optKey">
                                    <input type="hidden" :name="`items[${idx}][selected_options][${optKey}]`" :value="optVal">
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 sm:gap-5 items-start">
                    <!-- Left: Buyer & Delivery Form -->
                    <div class="lg:col-span-3 bg-[#FEF9F1] rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-xl space-y-4 text-[#013049]">
                        <div>
                            <h2 class="text-base sm:text-lg font-black border-b border-[#910E19]/20 pb-1.5">1. Data Pembeli</h2>
                            <div class="grid grid-cols-2 gap-2 mt-3">
                                <button type="button" @click="buyerType = 'ti'"
                                    :class="buyerType === 'ti' ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                    class="rounded-xl border-2 py-2 px-2.5 text-xs sm:text-sm font-extrabold transition cursor-pointer">
                                    Mahasiswa TI UNEJ
                                </button>
                                <button type="button" @click="buyerType = 'umum'"
                                    :class="buyerType === 'umum' ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                    class="rounded-xl border-2 py-2 px-2.5 text-xs sm:text-sm font-extrabold transition cursor-pointer">
                                    Umum / Luar TI
                                </button>
                            </div>
                            <input type="hidden" name="buyer_type" :value="buyerType">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 mt-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Nama Lengkap *</label>
                                    <input type="text" name="buyer_name" value="{{ old('buyer_name') }}" required
                                        placeholder="Masukkan nama lengkap"
                                        class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">No. WhatsApp Aktif *</label>
                                    <input type="tel" name="buyer_whatsapp" value="{{ old('buyer_whatsapp') }}" required
                                        placeholder="081234567890"
                                        class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Email Aktif *</label>
                                    <input type="email" name="buyer_email" value="{{ old('buyer_email') }}" required
                                        placeholder="nama@email.com"
                                        class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                </div>

                                <template x-if="buyerType === 'ti'">
                                    <div class="sm:col-span-2 grid grid-cols-2 gap-2.5 sm:gap-3">
                                        <div>
                                            <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">NIM (Opsional)</label>
                                            <input type="text" name="buyer_nim" value="{{ old('buyer_nim') }}" placeholder="242410102001"
                                                class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Angkatan (Opsional)</label>
                                            <input type="text" name="buyer_angkatan" value="{{ old('buyer_angkatan') }}" placeholder="2024"
                                                class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <h2 class="text-sm sm:text-lg font-black border-b border-[#910E19]/20 pb-1.5">2. Penerimaan &amp; Pembayaran</h2>
                            <div class="grid grid-cols-2 gap-2 mt-3">
                                <button type="button" @click="deliveryMethod = 'pickup'"
                                    :class="deliveryMethod === 'pickup' ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                    class="rounded-xl border-2 py-2 px-3 text-left transition cursor-pointer">
                                    <div class="text-xs sm:text-sm font-extrabold">Ambil Sendiri</div>
                                    <div class="text-[10px] opacity-80">Area Kampus UNEJ</div>
                                </button>
                                <button type="button" @click="deliveryMethod = 'shipping'; paymentMethod = 'qris'; activateShippingMode()"
                                    :class="deliveryMethod === 'shipping' ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                    class="rounded-xl border-2 py-2 px-3 text-left transition cursor-pointer">
                                    <div class="text-xs sm:text-sm font-extrabold">Kirim Ekspedisi</div>
                                    <div class="text-[10px] opacity-80">Bayar QRIS, ongkir via WA</div>
                                </button>
                            </div>
                            <input type="hidden" name="delivery_method" :value="deliveryMethod">
                            <input type="hidden" name="payment_method" :value="deliveryMethod === 'shipping' ? 'qris' : paymentMethod">

                            <div class="mt-2.5">
                                <div x-show="deliveryMethod === 'pickup'" class="grid grid-cols-2 gap-2">
                                    <button type="button" @click="paymentMethod = 'qris'"
                                        :class="paymentMethod === 'qris' ? 'bg-[#910E19] text-[#FEF9F1] border-[#910E19]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                        class="rounded-xl border-2 py-2 px-3 text-left transition cursor-pointer">
                                        <div class="text-xs sm:text-sm font-extrabold">Bayar QRIS</div>
                                        <div class="text-[10px] opacity-80">Scan / unggah bukti</div>
                                    </button>
                                    <button type="button" @click="paymentMethod = 'cash'"
                                        :class="paymentMethod === 'cash' ? 'bg-[#910E19] text-[#FEF9F1] border-[#910E19]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                        class="rounded-xl border-2 py-2 px-3 text-left transition cursor-pointer">
                                        <div class="text-xs sm:text-sm font-extrabold">Bayar Tunai</div>
                                        <div class="text-[10px] opacity-80">Cash ke penjual</div>
                                    </button>
                                </div>
                                <div x-show="deliveryMethod === 'shipping'" x-cloak class="rounded-xl bg-white border border-[#013049]/15 px-3 py-2 text-[11px] font-semibold text-[#013049]/80 leading-relaxed">
                                    Untuk pengiriman ekspedisi, Anda membayar <strong>nominal produk via QRIS</strong> di website terlebih dahulu. Biaya ongkos kirim akan dibahas dan dikonfirmasi terpisah melalui WhatsApp admin.
                                </div>
                            </div>

                            <div x-show="deliveryMethod === 'shipping'" x-cloak class="space-y-3 mt-3" @click.outside="openRegionDropdown = null">
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#013049]/5 px-3 py-2 text-[11px] font-semibold text-[#013049]">
                                    <span x-show="!regionApiFailed">Pilih wilayah dari daftar atau ketik manual jika nama daerah belum muncul.</span>
                                    <span x-show="regionApiFailed" x-cloak class="text-[#910E19] font-bold">Daftar wilayah otomatis sedang tidak tersedia. Silakan ketik alamat wilayah secara manual di bawah ini.</span>
                                    <button type="button"
                                        @click="manualRegionMode = !manualRegionMode; openRegionDropdown = null; if (!manualRegionMode) loadProvinces();"
                                        class="underline font-extrabold text-[#910E19] hover:text-[#740a13] cursor-pointer shrink-0"
                                        x-text="manualRegionMode ? 'Gunakan Daftar Wilayah' : 'Ketik Wilayah Manual'"></button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <!-- Provinsi -->
                                    <div class="relative">
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Provinsi *</label>
                                        <input type="hidden" name="shipping_province" :value="selectedProvince" :required="deliveryMethod === 'shipping'">
                                        <input x-show="manualRegionMode" x-cloak type="text" x-model="selectedProvince"
                                            placeholder="Contoh: Jawa Timur"
                                            class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                        <button x-show="!manualRegionMode" type="button"
                                            @click="loadProvinces(); openRegionDropdown = (openRegionDropdown === 'province' ? null : 'province'); regionQuery = ''"
                                            class="w-full flex items-center justify-between rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold text-left focus:border-[#910E19] focus:outline-none cursor-pointer">
                                            <span class="truncate" :class="selectedProvince ? 'text-[#013049]' : 'text-[#013049]/45'" x-text="selectedProvince || 'Pilih Provinsi'"></span>
                                            <svg class="w-4 h-4 shrink-0 text-[#013049]/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                        <div x-show="openRegionDropdown === 'province'" x-cloak
                                            class="absolute left-0 right-0 mt-1 z-30 rounded-xl border border-[#013049]/20 bg-white shadow-xl overflow-hidden">
                                            <div class="p-2 border-b border-[#013049]/10">
                                                <input type="text" x-model="regionQuery" placeholder="Cari provinsi..."
                                                    class="w-full rounded-lg border border-[#013049]/20 px-2.5 py-1.5 text-xs font-semibold focus:border-[#910E19] focus:outline-none">
                                            </div>
                                            <div class="max-h-52 overflow-y-auto divide-y divide-[#013049]/5">
                                                <div x-show="loadingRegion && provinces.length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">Memuat daftar provinsi...</div>
                                                <template x-for="prov in filteredRegions(provinces)" :key="prov.id">
                                                    <button type="button" @click="selectProvince(prov)"
                                                        :class="selectedProvince === prov.name ? 'bg-[#910E19]/10 text-[#910E19] font-extrabold' : 'text-[#013049] hover:bg-[#FEF9F1]'"
                                                        class="w-full text-left px-3 py-2 text-xs font-semibold transition cursor-pointer" x-text="prov.name"></button>
                                                </template>
                                                <div x-show="!loadingRegion && filteredRegions(provinces).length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">Wilayah tidak ditemukan.</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Kabupaten / Kota -->
                                    <div class="relative">
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Kabupaten / Kota *</label>
                                        <input type="hidden" name="shipping_city" :value="selectedRegency" :required="deliveryMethod === 'shipping'">
                                        <input x-show="manualRegionMode" x-cloak type="text" x-model="selectedRegency"
                                            placeholder="Contoh: Kabupaten Jember"
                                            class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                        <button x-show="!manualRegionMode" type="button" :disabled="!selectedProvince"
                                            @click="openRegionDropdown = (openRegionDropdown === 'regency' ? null : 'regency'); regionQuery = ''"
                                            class="w-full flex items-center justify-between rounded-xl border border-[#013049]/20 bg-white disabled:bg-[#013049]/5 px-3 py-2 text-xs sm:text-sm font-semibold text-left focus:border-[#910E19] focus:outline-none cursor-pointer disabled:cursor-not-allowed">
                                            <span class="truncate" :class="selectedRegency ? 'text-[#013049]' : 'text-[#013049]/45'" x-text="selectedRegency || (selectedProvince ? 'Pilih Kab / Kota' : 'Pilih provinsi dulu')"></span>
                                            <svg class="w-4 h-4 shrink-0 text-[#013049]/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                        <div x-show="openRegionDropdown === 'regency'" x-cloak
                                            class="absolute left-0 right-0 mt-1 z-30 rounded-xl border border-[#013049]/20 bg-white shadow-xl overflow-hidden">
                                            <div class="p-2 border-b border-[#013049]/10">
                                                <input type="text" x-model="regionQuery" placeholder="Cari kabupaten / kota..."
                                                    class="w-full rounded-lg border border-[#013049]/20 px-2.5 py-1.5 text-xs font-semibold focus:border-[#910E19] focus:outline-none">
                                            </div>
                                            <div class="max-h-52 overflow-y-auto divide-y divide-[#013049]/5">
                                                <div x-show="loadingRegion && regencies.length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">Memuat kabupaten/kota...</div>
                                                <template x-for="reg in filteredRegions(regencies)" :key="reg.id">
                                                    <button type="button" @click="selectRegency(reg)"
                                                        :class="selectedRegency === reg.name ? 'bg-[#910E19]/10 text-[#910E19] font-extrabold' : 'text-[#013049] hover:bg-[#FEF9F1]'"
                                                        class="w-full text-left px-3 py-2 text-xs font-semibold transition cursor-pointer" x-text="reg.name"></button>
                                                </template>
                                                <div x-show="!loadingRegion && filteredRegions(regencies).length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">Wilayah tidak ditemukan.</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Kecamatan -->
                                    <div class="relative">
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Kecamatan *</label>
                                        <input type="hidden" name="shipping_district" :value="selectedDistrict" :required="deliveryMethod === 'shipping'">
                                        <input x-show="manualRegionMode" x-cloak type="text" x-model="selectedDistrict"
                                            placeholder="Contoh: Sumbersari"
                                            class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                        <button x-show="!manualRegionMode" type="button" :disabled="!selectedRegency"
                                            @click="openRegionDropdown = (openRegionDropdown === 'district' ? null : 'district'); regionQuery = ''"
                                            class="w-full flex items-center justify-between rounded-xl border border-[#013049]/20 bg-white disabled:bg-[#013049]/5 px-3 py-2 text-xs sm:text-sm font-semibold text-left focus:border-[#910E19] focus:outline-none cursor-pointer disabled:cursor-not-allowed">
                                            <span class="truncate" :class="selectedDistrict ? 'text-[#013049]' : 'text-[#013049]/45'" x-text="selectedDistrict || (selectedRegency ? 'Pilih Kecamatan' : 'Pilih kab/kota dulu')"></span>
                                            <svg class="w-4 h-4 shrink-0 text-[#013049]/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                        <div x-show="openRegionDropdown === 'district'" x-cloak
                                            class="absolute left-0 right-0 mt-1 z-30 rounded-xl border border-[#013049]/20 bg-white shadow-xl overflow-hidden">
                                            <div class="p-2 border-b border-[#013049]/10">
                                                <input type="text" x-model="regionQuery" placeholder="Cari kecamatan..."
                                                    class="w-full rounded-lg border border-[#013049]/20 px-2.5 py-1.5 text-xs font-semibold focus:border-[#910E19] focus:outline-none">
                                            </div>
                                            <div class="max-h-52 overflow-y-auto divide-y divide-[#013049]/5">
                                                <div x-show="loadingRegion && districts.length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">Memuat kecamatan...</div>
                                                <template x-for="dist in filteredRegions(districts)" :key="dist.id">
                                                    <button type="button" @click="selectDistrict(dist)"
                                                        :class="selectedDistrict === dist.name ? 'bg-[#910E19]/10 text-[#910E19] font-extrabold' : 'text-[#013049] hover:bg-[#FEF9F1]'"
                                                        class="w-full text-left px-3 py-2 text-xs font-semibold transition cursor-pointer" x-text="dist.name"></button>
                                                </template>
                                                <div x-show="!loadingRegion && filteredRegions(districts).length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">Wilayah tidak ditemukan.</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Kelurahan / Desa -->
                                    <div class="relative">
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Kelurahan / Desa *</label>
                                        <input type="hidden" name="shipping_village" :value="selectedVillage" :required="deliveryMethod === 'shipping'">
                                        <input x-show="manualRegionMode" x-cloak type="text" x-model="selectedVillage"
                                            placeholder="Contoh: Tegalgede"
                                            class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                        <button x-show="!manualRegionMode" type="button" :disabled="!selectedDistrict"
                                            @click="openRegionDropdown = (openRegionDropdown === 'village' ? null : 'village'); regionQuery = ''"
                                            class="w-full flex items-center justify-between rounded-xl border border-[#013049]/20 bg-white disabled:bg-[#013049]/5 px-3 py-2 text-xs sm:text-sm font-semibold text-left focus:border-[#910E19] focus:outline-none cursor-pointer disabled:cursor-not-allowed">
                                            <span class="truncate" :class="selectedVillage ? 'text-[#013049]' : 'text-[#013049]/45'" x-text="selectedVillage || (selectedDistrict ? 'Pilih Kelurahan / Desa' : 'Pilih kecamatan dulu')"></span>
                                            <svg class="w-4 h-4 shrink-0 text-[#013049]/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                        <div x-show="openRegionDropdown === 'village'" x-cloak
                                            class="absolute left-0 right-0 mt-1 z-30 rounded-xl border border-[#013049]/20 bg-white shadow-xl overflow-hidden">
                                            <div class="p-2 border-b border-[#013049]/10">
                                                <input type="text" x-model="regionQuery" placeholder="Cari kelurahan / desa..."
                                                    class="w-full rounded-lg border border-[#013049]/20 px-2.5 py-1.5 text-xs font-semibold focus:border-[#910E19] focus:outline-none">
                                            </div>
                                            <div class="max-h-52 overflow-y-auto divide-y divide-[#013049]/5">
                                                <div x-show="loadingRegion && villages.length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">Memuat kelurahan/desa...</div>
                                                <template x-for="vil in filteredRegions(villages)" :key="vil.id">
                                                    <button type="button" @click="selectVillage(vil)"
                                                        :class="selectedVillage === vil.name ? 'bg-[#910E19]/10 text-[#910E19] font-extrabold' : 'text-[#013049] hover:bg-[#FEF9F1]'"
                                                        class="w-full text-left px-3 py-2 text-xs font-semibold transition cursor-pointer" x-text="vil.name"></button>
                                                </template>
                                                <div x-show="!loadingRegion && filteredRegions(villages).length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">Wilayah tidak ditemukan.</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Kode Pos (Dropdown per Wilayah + Input Manual) -->
                                    <div class="relative">
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Kode Pos *</label>
                                        <div class="flex gap-1.5">
                                            <input type="text" name="shipping_postal_code" x-model="selectedPostalCode"
                                                @focus="if (postalCodes.length > 0) { openRegionDropdown = 'postal'; regionQuery = ''; }"
                                                :required="deliveryMethod === 'shipping'"
                                                maxlength="5" inputmode="numeric" pattern="\d{5}"
                                                :placeholder="loadingPostal ? 'Mencari kode pos...' : 'Pilih atau ketik 5 digit'"
                                                class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                            <button type="button"
                                                @click="if (postalCodes.length === 0) { loadPostalCodes(); } openRegionDropdown = (openRegionDropdown === 'postal' ? null : 'postal'); regionQuery = ''"
                                                class="shrink-0 rounded-xl border border-[#013049]/20 bg-white px-2.5 text-[#013049]/70 hover:bg-[#FEF9F1] cursor-pointer"
                                                aria-label="Pilih kode pos dari wilayah">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        </div>
                                        <div x-show="openRegionDropdown === 'postal'" x-cloak
                                            class="absolute left-0 right-0 mt-1 z-30 rounded-xl border border-[#013049]/20 bg-white shadow-xl overflow-hidden">
                                            <div class="p-2 border-b border-[#013049]/10">
                                                <input type="text" x-model="regionQuery" placeholder="Cari kode pos atau kelurahan..."
                                                    class="w-full rounded-lg border border-[#013049]/20 px-2.5 py-1.5 text-xs font-semibold focus:border-[#910E19] focus:outline-none">
                                            </div>
                                            <div class="max-h-52 overflow-y-auto divide-y divide-[#013049]/5">
                                                <div x-show="loadingPostal" class="px-3 py-2.5 text-xs text-[#013049]/60">Memuat kode pos wilayah...</div>
                                                <template x-for="pc in filteredPostalCodes()" :key="pc.kodepos + '-' + pc.desakel">
                                                    <button type="button" @click="selectedPostalCode = pc.kodepos; openRegionDropdown = null; regionQuery = ''"
                                                        :class="selectedPostalCode === pc.kodepos ? 'bg-[#910E19]/10 text-[#910E19] font-extrabold' : 'text-[#013049] hover:bg-[#FEF9F1]'"
                                                        class="w-full text-left px-3 py-2 text-xs font-semibold transition cursor-pointer">
                                                        <span class="font-extrabold" x-text="pc.kodepos"></span>
                                                        <span class="text-[#013049]/70" x-text="pc.desakel ? ' - ' + pc.desakel + (pc.kecamatan ? ', ' + pc.kecamatan : '') : ''"></span>
                                                    </button>
                                                </template>
                                                <div x-show="!loadingPostal && filteredPostalCodes().length === 0" class="px-3 py-2.5 text-xs text-[#013049]/60">
                                                    Pilih kecamatan/kelurahan dulu atau ketik langsung 5 digit kode pos.
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Patokan -->
                                    <div>
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Patokan (Opsional)</label>
                                        <input type="text" name="shipping_landmark" value="{{ old('shipping_landmark') }}"
                                            placeholder="Misal: Rumah pagar hitam depan masjid"
                                            class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                    </div>

                                    <!-- Alamat Lengkap -->
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Nama Jalan, Gedung, No. Rumah, RT/RW *</label>
                                        <textarea name="shipping_address" rows="2" :required="deliveryMethod === 'shipping'"
                                            placeholder="Contoh: Jl. Kalimantan No. 37, RT 02 / RW 04, Perumahan Kampus"
                                            class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">{{ old('shipping_address') }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wide mb-1">Catatan (Opsional)</label>
                            <input type="text" name="buyer_notes" value="{{ old('buyer_notes') }}" placeholder="Catatan tambahan untuk penjual"
                                class="w-full rounded-xl border border-[#013049]/20 bg-white px-3 py-2 text-xs sm:text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                        </div>
                    </div>

                    <!-- Right: Order Summary -->
                    <div class="lg:col-span-2 space-y-4 sm:space-y-5">
                        <div class="bg-[#FEF9F1] rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-xl text-[#013049] sticky top-24">
                            <h2 class="text-base sm:text-xl font-black border-b-2 border-[#910E19]/20 pb-1.5 sm:pb-2">Ringkasan Pesanan</h2>
                            <div class="divide-y divide-[#013049]/10 mt-2.5 sm:mt-3 max-h-72 sm:max-h-80 overflow-y-auto">
                                <template x-for="(item, idx) in items" :key="item.key">
                                    <div class="py-2.5 sm:py-3 flex gap-2.5 sm:gap-3 items-start">
                                        <img :src="item.photo_url" :alt="item.name" class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl object-cover bg-slate-100 shrink-0">
                                        <div class="flex-1 min-w-0">
                                            <div class="text-xs sm:text-sm font-extrabold truncate" x-text="item.name"></div>
                                            <div class="text-[11px] sm:text-xs text-[#013049]/75 font-semibold mt-0.5">
                                                <span x-show="item.variant" x-text="'Ukuran / Varian: ' + item.variant + ' | '"></span>
                                                <span x-text="item.quantity + ' pcs'"></span>
                                            </div>
                                            <div class="text-[11px] sm:text-xs text-[#910E19] font-bold" x-show="!item.available">Produk sedang tidak tersedia</div>
                                            <div class="text-xs sm:text-sm font-black text-[#910E19] mt-0.5" x-text="formatRupiah(item.price * item.quantity)"></div>
                                        </div>
                                        <button type="button" @click="remove(idx)" class="text-[11px] sm:text-xs font-bold text-[#013049]/50 hover:text-[#910E19] cursor-pointer">Hapus</button>
                                    </div>
                                </template>
                            </div>

                            <input type="hidden" name="promo_code" :value="appliedPromo || ''">

                            <div class="border-t-2 border-[#013049]/15 pt-3 sm:pt-4 mt-2.5 sm:mt-3 space-y-2 sm:space-y-2.5 text-xs sm:text-sm">
                                <div class="space-y-1.5">
                                    <label class="block text-[11px] sm:text-xs font-extrabold uppercase text-[#013049]/75">Kode Promo (Opsional)</label>
                                    <div class="flex gap-2">
                                        <input type="text" x-model="promoInput" placeholder="Masukkan kode"
                                            class="flex-1 min-w-0 rounded-xl border-2 border-[#013049]/20 bg-white px-3 py-1.5 sm:py-2 text-xs font-bold uppercase focus:border-[#910E19] focus:outline-none">
                                        <button type="button" @click="applyPromo()" :disabled="checkingPromo"
                                            class="rounded-xl bg-[#013049] hover:bg-[#02314A] text-[#FEF9F1] px-3.5 sm:px-4 py-1.5 sm:py-2 text-xs font-extrabold cursor-pointer disabled:opacity-50">
                                            <span x-text="checkingPromo ? '...' : 'Pakai'"></span>
                                        </button>
                                    </div>
                                    <template x-if="promoMessage">
                                        <div class="flex items-center justify-between gap-2 text-xs font-bold"
                                            :class="promoError ? 'text-[#910E19]' : 'text-emerald-700'">
                                            <span x-text="promoMessage"></span>
                                            <button type="button" x-show="appliedPromo" @click="removePromo()" class="underline cursor-pointer shrink-0">Hapus</button>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex justify-between font-bold text-[#013049]/75 pt-2 border-t border-[#013049]/10">
                                    <span>Subtotal Produk</span>
                                    <span x-text="formatRupiah(subtotal)"></span>
                                </div>
                                <div class="flex justify-between font-bold text-emerald-700" x-show="promoDiscount > 0" x-cloak>
                                    <span>Diskon Promo</span>
                                    <span x-text="'- ' + formatRupiah(promoDiscount)"></span>
                                </div>
                                <div class="flex justify-between font-bold text-[#013049]/75">
                                    <span>Ongkos Kirim</span>
                                    <span x-text="deliveryMethod === 'shipping' ? 'Dibahas via WA' : 'Gratis'"></span>
                                </div>
                                <div class="flex justify-between text-base sm:text-lg font-black text-[#910E19] pt-2 border-t border-[#013049]/10">
                                    <span x-text="deliveryMethod === 'shipping' ? 'Total Bayar Produk' : 'Total Bayar'"></span>
                                    <span x-text="formatRupiah(netTotal)"></span>
                                </div>
                            </div>

                            <div class="mt-3 sm:mt-4 rounded-xl bg-[#013049]/5 p-2.5 sm:p-3 text-[11px] sm:text-xs font-semibold text-[#013049]/80 leading-relaxed">
                                Pembayaran dilakukan di halaman berikutnya setelah Anda klik <strong>Lanjut ke Pembayaran</strong>.
                                <span x-show="deliveryMethod === 'shipping'" x-cloak>Ongkos kirim ekspedisi akan dibahas bersama admin lewat WhatsApp.</span>
                            </div>

                            <button type="submit" :disabled="submitting"
                                class="block w-full mt-4 sm:mt-5 rounded-full bg-[#910E19] hover:bg-[#740a13] disabled:opacity-60 text-[#FEF9F1] font-extrabold py-3 sm:py-3.5 text-xs sm:text-sm shadow-lg transition cursor-pointer">
                                <span x-text="submitting ? 'Memproses...' : 'Lanjut ke Pembayaran'"></span>
                            </button>
                            <a href="{{ route('frontpage.ithings.index') }}" class="block text-center mt-3 text-xs font-extrabold text-[#013049]/70 hover:text-[#013049]">
                                Kembali ke Katalog
                            </a>
                        </div>
                    </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    @include('frontpage.modules._ithings-modal')
</x-frontpage.layout>
