<x-frontpage.layout title="Pesanan Berhasil - iThings" page-class="ithings-order-success">
    <div class="bg-[#FEF9F1] pt-28 pb-16 px-5 rounded-b-[64px] md:rounded-b-[100px] text-center">
        <span class="inline-block bg-emerald-700 text-white px-6 py-2 rounded-full text-sm font-extrabold tracking-widest uppercase">
            Pesanan Diterima
        </span>
        <h1 class="text-3xl md:text-5xl font-black text-[#013049] mt-4">Terima Kasih, {{ $order->buyer_name }}!</h1>
        <p class="text-sm md:text-base font-semibold text-[#013049]/80 max-w-2xl mx-auto mt-3">
            Pesanan Anda sudah tercatat di sistem. Tim iThings akan segera menghubungi Anda melalui WhatsApp untuk konfirmasi dan instruksi pembayaran.
            @if ($order->buyer_email)
                Salinan kode pesanan juga telah kami kirim ke <strong>{{ $order->buyer_email }}</strong>.
            @endif
        </p>
    </div>

    <div class="bg-[#013049] py-12 px-5 min-h-[60vh]">
        <div class="max-w-3xl mx-auto bg-[#FEF9F1] rounded-3xl p-6 md:p-10 shadow-2xl text-[#013049]"
            x-data="{ copied: false, copyCode() { navigator.clipboard?.writeText('{{ $order->order_code }}'); this.copied = true; setTimeout(() => this.copied = false, 2000); } }">

            <div class="rounded-2xl bg-[#013049] text-[#FEF9F1] p-6 text-center">
                <div class="text-xs font-bold uppercase tracking-widest text-[#FEF9F1]/75">Kode Pesanan Anda</div>
                <div class="text-3xl md:text-4xl font-black tracking-wider mt-1">{{ $order->order_code }}</div>
                <button type="button" @click="copyCode()"
                    class="mt-3 inline-flex items-center gap-2 rounded-full bg-[#FEF9F1] text-[#013049] px-5 py-2 text-xs font-extrabold cursor-pointer">
                    <span x-text="copied ? 'Kode Disalin!' : 'Salin Kode Pesanan'"></span>
                </button>
                <p class="text-xs text-[#FEF9F1]/75 mt-3">
                    Simpan kode ini untuk melacak status pesanan bersama 4 digit terakhir nomor WhatsApp Anda.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6 text-sm">
                <div class="rounded-2xl bg-white p-4 border border-[#013049]/10">
                    <div class="text-xs font-bold uppercase text-[#013049]/60">Status Pesanan</div>
                    <div class="font-black text-[#910E19] mt-1">{{ $order->status->label() }}</div>
                </div>
                <div class="rounded-2xl bg-white p-4 border border-[#013049]/10">
                    <div class="text-xs font-bold uppercase text-[#013049]/60">Metode Penerimaan</div>
                    <div class="font-black text-[#013049] mt-1">{{ $order->deliveryMethodLabel() }}</div>
                </div>
            </div>

            @if ($order->delivery_method === 'pickup' && $order->batch)
                <div class="mt-4 rounded-2xl bg-white p-4 border border-[#013049]/10 text-sm">
                    <div class="font-extrabold text-[#013049]">Jadwal Ambil Sendiri ({{ $order->batch->name }})</div>
                    <p class="text-[#013049]/80 mt-1">
                        Jadwal: <strong>{{ $order->batch->pickup_schedule ?: 'Akan diumumkan via WhatsApp' }}</strong>
                        | Lokasi: <strong>{{ $order->batch->pickup_location ?: 'Sekretariat HIMATIF UNEJ' }}</strong>
                    </p>
                </div>
            @endif

            <div class="mt-6">
                <h2 class="text-base font-black border-b-2 border-[#910E19]/20 pb-2">Rincian Item</h2>
                <div class="divide-y divide-[#013049]/10 mt-2 text-sm">
                    @foreach ($order->items as $item)
                        <div class="py-3 flex justify-between gap-4">
                            <div>
                                <div class="font-extrabold">{{ $item->product_name }}</div>
                                <div class="text-xs text-[#013049]/70">
                                    @if ($item->variant) Varian: {{ $item->variant }} | @endif
                                    {{ $item->quantity }} pcs
                                    @if ($item->item_notes) | Catatan: {{ $item->item_notes }} @endif
                                </div>
                            </div>
                            <div class="font-black text-[#910E19] whitespace-nowrap">{{ $item->formatted_subtotal }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="pt-4 mt-2 border-t-2 border-[#013049]/15 space-y-1.5 text-sm">
                    <div class="flex justify-between font-bold text-[#013049]/75">
                        <span>Subtotal Produk</span>
                        <span>{{ $order->formatted_subtotal }}</span>
                    </div>
                    @if ((float) $order->discount_amount > 0)
                        <div class="flex justify-between font-bold text-emerald-700">
                            <span>Diskon Promo {{ $order->promo_code ? '(' . $order->promo_code . ')' : '' }}</span>
                            <span>- {{ $order->formatted_discount_amount }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center text-base font-black pt-1">
                        <span>Estimasi Total Produk</span>
                        <span class="text-[#910E19] text-xl">{{ $order->formatted_total_amount }}</span>
                    </div>
                </div>
                @if ($order->delivery_method === 'shipping')
                    <p class="text-xs font-semibold text-[#013049]/70 mt-1">
                        Ongkos kirim ekspedisi akan dikonfirmasi oleh admin melalui WhatsApp.
                    </p>
                @endif
            </div>

            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                <a href="{{ $waAdminUrl }}" target="_blank" rel="noopener noreferrer"
                    class="flex-1 text-center rounded-full bg-[#25d366] hover:bg-[#1fb858] text-white font-extrabold py-3.5 px-6 text-sm shadow-md transition">
                    Chat Admin iThings di WhatsApp (Opsional)
                </a>
                <a href="{{ route('frontpage.ithings.track', ['order_code' => $order->order_code]) }}"
                    class="flex-1 text-center rounded-full bg-[#013049] hover:bg-[#02314A] text-[#FEF9F1] font-extrabold py-3.5 px-6 text-sm transition">
                    Lacak Status Pesanan
                </a>
            </div>
            <div class="text-center mt-5">
                <a href="{{ route('frontpage.ithings.index') }}" class="text-xs font-extrabold text-[#013049]/70 hover:text-[#013049]">
                    Kembali ke Katalog iThings
                </a>
            </div>
        </div>
    </div>

    @if (session('clear_ithings_cart'))
        @push('scripts')
            <script>
                try { localStorage.removeItem('himatif_ithings_cart_v1'); } catch (e) {}
            </script>
        @endpush
    @endif
</x-frontpage.layout>
