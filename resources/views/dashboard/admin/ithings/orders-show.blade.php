<x-dashboard.layout :title="'Pesanan ' . $order->order_code" :header="'Detail Pesanan ' . $order->order_code">
    <x-dashboard.page-header
        eyebrow="Manajemen Pesanan iThings"
        :title="$order->order_code"
        :description="'Dipesan pada ' . ($order->created_at?->format('d M Y, H:i') ?? '-') . ' WIB'">
        <x-slot:actions>
            <a href="{{ $waConfirmUrl }}" target="_blank" rel="noopener noreferrer"
                class="dash-btn bg-emerald-600 hover:bg-emerald-700 text-white">
                WA Konfirmasi
            </a>
            <a href="{{ $waReadyUrl }}" target="_blank" rel="noopener noreferrer"
                class="dash-btn bg-[#0B2538] hover:bg-[#102332] text-white">
                WA Siap Diambil / Resi
            </a>
            <button type="button"
                x-data="{ copied: false, msg: @js($waReadyText) }"
                @click="navigator.clipboard?.writeText(msg); copied = true; setTimeout(() => copied = false, 2000)"
                class="dash-btn dash-btn-outline">
                <span x-text="copied ? 'Pesan WA Disalin' : 'Salin Pesan WA'"></span>
            </button>
            <a href="{{ route('dashboard.admin.ithings-orders.index') }}" class="dash-btn dash-btn-outline">
                Kembali
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <div class="dash-card p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#F2ECE0]">
                    <h2 class="text-base font-extrabold text-[#0B2538]">Informasi Pembeli & Pengiriman</h2>
                    <div class="flex items-center gap-2">
                        <span class="dash-badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                        <span class="dash-badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                    </div>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4 text-sm">
                    <div>
                        <dt class="text-xs font-semibold text-[#5F6368] uppercase">Nama Pembeli</dt>
                        <dd class="font-bold text-[#0B2538] mt-0.5">{{ $order->buyer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-[#5F6368] uppercase">Kategori</dt>
                        <dd class="font-semibold text-[#0B2538] mt-0.5">{{ $order->buyerTypeLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-[#5F6368] uppercase">Nomor WhatsApp</dt>
                        <dd class="font-semibold text-[#0B2538] mt-0.5">{{ $order->buyer_whatsapp }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-[#5F6368] uppercase">Email</dt>
                        <dd class="font-semibold text-[#0B2538] mt-0.5">{{ $order->buyer_email ?: '-' }}</dd>
                    </div>
                    @if ($order->buyer_type === 'ti')
                        <div>
                            <dt class="text-xs font-semibold text-[#5F6368] uppercase">NIM</dt>
                            <dd class="font-semibold text-[#0B2538] mt-0.5">{{ $order->buyer_nim ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-[#5F6368] uppercase">Angkatan</dt>
                            <dd class="font-semibold text-[#0B2538] mt-0.5">{{ $order->buyer_angkatan ?: '-' }}</dd>
                        </div>
                    @else
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold text-[#5F6368] uppercase">Instansi / Kota Asal</dt>
                            <dd class="font-semibold text-[#0B2538] mt-0.5">{{ $order->buyer_affiliation ?: '-' }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-semibold text-[#5F6368] uppercase">Metode Penerimaan</dt>
                        <dd class="font-bold text-[#0B2538] mt-0.5">{{ $order->deliveryMethodLabel() }}</dd>
                        @if ($order->delivery_method === 'shipping')
                            <dd class="text-xs text-[#5F6368] mt-1 space-y-1">
                                <div>{{ $order->fullShippingAddress() }}</div>
                                @if ($order->courier_preference)
                                    <div>Kurir pilihan: {{ $order->courier_preference }}</div>
                                @endif
                            </dd>
                        @elseif ($order->batch)
                            <dd class="text-xs text-[#5F6368] mt-1">
                                Batch: {{ $order->batch->name }}
                                @if ($order->batch->pickup_schedule) | Jadwal: {{ $order->batch->pickup_schedule }} @endif
                                @if ($order->batch->pickup_location) | Lokasi: {{ $order->batch->pickup_location }} @endif
                            </dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-[#5F6368] uppercase">Metode Pembayaran</dt>
                        <dd class="font-bold text-[#0B2538] mt-0.5">{{ $order->paymentMethodLabel() }}</dd>
                    </div>
                    @if ($order->buyer_notes)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold text-[#5F6368] uppercase">Catatan Pembeli</dt>
                            <dd class="text-[#0B2538] bg-[#FAF5EB] rounded-xl p-3 mt-1">{{ $order->buyer_notes }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="dash-card overflow-hidden">
                <div class="px-6 py-4 border-b border-[#F2ECE0]">
                    <h2 class="text-base font-extrabold text-[#0B2538]">Rincian Produk</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="dash-table">
                        <thead class="dash-thead">
                            <tr>
                                <th class="dash-th">Produk</th>
                                <th class="dash-th">Varian</th>
                                <th class="dash-th text-right">Harga</th>
                                <th class="dash-th text-right">Qty</th>
                                <th class="dash-th text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F2ECE0]">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="dash-td">
                                        <div class="font-bold text-[#0B2538]">{{ $item->product_name }}</div>
                                        @if ($item->item_notes)
                                            <div class="text-xs text-[#5F6368]">Catatan: {{ $item->item_notes }}</div>
                                        @endif
                                    </td>
                                    <td class="dash-td">{{ $item->variant ?: '-' }}</td>
                                    <td class="dash-td text-right">{{ $item->formatted_unit_price }}</td>
                                    <td class="dash-td text-right font-bold">{{ $item->quantity }}</td>
                                    <td class="dash-td text-right font-bold text-[#0B2538]">{{ $item->formatted_subtotal }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="bg-[#FAF5EB]/70 border-t border-[#F2ECE0] px-4 sm:px-6 py-3.5 space-y-2 text-xs sm:text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <span class="font-semibold text-[#5F6368]">Subtotal Produk</span>
                        <span class="font-bold text-[#0B2538] text-right whitespace-nowrap">{{ $order->formatted_subtotal }}</span>
                    </div>
                    @if ((float) $order->discount_amount > 0)
                        <div class="flex items-center justify-between gap-4 text-emerald-700">
                            <span class="font-semibold">Diskon Promo {{ $order->promo_code ? '(' . $order->promo_code . ')' : '' }}</span>
                            <span class="font-bold text-right whitespace-nowrap">- {{ $order->formatted_discount_amount }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-4">
                        <span class="font-semibold text-[#5F6368]">Ongkos Kirim</span>
                        <span class="font-bold text-[#0B2538] text-right whitespace-nowrap">
                            @if ($order->delivery_method === 'shipping' && (float) $order->shipping_cost <= 0)
                                <span class="text-amber-700">Belum diinput (via WA)</span>
                            @else
                                {{ $order->formatted_shipping_cost }}
                            @endif
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-4 pt-2 border-t border-[#DDD4C0]/70">
                        <span class="font-extrabold text-[#0B2538]">Total Akhir</span>
                        <span class="font-extrabold text-[#8C2518] text-sm sm:text-base text-right whitespace-nowrap">{{ $order->formatted_total_amount }}</span>
                    </div>
                </div>
            </div>

            @if ($order->payment_proof_path)
                <div class="dash-card p-6">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <div>
                            <h2 class="text-base font-extrabold text-[#0B2538]">Bukti Pembayaran (Privat)</h2>
                            <p class="text-xs text-[#5F6368]">
                                Diunggah pada {{ $order->payment_proof_uploaded_at?->format('d M Y, H:i') ?? '-' }} WIB
                            </p>
                        </div>
                        <a href="{{ route('dashboard.admin.ithings-orders.payment-proof', $order) }}" target="_blank" rel="noopener noreferrer"
                            class="dash-btn-sm dash-btn-outline">
                            Buka Penuh
                        </a>
                    </div>
                    <img src="{{ route('dashboard.admin.ithings-orders.payment-proof', $order) }}"
                        alt="Bukti pembayaran {{ $order->order_code }}"
                        class="max-h-96 rounded-xl border border-[#DDD4C0] object-contain bg-[#FAF5EB]">
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="dash-card p-6">
                <h2 class="text-base font-extrabold text-[#0B2538] mb-4">Perbarui Status Pesanan</h2>
                <form method="POST" action="{{ route('dashboard.admin.ithings-orders.update', $order) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Status Pesanan</label>
                        <select name="status" class="dash-input w-full">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" {{ $order->status === $status ? 'selected' : '' }}>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Status Pembayaran</label>
                        <select name="payment_status" class="dash-input w-full">
                            @foreach ($paymentStatuses as $payment)
                                <option value="{{ $payment->value }}" {{ $order->payment_status === $payment ? 'selected' : '' }}>
                                    {{ $payment->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Metode Pembayaran</label>
                        @php
                            $currentMethod = old('payment_method', $order->payment_method ?: 'qris');
                            $normalizedMethod = strtolower(trim((string) $currentMethod));
                        @endphp
                        <select name="payment_method" class="dash-input w-full">
                            <option value="qris" {{ $normalizedMethod === 'qris' ? 'selected' : '' }}>QRIS</option>
                            <option value="cash" {{ in_array($normalizedMethod, ['cash', 'tunai'], true) ? 'selected' : '' }}>Tunai</option>
                            @if (! in_array($normalizedMethod, ['qris', 'cash', 'tunai', ''], true))
                                <option value="{{ $currentMethod }}" selected>{{ $currentMethod }}</option>
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Ongkos Kirim (Rp)</label>
                        <input type="number" name="shipping_cost" min="0" step="1"
                            value="{{ old('shipping_cost', (int) $order->shipping_cost) }}" class="dash-input w-full">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Nomor Resi (Opsional)</label>
                        <input type="text" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}"
                            placeholder="Contoh: JP123456789" class="dash-input w-full">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Batch PO</label>
                        <select name="batch_id" class="dash-input w-full">
                            <option value="">Tanpa Batch</option>
                            @foreach ($batches as $batch)
                                <option value="{{ $batch->id }}" {{ old('batch_id', $order->batch_id) == $batch->id ? 'selected' : '' }}>
                                    {{ $batch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B2538] uppercase mb-1">Catatan Internal Admin</label>
                        <textarea name="admin_notes" rows="3" class="dash-input w-full"
                            placeholder="Catatan konfirmasi WA, ongkir, resi, dll.">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                    </div>

                    <button type="submit" class="dash-btn dash-btn-primary w-full justify-center">
                        Simpan Perubahan
                    </button>
                </form>
            </div>

            @if (auth()->user()?->canManageCriticalSystem())
                <div class="dash-card p-5 border-red-200">
                    <div class="text-xs font-bold uppercase text-red-700 mb-2">Khusus Pimpinan Sistem (Kasubdiv PEMTEK / Kadiv MEDIATEK / Admin)</div>
                    <form method="POST" action="{{ route('dashboard.admin.ithings-orders.destroy', $order) }}"
                        data-confirm="Hapus permanen pesanan {{ $order->order_code }}?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dash-btn dash-btn-danger w-full justify-center">
                            Hapus Pesanan
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-dashboard.layout>
