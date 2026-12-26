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
                @php
                    $isCancelled = $order->status === \App\Enums\IthingsOrderStatus::Cancelled;
                    $isPaid = $order->payment_status === \App\Enums\IthingsPaymentStatus::Paid;
                    $isDp = $order->payment_status === \App\Enums\IthingsPaymentStatus::Dp;
                    $stepLevel = match ($order->status) {
                        \App\Enums\IthingsOrderStatus::Pending => ($isPaid || $isDp || filled($order->payment_proof_path)) ? 2 : 1,
                        \App\Enums\IthingsOrderStatus::Confirmed => 2,
                        \App\Enums\IthingsOrderStatus::Processing => 3,
                        \App\Enums\IthingsOrderStatus::ReadyPickup, \App\Enums\IthingsOrderStatus::Shipped => 4,
                        \App\Enums\IthingsOrderStatus::Completed => 5,
                        \App\Enums\IthingsOrderStatus::Cancelled => 0,
                    };
                    $trackSteps = [
                        ['num' => 1, 'label' => 'Pesanan Masuk'],
                        ['num' => 2, 'label' => $isPaid ? 'Lunas' : ($isDp ? 'Sudah DP' : 'Pembayaran')],
                        ['num' => 3, 'label' => 'Diproses'],
                        ['num' => 4, 'label' => $order->delivery_method === 'pickup' ? 'Siap Diambil' : 'Dikirim'],
                        ['num' => 5, 'label' => 'Selesai'],
                    ];
                @endphp
                <div class="bg-[#FEF9F1] rounded-2xl sm:rounded-3xl p-4 sm:p-6 md:p-8 shadow-xl text-[#013049] space-y-4 sm:space-y-6">
                    <div class="flex flex-wrap items-start justify-between gap-2.5 sm:gap-3 border-b-2 border-[#013049]/10 pb-3 sm:pb-4">
                        <div>
                            <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Kode Pesanan</div>
                            <div class="flex flex-wrap items-center gap-2 mt-0.5" x-data="{ copied: false }">
                                <h2 class="text-lg sm:text-2xl font-black tracking-wide">{{ $order->order_code }}</h2>
                                <button type="button"
                                    @click="navigator.clipboard?.writeText('{{ $order->order_code }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="inline-flex items-center gap-1 rounded-full border border-[#013049]/20 bg-white hover:bg-[#013049] hover:text-[#FEF9F1] px-2.5 py-1 text-[10px] sm:text-[11px] font-extrabold text-[#013049] transition cursor-pointer">
                                    <span x-text="copied ? 'Tersalin!' : 'Salin Kode'"></span>
                                </button>
                            </div>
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

                    @if ($isCancelled)
                        <div class="rounded-xl sm:rounded-2xl bg-[#910E19]/10 border border-[#910E19]/25 p-3.5 sm:p-4 text-xs sm:text-sm font-bold text-[#910E19]">
                            Pesanan ini telah dibatalkan. Jika ada pertanyaan atau kesalahan pembatalan, silakan hubungi Admin iThings via WhatsApp di bawah.
                        </div>
                    @else
                        <!-- Visual Order Progress Stepper -->
                        <div class="rounded-xl sm:rounded-2xl bg-white border border-[#013049]/12 p-3.5 sm:p-4">
                            <div class="grid grid-cols-5 gap-1 sm:gap-2">
                                @foreach ($trackSteps as $step)
                                    @php
                                        $done = $stepLevel >= $step['num'];
                                        $current = $stepLevel === $step['num'];
                                    @endphp
                                    <div class="flex flex-col items-center text-center relative">
                                        @if (! $loop->first)
                                            <div class="hidden sm:block absolute top-3.5 right-1/2 w-full h-0.5 -z-0 {{ $done ? 'bg-[#910E19]' : 'bg-[#013049]/15' }}"></div>
                                        @endif
                                        <div class="relative z-10 w-6 h-6 sm:w-7 sm:h-7 rounded-full flex items-center justify-center text-[10px] sm:text-xs font-black transition
                                            {{ $done ? 'bg-[#910E19] text-[#FEF9F1] shadow-sm' : 'bg-[#013049]/10 text-[#013049]/50' }}
                                            {{ $current ? 'ring-3 ring-[#910E19]/25' : '' }}">
                                            @if ($done && $stepLevel > $step['num'])
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            @else
                                                {{ $step['num'] }}
                                            @endif
                                        </div>
                                        <span class="mt-1.5 text-[9px] sm:text-[11px] leading-tight font-extrabold {{ $done ? 'text-[#013049]' : 'text-[#013049]/45' }}">
                                            {{ $step['label'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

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
                            <div class="rounded-xl sm:rounded-2xl bg-white border border-[#013049]/15 p-3.5 sm:p-5 space-y-4"
                                x-data="{
                                    downloadingQris: false,
                                    async downloadBrandedQris() {
                                        if (this.downloadingQris) return;
                                        this.downloadingQris = true;
                                        try {
                                            const img = new Image();
                                            img.crossOrigin = 'anonymous';
                                            await new Promise((resolve, reject) => {
                                                img.onload = resolve;
                                                img.onerror = reject;
                                                img.src = '{{ asset('storage/' . ($storeSettings['qris_image'] ?? '')) }}';
                                            });

                                            const W = 900, H = 1220;
                                            const canvas = document.createElement('canvas');
                                            canvas.width = W;
                                            canvas.height = H;
                                            const ctx = canvas.getContext('2d');

                                            ctx.fillStyle = '#013049';
                                            ctx.fillRect(0, 0, W, H);

                                            const pad = 40;
                                            ctx.fillStyle = '#FEF9F1';
                                            ctx.beginPath();
                                            ctx.roundRect(pad, pad, W - pad * 2, H - pad * 2, 36);
                                            ctx.fill();

                                            ctx.fillStyle = '#910E19';
                                            ctx.beginPath();
                                            ctx.roundRect(W / 2 - 190, 78, 380, 52, 26);
                                            ctx.fill();

                                            ctx.fillStyle = '#FEF9F1';
                                            ctx.font = 'bold 23px Nunito, sans-serif';
                                            ctx.textAlign = 'center';
                                            ctx.fillText('iTHINGS - HIMATIF UNEJ', W / 2, 112);

                                            ctx.fillStyle = '#013049';
                                            ctx.font = 'bold 30px Nunito, sans-serif';
                                            ctx.fillText('Kode: {{ $order->order_code }}', W / 2, 174);

                                            ctx.fillStyle = '#910E19';
                                            ctx.font = 'bold 38px Nunito, sans-serif';
                                            ctx.fillText('Total: {{ $order->formatted_total_amount }}', W / 2, 226);

                                            const qrBoxSize = 520;
                                            const qrBoxX = (W - qrBoxSize) / 2;
                                            const qrBoxY = 264;
                                            ctx.fillStyle = '#FFFFFF';
                                            ctx.beginPath();
                                            ctx.roundRect(qrBoxX, qrBoxY, qrBoxSize, qrBoxSize, 24);
                                            ctx.fill();
                                            ctx.strokeStyle = 'rgba(1, 48, 73, 0.15)';
                                            ctx.lineWidth = 3;
                                            ctx.stroke();

                                            const innerPad = 24;
                                            const maxW = qrBoxSize - innerPad * 2;
                                            const scale = Math.min(maxW / img.width, maxW / img.height);
                                            const drawW = img.width * scale;
                                            const drawH = img.height * scale;
                                            ctx.drawImage(img, qrBoxX + (qrBoxSize - drawW) / 2, qrBoxY + (qrBoxSize - drawH) / 2, drawW, drawH);

                                            const infoX = 88, infoY = 824, infoW = W - 176, infoH = 290;
                                            ctx.fillStyle = '#FFFFFF';
                                            ctx.beginPath();
                                            ctx.roundRect(infoX, infoY, infoW, infoH, 22);
                                            ctx.fill();
                                            ctx.stroke();

                                            ctx.textAlign = 'left';
                                            ctx.fillStyle = '#013049';
                                            ctx.font = 'bold 24px Nunito, sans-serif';
                                            ctx.fillText('Cara Bayar QRIS:', infoX + 28, infoY + 46);

                                            ctx.fillStyle = '#334155';
                                            ctx.font = '600 20px Nunito, sans-serif';
                                            [
                                                '1. Buka m-Banking atau e-Wallet (GoPay, OVO, DANA, ShopeePay).',
                                                '2. Pilih Scan QR / QRIS lalu ambil gambar QRIS ini dari galeri.',
                                                '3. Pastikan nominal sesuai ({{ $order->formatted_total_amount }}).',
                                                '4. Simpan bukti bayar lalu unggah di halaman Lacak Pesanan.'
                                            ].forEach((line, idx) => {
                                                ctx.fillText(line, infoX + 28, infoY + 92 + idx * 44, infoW - 56);
                                            });

                                            const a = document.createElement('a');
                                            a.href = canvas.toDataURL('image/png');
                                            a.download = 'QRIS-{{ $order->order_code }}.png';
                                            document.body.appendChild(a);
                                            a.click();
                                            a.remove();
                                        } catch (e) {
                                            const fallback = document.createElement('a');
                                            fallback.href = '{{ asset('storage/' . ($storeSettings['qris_image'] ?? '')) }}';
                                            fallback.download = 'QRIS-{{ $order->order_code }}.png';
                                            fallback.click();
                                        } finally {
                                            this.downloadingQris = false;
                                        }
                                    }
                                }">

                                @if ($order->payment_method === 'qris' && ! empty($storeSettings['qris_image']))
                                    <div class="rounded-xl sm:rounded-2xl bg-[#FEF9F1] border border-[#013049]/15 p-3.5 sm:p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#013049]/10 pb-2">
                                            <div>
                                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#910E19]">Belum Melakukan Pembayaran?</div>
                                                <h3 class="text-xs sm:text-sm font-black text-[#013049] mt-0.5">Scan atau Unduh QRIS Resmi HIMATIF</h3>
                                            </div>
                                            <span class="text-sm sm:text-base font-black text-[#910E19]">{{ $order->formatted_total_amount }}</span>
                                        </div>

                                        <div class="flex flex-col sm:flex-row items-center gap-4">
                                            <div class="w-40 sm:w-44 space-y-2 shrink-0 text-center">
                                                <div class="bg-white p-2 rounded-xl border border-[#013049]/15">
                                                    <img src="{{ asset('storage/' . $storeSettings['qris_image']) }}" alt="QRIS Resmi HIMATIF" class="w-full h-auto rounded-lg object-contain">
                                                </div>
                                                <button type="button" @click="downloadBrandedQris()" :disabled="downloadingQris"
                                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-full border border-[#013049]/25 bg-white hover:bg-[#013049] text-[#013049] hover:text-[#FEF9F1] px-3 py-1.5 text-[11px] font-extrabold transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" />
                                                    </svg>
                                                    <span x-text="downloadingQris ? 'Menyiapkan...' : 'Unduh QRIS'"></span>
                                                </button>
                                            </div>
                                            <div class="flex-1 text-[11px] sm:text-xs text-[#013049]/80 space-y-1.5 leading-relaxed">
                                                <div class="font-extrabold text-[#013049]">Metode Pembayaran: {{ $order->paymentMethodLabel() }}</div>
                                                <p>1. Pindai QRIS di samping atau klik <strong>Unduh QRIS</strong> untuk scan lewat galeri m-Banking / e-Wallet.</p>
                                                <p>2. Transfer sesuai nominal tagihan <strong>{{ $order->formatted_total_amount }}</strong>.</p>
                                                <p>3. Setelah berhasil, unggah screenshot/foto bukti transfer di form bawah ini agar segera diverifikasi admin.</p>
                                            </div>
                                        </div>
                                    </div>
                                @endif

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
