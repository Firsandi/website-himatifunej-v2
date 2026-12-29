<x-frontpage.layout title="Pesanan Berhasil - iThings" page-class="ithings-order-success">
    <div class="bg-[#FEF9F1] pt-20 pb-8 px-4 rounded-b-[32px] sm:pt-28 sm:pb-16 sm:px-5 md:rounded-b-[100px] text-center">
        <span class="inline-block bg-emerald-700 text-white px-4 py-1.5 sm:px-6 sm:py-2 rounded-full text-[11px] sm:text-sm font-extrabold tracking-widest uppercase">
            Pesanan Tercatat
        </span>
        <h1 class="text-2xl sm:text-3xl md:text-5xl font-black text-[#013049] mt-2.5 sm:mt-4">Terima Kasih, {{ $order->buyer_name }}</h1>
        <p class="text-sm sm:text-base font-semibold text-[#013049]/80 max-w-2xl mx-auto mt-2 sm:mt-3">
            Pesanan Anda sudah masuk ke sistem. Langkah terakhir, silakan kirim konfirmasi pesanan ke admin melalui WhatsApp di bawah ini.
            @if ($order->buyer_email)
                Salinan kode pesanan juga telah dikirim ke <strong>{{ $order->buyer_email }}</strong>.
            @endif
        </p>
    </div>

    <div class="bg-[#013049] py-6 px-3 sm:py-12 sm:px-5 min-h-[60vh]">
        <div class="max-w-3xl mx-auto bg-[#FEF9F1] rounded-2xl sm:rounded-3xl p-4 sm:p-6 md:p-10 shadow-2xl text-[#013049]"
            x-data="{ copied: false, copyCode() { navigator.clipboard?.writeText('{{ $order->order_code }}'); this.copied = true; setTimeout(() => this.copied = false, 2000); } }">

            <div class="rounded-xl sm:rounded-2xl bg-[#013049] text-[#FEF9F1] p-4 sm:p-6 text-center">
                <div class="text-[11px] sm:text-xs font-bold uppercase tracking-widest text-[#FEF9F1]/75">Kode Pesanan Anda</div>
                <div class="text-xl sm:text-4xl font-black tracking-wider mt-1">{{ $order->order_code }}</div>
                <button type="button" @click="copyCode()"
                    class="mt-2.5 sm:mt-3 inline-flex items-center gap-2 rounded-full bg-[#FEF9F1] text-[#013049] px-4 py-1.5 sm:px-5 sm:py-2 text-[11px] sm:text-xs font-extrabold cursor-pointer">
                    <span x-text="copied ? 'Kode Disalin' : 'Salin Kode Pesanan'"></span>
                </button>
                <p class="text-[11px] sm:text-xs text-[#FEF9F1]/75 mt-2.5 sm:mt-3">
                    Simpan kode ini bersama 4 digit terakhir nomor WhatsApp untuk melacak status pesanan.
                </p>
            </div>

            @if (session('success'))
                <div class="mt-4 sm:mt-5 rounded-xl sm:rounded-2xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm font-bold text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-4 sm:mt-5 rounded-xl sm:rounded-2xl bg-[#910E19]/10 border border-[#910E19]/30 px-3.5 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm font-bold text-[#910E19]">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (filled($order->payment_proof_path))
                <div class="mt-4 sm:mt-5 rounded-xl sm:rounded-2xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm font-bold text-emerald-800">
                    Bukti pembayaran Anda sudah diterima pada {{ $order->payment_proof_uploaded_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB.
                </div>
            @elseif (strtolower((string) $order->payment_method) === 'qris' && (int) ($storeSettings['auto_cancel_unpaid_days'] ?? 0) > 0)
                @php
                    $autoCancelDays = (int) ($storeSettings['auto_cancel_unpaid_days'] ?? 3);
                    $paymentDeadline = $order->created_at?->copy()->addDays($autoCancelDays)->setTimezone('Asia/Jakarta')->format('d M Y, H:i');
                @endphp
                <div class="mt-4 sm:mt-5 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm font-semibold text-amber-900">
                    <strong>Batas Pembayaran QRIS ({{ $autoCancelDays }} Hari):</strong>
                    Unggah bukti pembayaran sebelum <strong>{{ $paymentDeadline }} WIB</strong> melalui halaman Lacak Pesanan. Pesanan QRIS tanpa bukti bayar melewati tenggat akan otomatis dibatalkan dan dihapus.
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4 mt-4 sm:mt-6 text-xs sm:text-sm">
                <div class="rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Status Pesanan</div>
                    <div class="font-black text-[#910E19] mt-1">{{ $order->status->label() }}</div>
                </div>
                <div class="rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Metode Penerimaan</div>
                    <div class="font-black text-[#013049] mt-1">{{ $order->deliveryMethodLabel() }}</div>
                </div>
                <div class="rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Metode Pembayaran</div>
                    <div class="font-black text-[#013049] mt-1">{{ $order->paymentMethodLabel() }}</div>
                </div>
            </div>

            @if ($order->delivery_method === 'pickup' && $order->batch)
                <div class="mt-3 sm:mt-4 rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10 text-xs sm:text-sm">
                    <div class="font-extrabold text-[#013049]">Jadwal Ambil Sendiri ({{ $order->batch->name }})</div>
                    <p class="text-[#013049]/80 mt-1">
                        Jadwal: <strong>{{ $order->batch->pickup_schedule ?: 'Akan diumumkan via WhatsApp' }}</strong>
                        | Lokasi: <strong>{{ $order->batch->pickup_location ?: 'Sekretariat HIMATIF UNEJ' }}</strong>
                    </p>
                </div>
            @endif

            <div class="mt-4 sm:mt-6">
                <h2 class="text-sm sm:text-base font-black border-b-2 border-[#910E19]/20 pb-1.5 sm:pb-2">Rincian Item</h2>
                <div class="divide-y divide-[#013049]/10 mt-1.5 sm:mt-2 text-xs sm:text-sm">
                    @foreach ($order->items as $item)
                        <div class="py-2.5 sm:py-3 flex justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-extrabold">{{ $item->product_name }}</div>
                                <div class="text-[11px] sm:text-xs text-[#013049]/70">
                                    @if ($item->variant) Varian: {{ $item->variant }} | @endif
                                    {{ $item->quantity }} pcs
                                    @if ($item->item_notes) | Catatan: {{ $item->item_notes }} @endif
                                </div>
                            </div>
                            <div class="font-black text-[#910E19] whitespace-nowrap">{{ $item->formatted_subtotal }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="pt-3 sm:pt-4 mt-1.5 sm:mt-2 border-t-2 border-[#013049]/15 space-y-1.5 text-xs sm:text-sm">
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
                    <div class="flex justify-between items-center text-sm sm:text-base font-black pt-1">
                        <span>Total Tagihan</span>
                        <span class="text-[#910E19] text-base sm:text-xl">{{ $order->formatted_total_amount }}</span>
                    </div>
                </div>
                @if ($order->delivery_method === 'shipping')
                    <p class="text-[11px] sm:text-xs font-semibold text-[#013049]/70 mt-1">
                        Ongkos kirim ekspedisi akan dikonfirmasi oleh admin melalui WhatsApp.
                    </p>
                @endif
            </div>

            <div class="mt-5 sm:mt-8 flex flex-col sm:flex-row gap-2.5 sm:gap-3">
                <a href="{{ $waAdminUrl }}" target="_blank" rel="noopener noreferrer"
                    class="flex-1 text-center rounded-full bg-[#25d366] hover:bg-[#1fb858] text-white font-extrabold py-3 sm:py-3.5 px-4 sm:px-6 text-xs sm:text-sm shadow-md transition">
                    Konfirmasi Pesanan via WhatsApp
                </a>
                <a href="{{ route('frontpage.ithings.track', ['order_code' => $order->order_code]) }}"
                    class="flex-1 text-center rounded-full bg-[#013049] hover:bg-[#02314A] text-[#FEF9F1] font-extrabold py-3 sm:py-3.5 px-4 sm:px-6 text-xs sm:text-sm transition">
                    Lacak Pesanan
                </a>
            </div>
            <div class="text-center mt-4 sm:mt-5">
                <a href="{{ route('frontpage.ithings.index') }}" class="text-xs font-extrabold text-[#013049]/70 hover:text-[#013049]">
                    Kembali ke Katalog iThings
                </a>
            </div>
        </div>
    </div>

    @if (session('clear_ithings_cart') || session('clear_ithings_direct'))
        @push('scripts')
            <script>
                @if (session('clear_ithings_cart'))
                    try { localStorage.removeItem('himatif_ithings_cart_v1'); } catch (e) {}
                @endif
                @if (session('clear_ithings_direct'))
                    try { sessionStorage.removeItem('himatif_ithings_direct_order_v1'); } catch (e) {}
                @endif
            </script>
        @endpush
    @endif
</x-frontpage.layout>
