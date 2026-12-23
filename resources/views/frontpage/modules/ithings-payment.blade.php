<x-frontpage.layout title="Pembayaran - iThings" page-class="ithings-payment">
    @php
        $payload = $draft['payload'];
        $items = $draft['preview_items'] ?? [];
        $subtotal = (float) ($draft['subtotal'] ?? 0);
        $discount = (float) ($draft['discount_amount'] ?? 0);
        $total = (float) ($draft['total_amount'] ?? 0);
        $paymentMethod = $draft['payment_method'] ?? 'qris';
        $deliveryMethod = $payload['delivery_method'] ?? 'pickup';
        $formattedTotal = 'Rp ' . number_format($total, 0, ',', '.');
        $formattedSubtotal = 'Rp ' . number_format($subtotal, 0, ',', '.');
        $formattedDiscount = 'Rp ' . number_format($discount, 0, ',', '.');
    @endphp

    <div class="bg-[#FEF9F1] pt-20 pb-8 px-4 rounded-b-[32px] sm:pt-28 sm:pb-16 sm:px-5 md:rounded-b-[100px] text-center">
        <span class="inline-block bg-[#910E19] text-[#FEF9F1] px-4 py-1.5 sm:px-6 sm:py-2 rounded-full text-[11px] sm:text-sm font-extrabold tracking-widest uppercase">
            Pembayaran Pesanan
        </span>
        <h1 class="text-xl sm:text-3xl md:text-5xl font-black text-[#013049] mt-2.5 sm:mt-4">Selesaikan Pembayaran</h1>
        <p class="text-xs sm:text-sm md:text-base font-semibold text-[#013049]/80 max-w-2xl mx-auto mt-2 sm:mt-3">
            Periksa rincian pesanan Anda, selesaikan pembayaran, lalu klik tombol <strong>Pesan</strong> di bawah.
        </p>
    </div>

    <div class="bg-[#013049] py-6 px-3 sm:py-12 sm:px-5 min-h-[60vh]">
        <div class="max-w-3xl mx-auto bg-[#FEF9F1] rounded-2xl sm:rounded-3xl p-4 sm:p-6 md:p-10 shadow-2xl text-[#013049] space-y-5">
            @if ($errors->any())
                <div class="rounded-xl sm:rounded-2xl bg-[#910E19] text-[#FEF9F1] px-4 py-3 text-xs sm:text-sm font-bold shadow">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Buyer & Method Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3 text-xs sm:text-sm">
                <div class="rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Pembeli</div>
                    <div class="font-black text-[#013049] mt-1 truncate">{{ $payload['buyer_name'] }}</div>
                </div>
                <div class="rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Metode Penerimaan</div>
                    <div class="font-black text-[#013049] mt-1">{{ $deliveryMethod === 'shipping' ? 'Kirim Ekspedisi' : 'Ambil Sendiri' }}</div>
                </div>
                <div class="rounded-xl sm:rounded-2xl bg-white p-3 sm:p-4 border border-[#013049]/10">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Metode Pembayaran</div>
                    <div class="font-black text-[#910E19] mt-1">{{ $paymentMethod === 'cash' ? 'Tunai' : 'QRIS' }}</div>
                </div>
            </div>

            @if ($deliveryMethod === 'shipping')
                @php
                    $previewAddress = implode(', ', array_filter([
                        $payload['shipping_address'] ?? null,
                        ! empty($payload['shipping_village']) ? 'Kel. '.$payload['shipping_village'] : null,
                        ! empty($payload['shipping_district']) ? 'Kec. '.$payload['shipping_district'] : null,
                        $payload['shipping_city'] ?? null,
                        $payload['shipping_province'] ?? null,
                        ! empty($payload['shipping_postal_code']) ? 'Kode Pos '.$payload['shipping_postal_code'] : null,
                    ]));
                @endphp
                <div class="rounded-xl sm:rounded-2xl bg-white p-3.5 sm:p-4 border border-[#013049]/10 text-xs sm:text-sm space-y-1">
                    <div class="text-[10px] sm:text-xs font-bold uppercase text-[#013049]/60">Alamat Pengiriman</div>
                    <div class="font-bold text-[#013049] leading-relaxed">{{ $previewAddress }}</div>
                    @if (! empty($payload['shipping_landmark']))
                        <div class="text-[11px] text-[#013049]/75">Patokan: {{ $payload['shipping_landmark'] }}</div>
                    @endif
                </div>
            @endif

            <!-- Items Summary -->
            <div class="rounded-xl sm:rounded-2xl bg-white border border-[#013049]/15 p-3.5 sm:p-5">
                <h2 class="text-sm sm:text-base font-black border-b border-[#013049]/10 pb-2">Rincian Item</h2>
                <div class="divide-y divide-[#013049]/10 text-xs sm:text-sm mt-1">
                    @foreach ($items as $item)
                        <div class="py-2.5 flex justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-extrabold">{{ $item['product_name'] }}</div>
                                <div class="text-[11px] sm:text-xs text-[#013049]/70">
                                    @if (! empty($item['variant'])) {{ $item['variant'] }} | @endif
                                    {{ $item['quantity'] }} pcs
                                </div>
                            </div>
                            <div class="font-black text-[#910E19] whitespace-nowrap">
                                Rp {{ number_format((float) $item['subtotal'], 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="pt-3 mt-1 border-t border-[#013049]/15 space-y-1 text-xs sm:text-sm">
                    <div class="flex justify-between font-bold text-[#013049]/75">
                        <span>Subtotal</span>
                        <span>{{ $formattedSubtotal }}</span>
                    </div>
                    @if ($discount > 0)
                        <div class="flex justify-between font-bold text-emerald-700">
                            <span>Diskon Promo {{ ! empty($payload['promo_code']) ? '(' . $payload['promo_code'] . ')' : '' }}</span>
                            <span>- {{ $formattedDiscount }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center text-sm sm:text-base font-black pt-1">
                        <span>Total Tagihan</span>
                        <span class="text-[#910E19] text-lg sm:text-xl">{{ $formattedTotal }}</span>
                    </div>
                </div>
            </div>

            <!-- Payment Form (Submitted when clicking "Pesan") -->
            <form id="ithings-place-order-form" method="POST" action="{{ route('frontpage.ithings.payment.place') }}" enctype="multipart/form-data"
                x-data="{
                    submitting: false,
                    proofName: '',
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

                            // Navy outer background
                            ctx.fillStyle = '#013049';
                            ctx.fillRect(0, 0, W, H);

                            // Cream inner card
                            const pad = 40;
                            const cardX = pad, cardY = pad, cardW = W - pad * 2, cardH = H - pad * 2;
                            ctx.fillStyle = '#FEF9F1';
                            ctx.beginPath();
                            ctx.roundRect(cardX, cardY, cardW, cardH, 36);
                            ctx.fill();

                            // Crimson header pill
                            ctx.fillStyle = '#910E19';
                            ctx.beginPath();
                            ctx.roundRect(W / 2 - 190, 82, 380, 54, 27);
                            ctx.fill();

                            ctx.fillStyle = '#FEF9F1';
                            ctx.font = 'bold 24px Nunito, sans-serif';
                            ctx.textAlign = 'center';
                            ctx.fillText('iTHINGS - HIMATIF UNEJ', W / 2, 118);

                            // Title & Total
                            ctx.fillStyle = '#013049';
                            ctx.font = 'bold 34px Nunito, sans-serif';
                            ctx.fillText('Pembayaran QRIS Resmi', W / 2, 186);

                            ctx.fillStyle = '#910E19';
                            ctx.font = 'bold 40px Nunito, sans-serif';
                            ctx.fillText('Total: {{ $formattedTotal }}', W / 2, 238);

                            // White QR frame
                            const qrBoxSize = 520;
                            const qrBoxX = (W - qrBoxSize) / 2;
                            const qrBoxY = 274;
                            ctx.fillStyle = '#FFFFFF';
                            ctx.beginPath();
                            ctx.roundRect(qrBoxX, qrBoxY, qrBoxSize, qrBoxSize, 24);
                            ctx.fill();
                            ctx.strokeStyle = 'rgba(1, 48, 73, 0.15)';
                            ctx.lineWidth = 3;
                            ctx.stroke();

                            // Draw QRIS image keeping aspect ratio
                            const innerPad = 24;
                            const maxW = qrBoxSize - innerPad * 2;
                            const scale = Math.min(maxW / img.width, maxW / img.height);
                            const drawW = img.width * scale;
                            const drawH = img.height * scale;
                            ctx.drawImage(img, qrBoxX + (qrBoxSize - drawW) / 2, qrBoxY + (qrBoxSize - drawH) / 2, drawW, drawH);

                            // Scan instructions box
                            const infoX = 88, infoY = 830, infoW = W - 176, infoH = 290;
                            ctx.fillStyle = '#FFFFFF';
                            ctx.beginPath();
                            ctx.roundRect(infoX, infoY, infoW, infoH, 22);
                            ctx.fill();
                            ctx.stroke();

                            ctx.textAlign = 'left';
                            ctx.fillStyle = '#013049';
                            ctx.font = 'bold 24px Nunito, sans-serif';
                            ctx.fillText('Cara Scan QRIS dari Galeri:', infoX + 28, infoY + 46);

                            ctx.fillStyle = '#334155';
                            ctx.font = '600 20px Nunito, sans-serif';
                            const steps = [
                                '1. Buka aplikasi m-Banking atau e-Wallet (GoPay, OVO, DANA, ShopeePay).',
                                '2. Pilih menu Scan QR / QRIS, lalu pilih gambar QRIS ini dari galeri.',
                                '3. Pastikan nama penerima IThings HIMATIF & nominal sesuai ({{ $formattedTotal }}).',
                                '4. Simpan bukti transfer, lalu unggah di halaman pembayaran website.'
                            ];
                            steps.forEach((line, idx) => {
                                ctx.fillText(line, infoX + 28, infoY + 92 + idx * 44, infoW - 56);
                            });

                            const url = canvas.toDataURL('image/png');
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = 'QRIS-HIMATIF-iThings.png';
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                        } catch (e) {
                            const fallback = document.createElement('a');
                            fallback.href = '{{ asset('storage/' . ($storeSettings['qris_image'] ?? '')) }}';
                            fallback.download = 'QRIS-HIMATIF-iThings.png';
                            fallback.click();
                        } finally {
                            this.downloadingQris = false;
                        }
                    }
                }"
                @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;">
                @csrf

                @if ($deliveryMethod === 'pickup' && $paymentMethod === 'cash')
                    <div class="rounded-xl sm:rounded-2xl bg-white border-2 border-[#013049]/15 p-3.5 sm:p-5 space-y-2">
                        <div class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#910E19]">Pembayaran Tunai (Cash)</div>
                        <h2 class="text-sm sm:text-lg font-black text-[#013049]">Bayar Langsung ke Penjual</h2>
                        <p class="text-xs sm:text-sm font-semibold text-[#013049]/80 leading-relaxed">
                            Siapkan uang tunai sebesar <strong>{{ $formattedTotal }}</strong>. Setelah klik tombol <strong>Pesan</strong> di bawah, Anda akan diarahkan untuk mengirim konfirmasi pesanan melalui WhatsApp.
                        </p>
                    </div>
                @elseif ($paymentMethod === 'qris' && ! empty($storeSettings['qris_image']))
                    <div class="rounded-xl sm:rounded-2xl bg-white border-2 border-[#013049]/15 p-3.5 sm:p-5 space-y-3 sm:space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#013049]/10 pb-2.5">
                            <div>
                                <div class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#910E19]">Pembayaran QRIS</div>
                                <h2 class="text-sm sm:text-lg font-black text-[#013049] mt-0.5">Scan atau Unduh QRIS &amp; Unggah Bukti Bayar</h2>
                            </div>
                            <span class="text-base sm:text-lg font-black text-[#910E19]">{{ $formattedTotal }}</span>
                        </div>

                        @if ($deliveryMethod === 'shipping')
                            <div class="rounded-xl bg-[#FEF9F1] border border-[#013049]/15 px-3.5 py-2.5 text-xs font-semibold text-[#013049]/85 leading-relaxed">
                                <strong>Pengiriman Ekspedisi:</strong> Silakan bayar total harga produk sebesar <strong>{{ $formattedTotal }}</strong> melalui QRIS di bawah ini. Biaya ongkos kirim akan dibahas dan dikonfirmasi bersama admin melalui WhatsApp setelah Anda klik tombol <strong>Pesan</strong>.
                            </div>
                        @endif

                        <div class="flex flex-col sm:flex-row items-center gap-4 sm:gap-5">
                            <div class="w-44 sm:w-52 space-y-2 shrink-0 text-center">
                                <div class="bg-[#FEF9F1] p-2 sm:p-2.5 rounded-xl sm:rounded-2xl border border-[#013049]/15">
                                    <img src="{{ asset('storage/' . $storeSettings['qris_image']) }}" alt="QRIS Resmi HIMATIF" class="w-full h-auto rounded-lg sm:rounded-xl object-contain">
                                </div>
                                <button type="button" @click="downloadBrandedQris()" :disabled="downloadingQris"
                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-full border border-[#013049]/25 bg-[#FEF9F1] hover:bg-[#013049] text-[#013049] hover:text-[#FEF9F1] px-3 py-1.5 text-[11px] font-extrabold transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" />
                                    </svg>
                                    <span x-text="downloadingQris ? 'Menyiapkan...' : 'Unduh QRIS'"></span>
                                </button>
                            </div>
                            <div class="flex-1 w-full space-y-2.5 text-xs sm:text-sm text-[#013049]/85">
                                <p class="font-semibold leading-relaxed">
                                    {{ $storeSettings['payment_instruction'] ?? 'Pindai atau unduh kode QRIS resmi iThings HIMATIF di samping, bayar sesuai nominal total pesanan, lalu unggah bukti transfer pada kolom di bawah ini sebelum menekan tombol Pesan agar pembayaran dapat segera kami verifikasi.' }}
                                </p>
                                <div>
                                    <label class="block text-[11px] font-extrabold uppercase tracking-wide text-[#013049]/75 mb-1">
                                        Unggah Bukti Pembayaran (JPG/PNG/WebP)
                                    </label>
                                    <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp"
                                        @change="proofName = $event.target.files[0]?.name || ''"
                                        class="block w-full rounded-xl border border-[#013049]/20 bg-[#FEF9F1] px-2.5 py-1.5 sm:px-3 sm:py-2 text-[11px] sm:text-xs font-semibold text-[#013049] file:mr-2.5 sm:file:mr-3 file:rounded-full file:border-0 file:bg-[#013049] file:px-3 sm:file:px-3.5 file:py-1 sm:file:py-1.5 file:text-[11px] sm:file:text-xs file:font-bold file:text-[#FEF9F1] cursor-pointer">
                                    <p class="text-[11px] text-[#013049]/65 mt-1">
                                        Bisa diunggah sekarang atau menyusul lewat halaman Lacak Pesanan.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="rounded-xl sm:rounded-2xl bg-white border-2 border-[#013049]/15 p-3.5 sm:p-5 space-y-2">
                        <div class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#910E19]">Konfirmasi Pembayaran</div>
                        <p class="text-xs sm:text-sm font-semibold text-[#013049]/80 leading-relaxed">
                            Klik tombol <strong>Pesan</strong> di bawah untuk mencatat pesanan Anda, lalu hubungi admin melalui WhatsApp untuk konfirmasi pembayaran dan ongkos kirim.
                        </p>
                    </div>
                @endif

                <!-- Bottom Action Buttons: ONLY Pesan & Batalkan Pesanan -->
                <div class="pt-2 flex flex-col sm:flex-row gap-2.5 sm:gap-3">
                    <button type="submit" :disabled="submitting"
                        class="flex-1 rounded-full bg-[#910E19] hover:bg-[#740a13] disabled:opacity-60 text-[#FEF9F1] font-extrabold py-3 sm:py-3.5 px-6 text-xs sm:text-sm shadow-lg transition cursor-pointer">
                        <span x-text="submitting ? 'Memproses Pesanan...' : 'Pesan'"></span>
                    </button>
                    <button type="button"
                        onclick="window.ithingsConfirmSubmit(document.getElementById('ithings-cancel-draft-form'), {
                            title: 'Batalkan Pemesanan Ini?',
                            message: 'Data pesanan Anda belum dicatat ke sistem dan tidak akan diproses. Anda dapat kembali ke katalog untuk memilih produk atau mengubah pesanan kapan saja.',
                            confirmText: 'Ya, Batalkan Pesanan',
                            cancelText: 'Kembali Bayar',
                            tone: 'danger'
                        })"
                        class="sm:w-auto rounded-full border-2 border-[#910E19] bg-white hover:bg-[#910E19] text-[#910E19] hover:text-[#FEF9F1] font-extrabold py-2.5 sm:py-3.5 px-6 text-xs sm:text-sm transition cursor-pointer">
                        Batalkan Pesanan
                    </button>
                </div>
            </form>

            <form id="ithings-cancel-draft-form" method="POST" action="{{ route('frontpage.ithings.payment.cancel') }}" class="hidden">
                @csrf
            </form>
        </div>
    </div>

    @include('frontpage.modules._ithings-modal')
</x-frontpage.layout>
