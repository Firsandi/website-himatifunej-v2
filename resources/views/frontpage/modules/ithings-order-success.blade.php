<x-frontpage.layout title="Pesanan Berhasil - iThings" page-class="ithings-order-success">
    <div class="bg-[#FEF9F1] pt-20 pb-8 px-4 rounded-b-[32px] sm:pt-28 sm:pb-16 sm:px-5 md:rounded-b-[100px] text-center">
        <span class="inline-block bg-emerald-700 text-white px-4 py-1.5 sm:px-6 sm:py-2 rounded-full text-[11px] sm:text-sm font-extrabold tracking-widest uppercase">
            Pesanan Diterima
        </span>
        <h1 class="text-xl sm:text-3xl md:text-5xl font-black text-[#013049] mt-2.5 sm:mt-4">Terima Kasih, {{ $order->buyer_name }}!</h1>
        <p class="text-xs sm:text-sm md:text-base font-semibold text-[#013049]/80 max-w-2xl mx-auto mt-2 sm:mt-3">
            Pesanan Anda sudah tercatat di sistem. Tim iThings akan segera menghubungi Anda melalui WhatsApp untuk konfirmasi dan instruksi pembayaran.
            @if ($order->buyer_email)
                Salinan kode pesanan juga telah kami kirim ke <strong>{{ $order->buyer_email }}</strong>.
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
                    <span x-text="copied ? 'Kode Disalin!' : 'Salin Kode Pesanan'"></span>
                </button>
                <p class="text-[11px] sm:text-xs text-[#FEF9F1]/75 mt-2.5 sm:mt-3">
                    Simpan kode ini untuk melacak status pesanan atau mengunggah bukti bayar bersama 4 digit terakhir nomor WhatsApp Anda.
                </p>
            </div>

            <!-- 4-Step Visual Progress Stepper -->
            @php
                $hasProof = filled($order->payment_proof_path);
                $stepIndex = match ($order->status->value) {
                    'completed' => 4,
                    'ready_pickup', 'shipped' => 3,
                    'processing' => 3,
                    'confirmed' => 2,
                    default => $hasProof ? 2 : 1,
                };
            @endphp
            <div class="mt-4 sm:mt-6 grid grid-cols-2 sm:grid-cols-4 gap-1.5 sm:gap-2 text-center">
                @foreach ([
                    1 => 'Pesanan Dibuat',
                    2 => 'Bayar & Konfirmasi',
                    3 => 'Diproses / Produksi',
                    4 => $order->delivery_method === 'shipping' ? 'Dikirim / Selesai' : 'Siap Diambil / Selesai',
                ] as $num => $stepLabel)
                    <div class="rounded-xl sm:rounded-2xl px-2 py-2 sm:px-3 sm:py-2.5 border text-[11px] sm:text-xs font-bold {{ $stepIndex >= $num ? 'bg-[#013049] text-[#FEF9F1] border-[#013049]' : 'bg-white text-[#013049]/60 border-[#013049]/15' }}">
                        <div class="text-[9px] sm:text-[10px] uppercase tracking-wider opacity-75">Tahap {{ $num }}</div>
                        <div class="mt-0.5 leading-snug">{{ $stepLabel }}</div>
                    </div>
                @endforeach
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

            @if ($order->delivery_method === 'pickup' && ! empty($storeSettings['qris_image']))
                <div class="mt-4 sm:mt-6 rounded-xl sm:rounded-2xl bg-white border-2 border-[#013049]/15 p-3.5 sm:p-5 space-y-3 sm:space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#013049]/10 pb-2.5 sm:pb-3">
                        <div>
                            <div class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#910E19]">Langkah Pembayaran Langsung</div>
                            <h2 class="text-sm sm:text-lg font-black text-[#013049] mt-0.5">Scan QRIS &amp; Unggah Bukti Transfer</h2>
                        </div>
                        <span class="text-base sm:text-lg font-black text-[#910E19]">{{ $order->formatted_total_amount }}</span>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center gap-4 sm:gap-5">
                        <div class="w-44 sm:w-52 bg-[#FEF9F1] p-2 sm:p-2.5 rounded-xl sm:rounded-2xl border border-[#013049]/15 shrink-0">
                            <img src="{{ asset('storage/' . $storeSettings['qris_image']) }}" alt="QRIS Resmi HIMATIF" class="w-full h-auto rounded-lg sm:rounded-xl object-contain">
                        </div>
                        <div class="flex-1 w-full space-y-2.5 sm:space-y-3 text-xs sm:text-sm text-[#013049]/85">
                            <p class="font-semibold leading-relaxed">
                                {{ $storeSettings['payment_instruction'] ?? 'Pindai QRIS resmi HIMATIF sesuai nominal total pesanan, lalu unggah bukti bayar di bawah ini.' }}
                            </p>

                            @if ($hasProof)
                                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 sm:px-3.5 sm:py-2.5 text-[11px] sm:text-xs font-bold text-emerald-800">
                                    Bukti transfer sudah diunggah pada {{ $order->payment_proof_uploaded_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i') }} WIB. Anda bisa langsung klik tombol konfirmasi WhatsApp di bawah.
                                </div>
                            @endif

                            <form method="POST" action="{{ route('frontpage.ithings.track.payment-proof', $order->order_code) }}" enctype="multipart/form-data" class="space-y-2">
                                @csrf
                                <input type="hidden" name="redirect_to" value="success">
                                <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required
                                    class="block w-full rounded-xl border border-[#013049]/20 bg-[#FEF9F1] px-2.5 py-1.5 sm:px-3 sm:py-2 text-[11px] sm:text-xs font-semibold text-[#013049] file:mr-2.5 sm:file:mr-3 file:rounded-full file:border-0 file:bg-[#013049] file:px-3 sm:file:px-3.5 file:py-1 sm:file:py-1.5 file:text-[11px] sm:file:text-xs file:font-bold file:text-[#FEF9F1] cursor-pointer">
                                <button type="submit"
                                    class="w-full sm:w-auto rounded-full bg-[#013049] hover:bg-[#02314A] text-[#FEF9F1] px-4 py-2 sm:px-5 sm:py-2.5 text-xs font-extrabold cursor-pointer transition">
                                    {{ $hasProof ? 'Ganti Bukti Pembayaran' : 'Unggah Bukti Pembayaran' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-2 gap-2.5 sm:gap-4 mt-4 sm:mt-6 text-xs sm:text-sm">
                <div class="rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Status Pesanan</div>
                    <div class="font-black text-[#910E19] mt-1">{{ $order->status->label() }}</div>
                </div>
                <div class="rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Metode Penerimaan</div>
                    <div class="font-black text-[#013049] mt-1">{{ $order->deliveryMethodLabel() }}</div>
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
                        <span>Estimasi Total Produk</span>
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
                    class="flex-1 text-center rounded-full bg-[#25d366] hover:bg-[#1fb858] text-white font-extrabold py-2.5 sm:py-3.5 px-4 sm:px-6 text-xs sm:text-sm shadow-md transition">
                    Konfirmasi Pesanan via WhatsApp
                </a>
                <a href="{{ route('frontpage.ithings.track', ['order_code' => $order->order_code]) }}"
                    class="flex-1 text-center rounded-full bg-[#013049] hover:bg-[#02314A] text-[#FEF9F1] font-extrabold py-2.5 sm:py-3.5 px-4 sm:px-6 text-xs sm:text-sm transition">
                    Lacak Status Pesanan
                </a>
            </div>
            <div class="text-center mt-4 sm:mt-5">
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
