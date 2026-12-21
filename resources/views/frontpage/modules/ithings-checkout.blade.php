<x-frontpage.layout title="Checkout - iThings" page-class="ithings-checkout">
    <div class="bg-[#FEF9F1] pt-28 pb-16 px-5 rounded-b-[64px] md:rounded-b-[100px] text-center">
        <span class="inline-block bg-[#910E19] text-[#FEF9F1] px-6 py-2 rounded-full text-sm font-extrabold tracking-widest uppercase">
            iThings Checkout
        </span>
        <h1 class="text-3xl md:text-5xl font-black text-[#013049] mt-4">Form Pemesanan</h1>
        <p class="text-sm md:text-base font-semibold text-[#013049]/80 max-w-2xl mx-auto mt-3">
            {{ $storeSettings['store_notice'] ?? 'Pengambilan di Sekretariat dilakukan serentak sesuai jadwal batch PO.' }}
        </p>
        @if ($activeBatch)
            <div class="inline-flex flex-wrap items-center justify-center gap-2 mt-4 px-5 py-2.5 rounded-2xl bg-[#013049] text-[#FEF9F1] text-xs md:text-sm font-bold">
                <span>Batch Aktif: {{ $activeBatch->name }}</span>
                @if ($activeBatch->pickup_schedule)
                    <span class="px-2 py-0.5 rounded-full bg-[#910E19]">Ambil Sendiri: {{ $activeBatch->pickup_schedule }}</span>
                @endif
            </div>
        @endif
    </div>

    <div class="bg-[#013049] py-12 px-5 min-h-[60vh]">
        <div class="max-w-5xl mx-auto"
            x-data="{
                products: @js($availableProducts),
                items: [],
                buyerType: '{{ old('buyer_type', 'ti') }}',
                deliveryMethod: '{{ old('delivery_method', 'pickup') }}',
                promoInput: '{{ old('promo_code', '') }}',
                appliedPromo: null,
                promoDiscount: 0,
                promoMessage: '',
                promoError: false,
                checkingPromo: false,
                init() {
                    let stored = [];
                    try {
                        stored = JSON.parse(localStorage.getItem('himatif_ithings_cart_v1') || '[]');
                        if (!Array.isArray(stored)) stored = [];
                    } catch (e) { stored = []; }

                    this.items = stored.map((row) => {
                        const live = this.products[row.product_id];
                        const variantOptions = live && Array.isArray(live.variant_options) ? live.variant_options : [];
                        const resolvedVariant = variantOptions.length > 0 && !variantOptions.includes(row.variant)
                            ? variantOptions[0]
                            : (row.variant || '');

                        return {
                            ...row,
                            name: live ? live.name : row.name,
                            price: live ? Number(live.price) : Number(row.price),
                            photo_url: live ? live.photo_url : row.photo_url,
                            available: live ? live.available : false,
                            variant_options: variantOptions,
                            variant: resolvedVariant,
                        };
                    });
                },
                saveCart() {
                    localStorage.setItem('himatif_ithings_cart_v1', JSON.stringify(this.items));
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
                                items: this.items.map((i) => ({ product_id: i.product_id, quantity: i.quantity })),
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
                    localStorage.setItem('himatif_ithings_cart_v1', JSON.stringify(this.items));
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

                <form x-show="items.length > 0" x-cloak method="POST" action="{{ route('frontpage.ithings.checkout.store') }}">
                    @csrf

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
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
                    <!-- Left: Buyer & Delivery Form -->
                    <div class="lg:col-span-3 bg-[#FEF9F1] rounded-3xl p-6 md:p-8 shadow-xl space-y-6 text-[#013049]">
                        <div>
                            <h2 class="text-xl font-black border-b-2 border-[#910E19]/20 pb-2">1. Data Pembeli</h2>
                            <div class="grid grid-cols-2 gap-2.5 mt-4">
                                <button type="button" @click="buyerType = 'ti'"
                                    :class="buyerType === 'ti' ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                    class="rounded-2xl border-2 py-2.5 px-3 text-sm font-extrabold transition cursor-pointer">
                                    Mahasiswa TI UNEJ
                                </button>
                                <button type="button" @click="buyerType = 'umum'"
                                    :class="buyerType === 'umum' ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                    class="rounded-2xl border-2 py-2.5 px-3 text-sm font-extrabold transition cursor-pointer">
                                    Umum / Luar TI
                                </button>
                            </div>
                            <input type="hidden" name="buyer_type" :value="buyerType">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Nama Lengkap *</label>
                                    <input type="text" name="buyer_name" value="{{ old('buyer_name') }}" required
                                        placeholder="Masukkan nama lengkap"
                                        class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">No. WhatsApp Aktif *</label>
                                    <input type="tel" name="buyer_whatsapp" value="{{ old('buyer_whatsapp') }}" required
                                        placeholder="081234567890"
                                        class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Email Aktif *</label>
                                    <input type="email" name="buyer_email" value="{{ old('buyer_email') }}" required
                                        placeholder="nama@email.com"
                                        class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                    <p class="text-[11px] font-semibold text-[#013049]/65 mt-1">Kode pesanan &amp; ringkasan akan dikirim ke email ini.</p>
                                </div>

                                <template x-if="buyerType === 'ti'">
                                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">NIM (Opsional)</label>
                                            <input type="text" name="buyer_nim" value="{{ old('buyer_nim') }}" placeholder="Contoh: 242410102001"
                                                class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Angkatan (Opsional)</label>
                                            <input type="text" name="buyer_angkatan" value="{{ old('buyer_angkatan') }}" placeholder="Contoh: 2024"
                                                class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                        </div>
                                    </div>
                                </template>

                                <template x-if="buyerType === 'umum'">
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Instansi / Kota Asal (Opsional)</label>
                                        <input type="text" name="buyer_affiliation" value="{{ old('buyer_affiliation') }}" placeholder="Contoh: Alumni TI / Surabaya"
                                            class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <h2 class="text-xl font-black border-b-2 border-[#910E19]/20 pb-2">2. Metode Penerimaan</h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-4">
                                <button type="button" @click="deliveryMethod = 'pickup'"
                                    :class="deliveryMethod === 'pickup' ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                    class="rounded-2xl border-2 py-3 px-4 text-left transition cursor-pointer">
                                    <div class="text-sm font-extrabold">Ambil Sendiri</div>
                                    <div class="text-[11px] opacity-80">COD / Area Kampus UNEJ (tanpa ongkir)</div>
                                </button>
                                <button type="button" @click="deliveryMethod = 'shipping'"
                                    :class="deliveryMethod === 'shipping' ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049] border-[#013049]/20'"
                                    class="rounded-2xl border-2 py-3 px-4 text-left transition cursor-pointer">
                                    <div class="text-sm font-extrabold">Kirim Ekspedisi</div>
                                    <div class="text-[11px] opacity-80">Seluruh Indonesia (ongkir via WA)</div>
                                </button>
                            </div>
                            <input type="hidden" name="delivery_method" :value="deliveryMethod">

                            <div x-show="deliveryMethod === 'pickup'" class="mt-4 rounded-2xl bg-white border border-[#013049]/15 p-4 text-xs font-semibold text-[#013049]/85">
                                <div class="font-extrabold text-[#013049]">Informasi Ambil Sendiri:</div>
                                @if ($activeBatch)
                                    <p class="mt-1">Jadwal: <strong>{{ $activeBatch->pickup_schedule ?: 'Akan diumumkan panitia setelah produksi selesai' }}</strong></p>
                                    <p>Lokasi: <strong>{{ $activeBatch->pickup_location ?: 'Area Kampus UNEJ / sesuai kesepakatan WA' }}</strong></p>
                                @else
                                    <p class="mt-1">Lokasi &amp; jadwal pengambilan akan dikoordinasikan bersama tim iThings melalui WhatsApp.</p>
                                @endif
                            </div>

                            <div x-show="deliveryMethod === 'shipping'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Alamat Lengkap *</label>
                                    <textarea name="shipping_address" rows="3" :required="deliveryMethod === 'shipping'"
                                        placeholder="Jalan, nomor rumah, RT/RW, kelurahan"
                                        class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">{{ old('shipping_address') }}</textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Kota / Kecamatan *</label>
                                    <input type="text" name="shipping_city" value="{{ old('shipping_city') }}" :required="deliveryMethod === 'shipping'"
                                        placeholder="Contoh: Sumbersari, Jember"
                                        class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Kode Pos</label>
                                    <input type="text" name="shipping_postal_code" value="{{ old('shipping_postal_code') }}" placeholder="68121"
                                        class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Preferensi Kurir (Opsional)</label>
                                    <input type="text" name="courier_preference" value="{{ old('courier_preference') }}" placeholder="J&T / JNE / SiCepat / Pos Indonesia"
                                        class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">
                                </div>
                                <p class="sm:col-span-2 text-xs font-semibold text-[#910E19]">
                                    Ongkos kirim akan dihitung dan dikonfirmasi oleh tim iThings melalui WhatsApp bersama total akhir.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Catatan Pesanan (Opsional)</label>
                            <textarea name="buyer_notes" rows="2" placeholder="Catatan tambahan untuk tim iThings"
                                class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-semibold focus:border-[#910E19] focus:outline-none">{{ old('buyer_notes') }}</textarea>
                        </div>
                    </div>

                    <!-- Right: Order Summary -->
                    <div class="lg:col-span-2 space-y-5">
                        <div class="bg-[#FEF9F1] rounded-3xl p-6 shadow-xl text-[#013049] sticky top-24">
                            <h2 class="text-xl font-black border-b-2 border-[#910E19]/20 pb-2">Ringkasan Pesanan</h2>
                            <div class="divide-y divide-[#013049]/10 mt-3 max-h-80 overflow-y-auto">
                                <template x-for="(item, idx) in items" :key="item.key">
                                    <div class="py-3 flex gap-3 items-start">
                                        <img :src="item.photo_url" :alt="item.name" class="w-12 h-12 rounded-xl object-cover bg-slate-100 shrink-0">
                                        <div class="flex-1 min-w-0">
                                            <div class="text-sm font-extrabold truncate" x-text="item.name"></div>
                                            <template x-if="item.variant_options && item.variant_options.length > 1">
                                                <div class="mt-1 flex items-center gap-2">
                                                    <label class="text-[11px] font-bold text-[#013049]/70">Ukuran:</label>
                                                    <select x-model="item.variant" @change="saveCart()"
                                                        class="rounded-lg border border-[#013049]/25 bg-white px-2 py-0.5 text-xs font-extrabold text-[#013049] focus:border-[#910E19] focus:outline-none">
                                                        <template x-for="opt in item.variant_options" :key="opt">
                                                            <option :value="opt" :selected="item.variant === opt" x-text="opt"></option>
                                                        </template>
                                                    </select>
                                                    <span class="text-xs text-[#013049]/70" x-text="item.quantity + ' pcs'"></span>
                                                </div>
                                            </template>
                                            <template x-if="!item.variant_options || item.variant_options.length <= 1">
                                                <div class="text-xs text-[#013049]/70">
                                                    <span x-show="item.variant" x-text="item.variant + ' | '"></span>
                                                    <span x-text="item.quantity + ' pcs'"></span>
                                                </div>
                                            </template>
                                            <div class="text-xs text-[#910E19] font-bold" x-show="!item.available">Produk sedang tidak tersedia</div>
                                            <div class="text-sm font-black text-[#910E19] mt-0.5" x-text="formatRupiah(item.price * item.quantity)"></div>
                                        </div>
                                        <button type="button" @click="remove(idx)" class="text-xs font-bold text-[#013049]/50 hover:text-[#910E19] cursor-pointer">Hapus</button>
                                    </div>
                                </template>
                            </div>

                            <input type="hidden" name="promo_code" :value="appliedPromo || ''">

                            <div class="border-t-2 border-[#013049]/15 pt-4 mt-3 space-y-2.5 text-sm">
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-extrabold uppercase text-[#013049]/75">Kode Promo (Opsional)</label>
                                    <div class="flex gap-2">
                                        <input type="text" x-model="promoInput" placeholder="Masukkan kode"
                                            class="flex-1 min-w-0 rounded-xl border-2 border-[#013049]/20 bg-white px-3 py-2 text-xs font-bold uppercase focus:border-[#910E19] focus:outline-none">
                                        <button type="button" @click="applyPromo()" :disabled="checkingPromo"
                                            class="rounded-xl bg-[#013049] hover:bg-[#02314A] text-[#FEF9F1] px-4 py-2 text-xs font-extrabold cursor-pointer disabled:opacity-50">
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
                                    <span x-text="deliveryMethod === 'shipping' ? 'Dikonfirmasi via WA' : 'Gratis'"></span>
                                </div>
                                <div class="flex justify-between text-lg font-black text-[#910E19] pt-2 border-t border-[#013049]/10">
                                    <span>Estimasi Total</span>
                                    <span x-text="formatRupiah(netTotal)"></span>
                                </div>
                            </div>

                            <div class="mt-4 rounded-xl bg-[#013049]/5 p-3 text-xs font-semibold text-[#013049]/80">
                                Tidak ada pembayaran otomatis di halaman ini. Setelah pesanan dibuat, tim iThings akan menghubungi nomor WhatsApp Anda untuk konfirmasi & pembayaran.
                            </div>

                            <button type="submit"
                                class="w-full mt-5 rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] font-extrabold py-3.5 text-sm shadow-lg transition cursor-pointer">
                                Buat Pesanan Sekarang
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
</x-frontpage.layout>
