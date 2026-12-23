<script>
    window.ITHINGS_CART_KEY = 'himatif_ithings_cart_v1';

    window.ithingsReadCart = function () {
        try {
            const raw = localStorage.getItem(window.ITHINGS_CART_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    };

    window.ithingsWriteCart = function (items) {
        try {
            localStorage.setItem(window.ITHINGS_CART_KEY, JSON.stringify(items));
        } catch (e) {}
        window.dispatchEvent(new CustomEvent('ithings-cart-updated', { detail: { items } }));
    };

    window.ithingsAddToCart = function (item, openDrawer = true) {
        const items = window.ithingsReadCart();
        const key = `${item.product_id}::${item.variant || ''}::${item.item_notes || ''}`;
        const existing = items.find((row) => row.key === key);

        if (existing) {
            existing.quantity = Math.min(100, (parseInt(existing.quantity, 10) || 1) + (parseInt(item.quantity, 10) || 1));
            existing.price = item.price;
            existing.name = item.name;
            existing.photo_url = item.photo_url;
            existing.selected_options = item.selected_options || existing.selected_options || {};
        } else {
            items.push({
                key,
                product_id: item.product_id,
                name: item.name,
                variant: item.variant || '',
                selected_options: item.selected_options || {},
                price: Number(item.price) || 0,
                quantity: Math.max(1, parseInt(item.quantity, 10) || 1),
                item_notes: item.item_notes || '',
                photo_url: item.photo_url || '',
                order_type: item.order_type || 'po',
            });
        }

        window.ithingsWriteCart(items);
        if (openDrawer) {
            window.dispatchEvent(new CustomEvent('ithings-cart-open'));
        }
    };

    window.ithingsFormatRupiah = function (num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    };
</script>

<div x-data="{
        open: false,
        items: window.ithingsReadCart(),
        sync() { this.items = window.ithingsReadCart(); },
        get count() { return this.items.reduce((sum, i) => sum + (parseInt(i.quantity, 10) || 0), 0); },
        get subtotal() { return this.items.reduce((sum, i) => sum + (Number(i.price) || 0) * (parseInt(i.quantity, 10) || 0), 0); },
        changeQty(index, delta) {
            const next = [...this.items];
            const q = (parseInt(next[index].quantity, 10) || 1) + delta;
            if (q <= 0) {
                next.splice(index, 1);
            } else {
                next[index].quantity = Math.min(100, q);
            }
            window.ithingsWriteCart(next);
        },
        removeItem(index) {
            const next = [...this.items];
            next.splice(index, 1);
            window.ithingsWriteCart(next);
        }
    }"
    x-init="sync()"
    @ithings-cart-updated.window="sync()"
    @ithings-cart-open.window="sync(); open = true"
    @keydown.escape.window="open = false">

    <!-- Floating Action Stack -->
    <div class="ithings-cart-fab fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-[9990] flex flex-col items-end gap-2">
        <a href="{{ route('frontpage.ithings.track') }}"
            class="inline-flex items-center gap-1.5 rounded-full border-2 border-[#013049]/20 bg-[#FEF9F1] hover:bg-white text-[#013049] px-3.5 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-sm font-extrabold shadow-xl transition leading-none">
            <svg class="w-4 h-4 shrink-0 block" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <span class="leading-none">Lacak Pesanan</span>
        </a>
        <button type="button" @click="sync(); open = true"
            class="inline-flex items-center gap-2 sm:gap-2.5 rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] px-3.5 py-2.5 sm:px-5 sm:py-3 text-xs sm:text-sm font-extrabold shadow-xl transition cursor-pointer leading-none">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0 block" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            <span class="leading-none">Keranjang</span>
            <span x-show="count > 0" x-text="count"
                class="min-w-[18px] h-[18px] sm:min-w-[22px] sm:h-[22px] px-1 sm:px-1.5 rounded-full bg-[#FEF9F1] text-[#910E19] text-[10px] sm:text-xs font-black flex items-center justify-center leading-none"></span>
        </button>
    </div>

    <!-- Backdrop -->
    <div x-show="open" x-cloak @click="open = false"
        class="fixed inset-0 z-[9995] bg-[#013049]/60 backdrop-blur-xs"></div>

    <!-- Drawer -->
    <aside x-show="open" x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="fixed top-0 right-0 bottom-0 z-[9999] w-full max-w-md bg-[#FEF9F1] text-[#013049] shadow-2xl flex flex-col">

        <div class="px-4 py-3.5 sm:px-6 sm:py-5 bg-[#013049] text-[#FEF9F1] flex items-center justify-between">
            <div>
                <h2 class="text-base sm:text-lg font-black tracking-wide">Keranjang Belanja</h2>
                <p class="text-[11px] sm:text-xs text-[#FEF9F1]/75"><span x-text="count"></span> item dipilih</p>
            </div>
            <button type="button" @click="open = false" class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer" aria-label="Tutup keranjang">
                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-2.5 sm:space-y-3">
            <template x-if="items.length === 0">
                <div class="text-center py-10 sm:py-14 px-4">
                    <p class="text-sm sm:text-base font-extrabold text-[#013049]">Keranjang masih kosong</p>
                    <p class="text-xs sm:text-sm text-[#013049]/70 mt-1">Pilih produk iThings lalu tambahkan ke keranjang untuk memesan sekaligus.</p>
                </div>
            </template>

            <template x-for="(item, idx) in items" :key="item.key">
                <div class="rounded-xl sm:rounded-2xl bg-white border border-[#013049]/15 p-2.5 sm:p-3.5 flex gap-2.5 sm:gap-3">
                    <img :src="item.photo_url" :alt="item.name" class="w-14 h-14 sm:w-16 sm:h-16 rounded-lg sm:rounded-xl object-cover bg-slate-100 shrink-0">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-xs sm:text-sm font-extrabold text-[#013049] truncate" x-text="item.name"></h3>
                            <button type="button" @click="removeItem(idx)" class="text-[11px] sm:text-xs font-bold text-[#910E19] hover:underline shrink-0 cursor-pointer">Hapus</button>
                        </div>
                        <div class="text-[11px] sm:text-xs text-[#013049]/70 mt-0.5" x-show="item.variant" x-text="'Varian: ' + item.variant"></div>
                        <div class="text-[11px] sm:text-xs text-[#013049]/60 mt-0.5" x-show="item.item_notes" x-text="'Catatan: ' + item.item_notes"></div>
                        <div class="flex items-center justify-between mt-2 sm:mt-2.5">
                            <span class="text-xs sm:text-sm font-black text-[#910E19]" x-text="window.ithingsFormatRupiah(item.price * item.quantity)"></span>
                            <div class="inline-flex items-center rounded-full border border-[#013049]/20 bg-[#FEF9F1]">
                                <button type="button" @click="changeQty(idx, -1)" class="w-6 h-6 sm:w-7 sm:h-7 font-black text-xs text-[#013049] cursor-pointer">-</button>
                                <span class="px-1.5 sm:px-2 text-xs font-extrabold" x-text="item.quantity"></span>
                                <button type="button" @click="changeQty(idx, 1)" class="w-6 h-6 sm:w-7 sm:h-7 font-black text-xs text-[#013049] cursor-pointer">+</button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div class="p-4 sm:p-5 bg-white border-t border-[#013049]/15 space-y-2.5 sm:space-y-3" x-show="items.length > 0">
            <div class="flex items-center justify-between text-xs sm:text-sm">
                <span class="font-bold text-[#013049]/75">Estimasi Subtotal</span>
                <span class="text-base sm:text-lg font-black text-[#910E19]" x-text="window.ithingsFormatRupiah(subtotal)"></span>
            </div>
            <p class="text-[11px] text-[#013049]/65 leading-relaxed">
                Belum termasuk ongkir jika memilih kirim ekspedisi. Pembayaran dikonfirmasi oleh admin melalui WhatsApp.
            </p>
            <a href="{{ route('frontpage.ithings.checkout') }}"
                class="block w-full text-center rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] font-extrabold py-2.5 sm:py-3.5 text-xs sm:text-sm shadow-md transition">
                Lanjut ke Pemesanan
            </a>
        </div>
    </aside>
</div>
