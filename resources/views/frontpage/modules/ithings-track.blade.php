<x-frontpage.layout title="Lacak Pesanan - iThings" page-class="ithings-track">
    <div class="bg-[#FEF9F1] pt-20 pb-8 px-4 rounded-b-[32px] sm:pt-28 sm:pb-16 sm:px-5 md:rounded-b-[100px] text-center">
        <span class="inline-block bg-[#910E19] text-[#FEF9F1] px-4 py-1.5 sm:px-6 sm:py-2 rounded-full text-[11px] sm:text-sm font-extrabold tracking-widest uppercase">
            Lacak Pesanan
        </span>
        <h1 class="text-2xl sm:text-3xl md:text-5xl font-black text-[#013049] mt-2.5 sm:mt-4">Status Pesanan iThings</h1>
        <p class="text-xs sm:text-sm md:text-base font-semibold text-[#013049]/80 max-w-xl mx-auto mt-2 sm:mt-3">
            Masukkan Kode Pesanan dan 4 digit terakhir nomor WhatsApp Anda untuk melihat status pesanan.
        </p>
    </div>

    <div class="bg-[#013049] py-6 px-3 sm:py-12 sm:px-5 min-h-[60vh]">
        <div class="max-w-3xl mx-auto space-y-4 sm:space-y-6">
            <div class="bg-[#FEF9F1] rounded-2xl sm:rounded-3xl p-4 sm:p-6 md:p-8 shadow-xl text-[#013049]">
                @if (session('info'))
                    <div class="mb-3 sm:mb-4 rounded-xl bg-amber-100 border border-amber-300 text-amber-900 px-3.5 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm font-semibold">
                        {{ session('info') }}
                    </div>
                @endif
                @if (session('success'))
                    <div class="mb-3 sm:mb-4 rounded-xl bg-emerald-100 border border-emerald-300 text-emerald-900 px-3.5 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm font-semibold">
                        {{ session('success') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-3 sm:mb-4 rounded-xl bg-[#910E19] text-[#FEF9F1] px-3.5 py-2.5 sm:px-4 sm:py-3 text-xs sm:text-sm font-semibold">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('frontpage.ithings.track.lookup') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-2.5 sm:gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wide mb-1">Kode Pesanan</label>
                        <input type="text" name="order_code" value="{{ old('order_code', $orderCode) }}" required
                            placeholder="ITH-261221-XXXX"
                            class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-3 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-sm font-bold uppercase focus:border-[#910E19] focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wide mb-1">4 Digit Terakhir WA</label>
                        <input type="text" name="wa_last4" value="{{ old('wa_last4', $waLast4 ?? '') }}" required maxlength="4" inputmode="numeric" pattern="\d{4}"
                            placeholder="Contoh: 7890"
                            class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-3 py-2 sm:px-4 sm:py-2.5 text-xs sm:text-sm font-bold focus:border-[#910E19] focus:outline-none">
                    </div>
                    <button type="submit"
                        class="rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] font-extrabold py-2.5 sm:py-3 px-5 sm:px-6 text-xs sm:text-sm cursor-pointer">
                        Cek Status
                    </button>
                </form>
            </div>

            @if ($order)
                <div class="bg-[#FEF9F1] rounded-2xl sm:rounded-3xl p-4 sm:p-6 md:p-8 shadow-xl text-[#013049] space-y-4 sm:space-y-6">
                    <div class="flex flex-wrap items-start justify-between gap-2.5 sm:gap-3 border-b-2 border-[#013049]/10 pb-3 sm:pb-4">
                        <div>
                            <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Kode Pesanan</div>
                            <h2 class="text-lg sm:text-2xl font-black tracking-wide">{{ $order->order_code }}</h2>
                            <div class="text-[11px] sm:text-xs font-semibold text-[#013049]/70 mt-0.5 sm:mt-1">Atas nama: {{ $order->buyer_name }}</div>
                        </div>
                        <div class="flex flex-wrap gap-1.5 sm:gap-2">
                            <span class="px-2.5 py-1 sm:px-3.5 sm:py-1.5 rounded-full bg-[#013049] text-[#FEF9F1] text-[11px] sm:text-xs font-extrabold">
                                {{ $order->status->label() }}
                            </span>
                            <span class="px-2.5 py-1 sm:px-3.5 sm:py-1.5 rounded-full bg-[#910E19] text-[#FEF9F1] text-[11px] sm:text-xs font-extrabold">
                                {{ $order->payment_status->label() }} ({{ $order->paymentMethodLabel() }})
                            </span>
                        </div>
                    </div>

                    @if ($order->delivery_method === 'pickup')
                        <div class="rounded-xl sm:rounded-2xl bg-white border border-[#013049]/15 p-3 sm:p-4 text-xs sm:text-sm">
                            <div class="font-extrabold text-[#013049]">Ambil Sendiri</div>
                            <p class="text-[#013049]/80 mt-1">
                                Jadwal: <strong>{{ $order->batch?->pickup_schedule ?: 'Akan diumumkan via WhatsApp' }}</strong>
                                | Lokasi: <strong>{{ $order->batch?->pickup_location ?: 'Sekretariat HIMATIF UNEJ' }}</strong>
                            </p>
                        </div>
                    @else
                        <div class="rounded-xl sm:rounded-2xl bg-white border border-[#013049]/15 p-3 sm:p-4 text-xs sm:text-sm space-y-1">
                            <div class="font-extrabold text-[#013049]">Pengiriman Ekspedisi</div>
                            <p class="text-[#013049]/80">Tujuan: {{ $order->fullShippingAddress() }}</p>
                            <p class="text-[#013049]/80">
                                Ongkos Kirim:
                                @if ((float) $order->shipping_cost > 0)
                                    <strong>{{ $order->formatted_shipping_cost }}</strong>
                                @else
                                    <strong>Dibahas &amp; dikonfirmasi via WhatsApp admin</strong>
                                @endif
                            </p>
                            <p class="text-[#013049]/80">
                                No. Resi:
                                <strong>{{ $order->tracking_number ?: 'Belum dikirim / menunggu input resi' }}</strong>
                                @if ($order->courier_preference) ({{ $order->courier_preference }}) @endif
                            </p>
                        </div>
                    @endif

                    <div>
                        <h3 class="text-xs sm:text-sm font-black uppercase tracking-wide mb-2">Rincian Pesanan</h3>
                        <div class="divide-y divide-[#013049]/10 text-xs sm:text-sm">
                            @foreach ($order->items as $item)
                                <div class="py-2 sm:py-2.5 flex justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="font-extrabold">{{ $item->product_name }}</span>
                                        @if ($item->variant)
                                            <span class="text-[11px] sm:text-xs text-[#013049]/70">({{ $item->variant }})</span>
                                        @endif
                                        <span class="text-[11px] sm:text-xs text-[#013049]/70">x{{ $item->quantity }}</span>
                                    </div>
                                    <span class="font-black text-[#910E19] whitespace-nowrap">{{ $item->formatted_subtotal }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="border-t-2 border-[#013049]/15 pt-2.5 sm:pt-3 mt-1.5 sm:mt-2 space-y-1 text-xs sm:text-sm">
                            <div class="flex justify-between font-bold text-[#013049]/75">
                                <span>Subtotal</span>
                                <span>{{ $order->formatted_subtotal }}</span>
                            </div>
                            @if ((float) $order->discount_amount > 0)
                                <div class="flex justify-between font-bold text-emerald-700">
                                    <span>Diskon Promo {{ $order->promo_code ? '(' . $order->promo_code . ')' : '' }}</span>
                                    <span>- {{ $order->formatted_discount_amount }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between font-bold text-[#013049]/75">
                                <span>Ongkos Kirim</span>
                                @if ($order->delivery_method === 'shipping' && (float) $order->shipping_cost <= 0)
                                    <span>Dibahas via WA</span>
                                @elseif ($order->delivery_method === 'pickup')
                                    <span>Gratis</span>
                                @else
                                    <span>{{ $order->formatted_shipping_cost }}</span>
                                @endif
                            </div>
                            <div class="flex justify-between text-base sm:text-lg font-black text-[#910E19] pt-1">
                                <span>{{ $order->delivery_method === 'shipping' && (float) $order->shipping_cost <= 0 ? 'Total Bayar Produk' : 'Total' }}</span>
                                <span>{{ $order->formatted_total_amount }}</span>
                            </div>
                        </div>
                    </div>

                    @if ($order->status !== \App\Enums\IthingsOrderStatus::Cancelled)
                        @if ($order->payment_status === \App\Enums\IthingsPaymentStatus::Paid)
                            <div class="rounded-xl sm:rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 sm:p-4 text-[11px] sm:text-xs font-bold text-emerald-800 space-y-1">
                                <div>Pembayaran Lunas ({{ $order->paymentMethodLabel() }})</div>
                                @if ($order->payment_proof_path)
                                    <div class="font-semibold text-emerald-700">
                                        Bukti pembayaran telah diverifikasi (diunggah pada {{ $order->payment_proof_uploaded_at?->format('d M Y, H:i') }} WIB).
                                    </div>
                                @else
                                    <div class="font-semibold text-emerald-700">
                                        Pembayaran Anda telah dikonfirmasi Lunas oleh admin.
                                    </div>
                                @endif
                                @if ($order->delivery_method === 'shipping' && (float) $order->shipping_cost <= 0 && ! in_array($order->status, [\App\Enums\IthingsOrderStatus::Shipped, \App\Enums\IthingsOrderStatus::Completed], true))
                                    <div class="font-semibold text-emerald-700">
                                        Jika ongkos kirim ekspedisi belum disepakati, silakan koordinasi melalui WhatsApp admin di bawah.
                                    </div>
                                @endif
                            </div>
                        @elseif ($order->payment_method === 'cash')
                            <div class="rounded-xl sm:rounded-2xl bg-white border border-[#013049]/15 p-3.5 sm:p-5">
                                <h3 class="text-xs sm:text-sm font-black text-[#013049]">Pembayaran Tunai</h3>
                                <p class="text-[11px] sm:text-xs text-[#013049]/75 mt-1 leading-relaxed">
                                    Pembayaran sebesar <strong>{{ $order->formatted_total_amount }}</strong> dilakukan secara tunai langsung ke penjual sesuai kesepakatan via WhatsApp.
                                </p>
                            </div>
                        @elseif ($order->payment_proof_path)
                            <div class="rounded-xl sm:rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 sm:p-4 text-[11px] sm:text-xs font-bold text-emerald-800 space-y-1">
                                <div>Bukti pembayaran produk sudah diterima pada {{ $order->payment_proof_uploaded_at?->format('d M Y, H:i') }} WIB (menunggu verifikasi admin).</div>
                                @if ($order->delivery_method === 'shipping' && (float) $order->shipping_cost <= 0)
                                    <div class="font-semibold text-emerald-700">Untuk konfirmasi biaya ongkos kirim ekspedisi, silakan lanjutkan melalui tombol WhatsApp di bawah.</div>
                                @endif
                            </div>
                        @else
                            <div class="rounded-xl sm:rounded-2xl bg-white border border-[#013049]/15 p-3.5 sm:p-5 space-y-3">
                                <div>
                                    <h3 class="text-xs sm:text-sm font-black text-[#013049]">Unggah Bukti Pembayaran ({{ $order->paymentMethodLabel() }})</h3>
                                    <p class="text-[11px] sm:text-xs text-[#013049]/75 mt-1 leading-relaxed">
                                        @if ($order->delivery_method === 'shipping')
                                            Belum ada bukti pembayaran yang tercatat. Unggah bukti transfer produk di bawah ini (maks. 3 MB, JPG/PNG/WebP), lalu konfirmasi ongkos kirim dengan admin via WhatsApp.
                                        @else
                                            Belum ada bukti pembayaran yang tercatat. Unggah bukti transfer Anda di bawah ini (maks. 3 MB, JPG/PNG/WebP) atau kirim ke admin via WhatsApp.
                                        @endif
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('frontpage.ithings.track.payment-proof', $order->order_code) }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                                    @csrf
                                    <input type="hidden" name="wa_last4" value="{{ $waLast4 ?? '' }}">
                                    <input type="hidden" name="redirect_to" value="track">
                                    <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required
                                        class="flex-1 text-xs font-semibold text-[#013049] file:mr-3 file:rounded-full file:border-0 file:bg-[#013049] file:px-3.5 file:py-2 file:text-xs file:font-extrabold file:text-[#FEF9F1] hover:file:bg-[#02314A] cursor-pointer">
                                    <button type="submit"
                                        class="rounded-full bg-[#910E19] hover:bg-[#760b14] text-[#FEF9F1] font-extrabold px-5 py-2.5 text-xs sm:text-sm transition cursor-pointer shrink-0">
                                        Unggah Bukti
                                    </button>
                                </form>
                            </div>
                        @endif
                    @endif

                    <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
                        <a href="{{ $waAdminUrl }}" target="_blank" rel="noopener noreferrer"
                            class="flex-1 text-center rounded-full bg-[#25d366] hover:bg-[#1fb858] text-white font-extrabold py-2.5 sm:py-3 text-xs sm:text-sm">
                            Hubungi Admin iThings di WhatsApp
                        </a>
                        <a href="{{ route('frontpage.ithings.index') }}"
                            class="flex-1 text-center rounded-full bg-[#013049] text-[#FEF9F1] font-extrabold py-2.5 sm:py-3 text-xs sm:text-sm">
                            Kembali ke Katalog
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-frontpage.layout>
