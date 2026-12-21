<x-frontpage.layout title="Lacak Pesanan - iThings" page-class="ithings-track">
    <div class="bg-[#FEF9F1] pt-28 pb-16 px-5 rounded-b-[64px] md:rounded-b-[100px] text-center">
        <span class="inline-block bg-[#910E19] text-[#FEF9F1] px-6 py-2 rounded-full text-sm font-extrabold tracking-widest uppercase">
            Lacak Pesanan
        </span>
        <h1 class="text-3xl md:text-5xl font-black text-[#013049] mt-4">Status Pesanan iThings</h1>
        <p class="text-sm md:text-base font-semibold text-[#013049]/80 max-w-xl mx-auto mt-3">
            Masukkan Kode Pesanan dan 4 digit terakhir nomor WhatsApp Anda untuk melihat progres pesanan, jadwal pengambilan serentak, atau mengunggah bukti bayar.
        </p>
    </div>

    <div class="bg-[#013049] py-12 px-5 min-h-[60vh]">
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="bg-[#FEF9F1] rounded-3xl p-6 md:p-8 shadow-xl text-[#013049]">
                @if (session('info'))
                    <div class="mb-4 rounded-xl bg-amber-100 border border-amber-300 text-amber-900 px-4 py-3 text-sm font-semibold">
                        {{ session('info') }}
                    </div>
                @endif
                @if (session('success'))
                    <div class="mb-4 rounded-xl bg-emerald-100 border border-emerald-300 text-emerald-900 px-4 py-3 text-sm font-semibold">
                        {{ session('success') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-xl bg-[#910E19] text-[#FEF9F1] px-4 py-3 text-sm font-semibold">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('frontpage.ithings.track.lookup') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">Kode Pesanan</label>
                        <input type="text" name="order_code" value="{{ old('order_code', $orderCode) }}" required
                            placeholder="ITH-261221-XXXX"
                            class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-bold uppercase focus:border-[#910E19] focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold uppercase tracking-wide mb-1">4 Digit Terakhir WA</label>
                        <input type="text" name="wa_last4" value="{{ old('wa_last4') }}" required maxlength="4" inputmode="numeric" pattern="\d{4}"
                            placeholder="Contoh: 7890"
                            class="w-full rounded-xl border-2 border-[#013049]/20 bg-white px-4 py-2.5 text-sm font-bold focus:border-[#910E19] focus:outline-none">
                    </div>
                    <button type="submit"
                        class="rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] font-extrabold py-3 px-6 text-sm cursor-pointer">
                        Cek Status
                    </button>
                </form>
            </div>

            @if ($order)
                <div class="bg-[#FEF9F1] rounded-3xl p-6 md:p-8 shadow-xl text-[#013049] space-y-6">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b-2 border-[#013049]/10 pb-4">
                        <div>
                            <div class="text-xs font-bold uppercase text-[#013049]/60">Kode Pesanan</div>
                            <h2 class="text-2xl font-black tracking-wide">{{ $order->order_code }}</h2>
                            <div class="text-xs font-semibold text-[#013049]/70 mt-1">Atas nama: {{ $order->buyer_name }}</div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="px-3.5 py-1.5 rounded-full bg-[#013049] text-[#FEF9F1] text-xs font-extrabold">
                                {{ $order->status->label() }}
                            </span>
                            <span class="px-3.5 py-1.5 rounded-full bg-[#910E19] text-[#FEF9F1] text-xs font-extrabold">
                                Bayar: {{ $order->payment_status->label() }}
                            </span>
                        </div>
                    </div>

                    @if ($order->delivery_method === 'pickup')
                        <div class="rounded-2xl bg-white border border-[#013049]/15 p-4 text-sm">
                            <div class="font-extrabold text-[#013049]">Pengambilan Serentak di Sekretariat</div>
                            <p class="text-[#013049]/80 mt-1">
                                Jadwal: <strong>{{ $order->batch?->pickup_schedule ?: 'Akan diumumkan via WhatsApp' }}</strong>
                                | Lokasi: <strong>{{ $order->batch?->pickup_location ?: 'Sekretariat HIMATIF UNEJ' }}</strong>
                            </p>
                        </div>
                    @else
                        <div class="rounded-2xl bg-white border border-[#013049]/15 p-4 text-sm">
                            <div class="font-extrabold text-[#013049]">Pengiriman Ekspedisi</div>
                            <p class="text-[#013049]/80 mt-1">Tujuan: {{ $order->shipping_address }} - {{ $order->shipping_city }}</p>
                            <p class="text-[#013049]/80 mt-1">
                                No. Resi:
                                <strong>{{ $order->tracking_number ?: 'Belum dikirim / menunggu input resi' }}</strong>
                                @if ($order->courier_preference) ({{ $order->courier_preference }}) @endif
                            </p>
                        </div>
                    @endif

                    <div>
                        <h3 class="text-sm font-black uppercase tracking-wide mb-2">Rincian Pesanan</h3>
                        <div class="divide-y divide-[#013049]/10 text-sm">
                            @foreach ($order->items as $item)
                                <div class="py-2.5 flex justify-between gap-4">
                                    <div>
                                        <span class="font-extrabold">{{ $item->product_name }}</span>
                                        @if ($item->variant)
                                            <span class="text-xs text-[#013049]/70">({{ $item->variant }})</span>
                                        @endif
                                        <span class="text-xs text-[#013049]/70">x{{ $item->quantity }}</span>
                                    </div>
                                    <span class="font-black text-[#910E19]">{{ $item->formatted_subtotal }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="border-t-2 border-[#013049]/15 pt-3 mt-2 space-y-1 text-sm">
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
                                <span>{{ $order->formatted_shipping_cost }}</span>
                            </div>
                            <div class="flex justify-between text-lg font-black text-[#910E19] pt-1">
                                <span>Total</span>
                                <span>{{ $order->formatted_total_amount }}</span>
                            </div>
                        </div>
                    </div>

                    @if ($order->status !== \App\Enums\IthingsOrderStatus::Cancelled)
                        <div class="rounded-2xl bg-white border border-[#013049]/15 p-5">
                            <h3 class="text-sm font-black text-[#013049]">Upload Bukti Pembayaran (Opsional)</h3>
                            <p class="text-xs text-[#013049]/70 mt-1">
                                Setelah mendapat nominal akhir & rekening/QRIS dari admin via WhatsApp, Anda dapat mengunggah foto bukti transfer di sini agar terarsip rapi.
                            </p>
                            @if ($order->payment_proof_path)
                                <div class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-bold text-emerald-800">
                                    Bukti pembayaran sudah diterima pada {{ $order->payment_proof_uploaded_at?->format('d M Y, H:i') }} WIB. Anda dapat mengunggah ulang jika perlu mengganti foto.
                                </div>
                            @endif
                            <form method="POST" action="{{ route('frontpage.ithings.track.payment-proof', $order->order_code) }}" enctype="multipart/form-data" class="mt-4 flex flex-col sm:flex-row gap-3 items-start sm:items-center">
                                @csrf
                                <input type="hidden" name="wa_last4" value="{{ $order->whatsappLast4() }}">
                                <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required
                                    class="text-xs font-semibold text-[#013049] file:mr-3 file:rounded-full file:border-0 file:bg-[#013049] file:px-4 file:py-2 file:text-xs file:font-bold file:text-white">
                                <button type="submit" class="rounded-full bg-[#910E19] hover:bg-[#740a13] text-[#FEF9F1] px-5 py-2 text-xs font-extrabold cursor-pointer">
                                    Unggah Bukti
                                </button>
                            </form>
                        </div>
                    @endif

                    <div class="flex flex-col sm:flex-row gap-3">
                        <a href="{{ $waAdminUrl }}" target="_blank" rel="noopener noreferrer"
                            class="flex-1 text-center rounded-full bg-[#25d366] hover:bg-[#1fb858] text-white font-extrabold py-3 text-sm">
                            Hubungi Admin iThings di WhatsApp
                        </a>
                        <a href="{{ route('frontpage.ithings.index') }}"
                            class="flex-1 text-center rounded-full bg-[#013049] text-[#FEF9F1] font-extrabold py-3 text-sm">
                            Kembali ke Katalog
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-frontpage.layout>
