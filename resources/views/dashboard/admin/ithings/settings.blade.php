<x-dashboard.layout title="Pengaturan Toko iThings" header="Pengaturan Toko iThings">
    <x-dashboard.page-header
        eyebrow="Marketplace & Merchandise"
        title="Pengaturan Toko iThings"
        help="ithings-settings"
        description="Atur status buka/tutup pemesanan, nomor WhatsApp narahubung, pengumuman toko, dan template pesan follow-up." />

    <div class="max-w-3xl dash-card p-6">
        <form method="POST" action="{{ route('dashboard.admin.ithings-settings.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <label class="flex items-start gap-3 p-4 rounded-xl bg-[#FAF5EB] border border-[#DDD4C0] cursor-pointer">
                <input type="checkbox" name="is_open" value="1" {{ old('is_open', $settings['is_open']) ? 'checked' : '' }}
                    class="mt-0.5 rounded border-slate-300 text-[#8C2518]">
                <div>
                    <div class="text-sm font-bold text-[#0B2538]">Pemesanan Toko Dibuka</div>
                    <div class="text-xs text-[#5F6368]">Jika dinonaktifkan, pengunjung tetap dapat melihat katalog tetapi tidak dapat mengirim pesanan baru.</div>
                </div>
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Nomor WhatsApp Admin / CP</label>
                    <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}"
                        placeholder="089503739107 atau 6289503739107" required class="dash-input w-full">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Nama Narahubung</label>
                    <input type="text" name="cp_name" value="{{ old('cp_name', $settings['cp_name']) }}" required class="dash-input w-full">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Pengumuman Toko (Tampil di Katalog &amp; Checkout)</label>
                <textarea name="store_notice" rows="2" class="dash-input w-full">{{ old('store_notice', $settings['store_notice']) }}</textarea>
            </div>

            <div class="p-4 rounded-2xl bg-[#FAF5EB] border border-[#DDD4C0] space-y-3">
                <div>
                    <div class="text-sm font-bold text-[#0B2538]">Pembayaran QRIS Resmi iThings HIMATIF (Opsional)</div>
                    <p class="text-xs text-[#5F6368] mt-0.5">
                        Jika foto QRIS diunggah, pembeli metode <strong>Ambil Sendiri (QRIS)</strong> maupun <strong>Kirim Ekspedisi</strong> dapat langsung memindai/mengunduh QRIS dan mengunggah bukti pembayaran di halaman pembayaran sebelum pesanan dicatat. Khusus <strong>Kirim Ekspedisi</strong>, ongkos kirim dibahas terpisah via WhatsApp.
                    </p>
                </div>

                @if (! empty($settings['qris_image']))
                    <div class="flex flex-wrap items-center gap-4">
                        <img src="{{ asset('storage/' . $settings['qris_image']) }}" alt="QRIS HIMATIF"
                            class="w-36 h-auto rounded-xl border border-[#DDD4C0] bg-white p-2 object-contain">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#8C2518] cursor-pointer">
                            <input type="checkbox" name="remove_qris_image" value="1" class="rounded border-slate-300 text-[#8C2518]">
                            Hapus foto QRIS saat ini
                        </label>
                    </div>
                @endif

                <x-dashboard.file-input name="qris_image" accept="image/jpeg,image/png,image/webp" button-label="Unggah Foto QRIS" hint="JPG/PNG/WebP maks 4 MB (tetap tersimpan lintas periode)" />

                <div>
                    <label class="block text-xs font-bold text-[#102332] mb-1">Instruksi Pembayaran QRIS</label>
                    <textarea name="payment_instruction" rows="2" class="dash-input w-full text-xs">{{ old('payment_instruction', $settings['payment_instruction'] ?? '') }}</textarea>
                </div>

                <div class="pt-2 border-t border-[#DDD4C0]/70">
                    <label for="auto_cancel_unpaid_days" class="block text-xs font-bold text-[#102332] mb-1">
                        Batas Waktu Pembayaran QRIS Otomatis (Hari)
                    </label>
                    <div class="flex flex-wrap items-center gap-3">
                        <input id="auto_cancel_unpaid_days" type="number" name="auto_cancel_unpaid_days" min="0" max="30"
                            value="{{ old('auto_cancel_unpaid_days', $settings['auto_cancel_unpaid_days'] ?? 3) }}"
                            class="dash-input w-28 text-sm">
                        <span class="text-xs text-[#5F6368]">hari (isi <strong>0</strong> untuk menonaktifkan pembatalan otomatis)</span>
                    </div>
                    <p class="text-[11px] text-[#5F6368] mt-1.5 leading-relaxed">
                        Pesanan <strong>QRIS</strong> berstatus belum dibayar dan <strong>belum mengunggah bukti transfer</strong> akan menerima email pengingat sebelum tenggat, lalu otomatis dibatalkan dan dihapus dari sistem saat melewati batas hari ini (stok ready &amp; kuota promo otomatis dikembalikan). Pesanan <strong>Cash (COD)</strong> dikecualikan.
                    </p>
                </div>
            </div>

            <div x-data="{
                activeField: 'confirm',
                insertTag(tag) {
                    const el = this.activeField === 'ready' ? this.$refs.waReady : this.$refs.waConfirm;
                    if (!el) return;
                    const start = el.selectionStart ?? el.value.length;
                    const end = el.selectionEnd ?? el.value.length;
                    el.value = el.value.slice(0, start) + tag + el.value.slice(end);
                    el.focus();
                    el.setSelectionRange(start + tag.length, start + tag.length);
                }
            }" class="space-y-4">
                <div class="p-4 rounded-2xl bg-[#FAF8F4] border border-[#DDD4C0]/80 space-y-2.5">
                    <div>
                        <div class="text-xs font-extrabold text-[#0B2538]">Sisipkan Data Otomatis ke Template WA</div>
                        <p class="text-[11px] text-[#5F6368] mt-0.5">Klik kotak template di bawah terlebih dahulu, lalu klik tombol variabel yang ingin disisipkan (otomatis terisi data pembeli saat tombol WA diklik).</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ([
                            '{nama}' => 'Nama Pembeli',
                            '{kode}' => 'Kode Pesanan',
                            '{rincian}' => 'Rincian Produk',
                            '{subtotal}' => 'Subtotal',
                            '{ongkir}' => 'Ongkir',
                            '{total}' => 'Total Bayar',
                            '{info_pengiriman}' => 'Info Pengiriman',
                            '{info_ambil_atau_resi}' => 'Info Ambil / Resi',
                        ] as $tag => $tagLabel)
                            <button type="button" @click="insertTag('{{ $tag }}')"
                                class="inline-flex items-center gap-1 rounded-full bg-white hover:bg-[#0B2538] text-[#0B2538] hover:text-white border border-[#DDD4C0] px-2.5 py-1 text-[11px] font-bold transition cursor-pointer">
                                <span>+ {{ $tagLabel }}</span>
                                <span class="opacity-60 font-mono text-[10px]">{{ $tag }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Template WA Konfirmasi Pesanan</label>
                    <textarea x-ref="waConfirm" @focus="activeField = 'confirm'" name="wa_template_confirm" rows="6" required class="dash-input w-full text-sm leading-relaxed">{{ old('wa_template_confirm', $settings['wa_template_confirm']) }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#102332] mb-1.5">Template WA Siap Diambil / Resi Pengiriman</label>
                    <textarea x-ref="waReady" @focus="activeField = 'ready'" name="wa_template_ready" rows="5" required class="dash-input w-full text-sm leading-relaxed">{{ old('wa_template_ready', $settings['wa_template_ready']) }}</textarea>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="dash-btn dash-btn-primary">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</x-dashboard.layout>
