<x-dashboard.layout title="Pengaturan Toko iThings" header="Pengaturan Toko iThings">
    <x-dashboard.page-header
        eyebrow="Marketplace & Merchandise"
        title="Pengaturan Toko iThings"
        description="Atur status buka/tutup pemesanan, nomor WhatsApp narahubung, pengumuman toko, dan template pesan follow-up." />

    <div class="max-w-3xl dash-card p-6">
        <form method="POST" action="{{ route('dashboard.admin.ithings-settings.update') }}" class="space-y-5">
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
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Pengumuman Toko (Tampil di Katalog & Checkout)</label>
                <textarea name="store_notice" rows="2" class="dash-input w-full">{{ old('store_notice', $settings['store_notice']) }}</textarea>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-[#5F6368]">
                <div class="font-bold text-[#0B2538] mb-1">Placeholder Template WhatsApp:</div>
                <code>{nama}</code>, <code>{kode}</code>, <code>{rincian}</code>, <code>{subtotal}</code>,
                <code>{ongkir}</code>, <code>{total}</code>, <code>{info_pengiriman}</code>, <code>{info_ambil_atau_resi}</code>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Template WA Konfirmasi Pesanan</label>
                <textarea name="wa_template_confirm" rows="6" required class="dash-input w-full font-mono text-xs">{{ old('wa_template_confirm', $settings['wa_template_confirm']) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#102332] mb-1.5">Template WA Siap Diambil / Resi Pengiriman</label>
                <textarea name="wa_template_ready" rows="5" required class="dash-input w-full font-mono text-xs">{{ old('wa_template_ready', $settings['wa_template_ready']) }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="dash-btn dash-btn-primary">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</x-dashboard.layout>
