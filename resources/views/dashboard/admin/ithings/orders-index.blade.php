<x-dashboard.layout title="Pesanan iThings" header="Pesanan iThings">
    <x-dashboard.page-header
        eyebrow="Marketplace & Merchandise"
        title="Pesanan iThings"
        help="ithings-orders"
        description="Kelola pesanan masuk, konfirmasi via WhatsApp, checklist pengambilan serentak, dan rekap produksi vendor.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.ithings-orders.export', request()->query()) }}" class="dash-btn dash-btn-secondary">
                Ekspor Pesanan
            </a>
            <a href="{{ route('dashboard.admin.ithings-orders.export-recap', request()->query()) }}" class="dash-btn dash-btn-primary">
                Ekspor Rekap Produksi
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4 mb-5">
        <div class="dash-card p-3.5 sm:p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368] truncate">Menunggu Konfirmasi</div>
            <div class="text-xl sm:text-2xl font-extrabold text-[#B45309] mt-1">{{ $stats['pending'] }}</div>
            <div class="text-[11px] text-[#5F6368] mt-1 hidden sm:block">Perlu segera dihubungi WA</div>
        </div>
        <div class="dash-card p-3.5 sm:p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368] truncate">Diproses / Produksi</div>
            <div class="text-xl sm:text-2xl font-extrabold text-[#0B2538] mt-1">{{ $stats['processing'] }}</div>
            <div class="text-[11px] text-[#5F6368] mt-1 hidden sm:block">Dalam proses PO / persiapan</div>
        </div>
        <div class="dash-card p-3.5 sm:p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#5F6368] truncate">Siap Diambil</div>
            <div class="text-xl sm:text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['ready'] }}</div>
            <div class="text-[11px] text-[#5F6368] mt-1 hidden sm:block">Menunggu pengambilan</div>
        </div>
        <div class="dash-card p-3.5 sm:p-4 border-amber-300/80">
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700 truncate">Sudah DP</div>
            <div class="text-base sm:text-xl font-extrabold text-[#0B2538] mt-1 truncate">Rp {{ number_format($stats['dp_revenue'], 0, ',', '.') }}</div>
            <div class="text-[11px] font-semibold text-[#5F6368] mt-1">{{ $stats['dp_count'] }} pesanan</div>
        </div>
        <div class="dash-card p-3.5 sm:p-4 border-emerald-300/80 col-span-2 sm:col-span-1">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 truncate">Sudah Lunas</div>
            <div class="text-base sm:text-xl font-extrabold text-[#8C2518] mt-1 truncate">Rp {{ number_format($stats['paid_revenue'], 0, ',', '.') }}</div>
            <div class="text-[11px] font-semibold text-[#5F6368] mt-1">{{ $stats['paid_count'] }} pesanan</div>
        </div>
    </div>

    @if ($activeBatch)
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-[#5F6368] bg-[#FAF5EB] border border-[#DDD4C0] rounded-full px-3.5 py-1.5">
                Batch Aktif: <strong class="text-[#0B2538]">{{ $activeBatch->name }}</strong>
                @if ($activeBatch->pickup_schedule)
                    | Ambil: {{ $activeBatch->pickup_schedule }}
                @endif
            </span>
        </div>
    @endif

    @if (isset($variantBreakdown) && $variantBreakdown->isNotEmpty())
        @php
            $maxVariantQty = max(1, (int) $variantBreakdown->max('total_qty'));
        @endphp
        <div class="dash-card p-4 mb-5" x-data="{ openRecap: false }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#0B2538]">Rekap Ukuran / Varian</span>
                    <span class="dash-badge dash-badge-neutral">Total {{ $totalActivePcs ?? 0 }} pcs aktif</span>
                </div>
                <button type="button" @click="openRecap = !openRecap"
                    class="text-xs font-bold text-[#8C2518] hover:underline cursor-pointer"
                    x-text="openRecap ? 'Sembunyikan Grafik' : 'Lihat Detail Grafik'"></button>
            </div>

            <!-- Compact Chips Summary (Always Visible) -->
            <div class="mt-2.5 flex flex-wrap gap-1.5">
                @foreach ($variantBreakdown as $vRow)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] px-3 py-1 text-xs font-bold text-[#0B2538]">
                        <span>{{ $vRow->variant_label }}</span>
                        <span class="rounded-full bg-[#8C2518] text-white px-2 py-0.5 text-[10px] font-extrabold">{{ (int) $vRow->total_qty }} pcs</span>
                    </span>
                @endforeach
            </div>

            <!-- Expandable Bar Breakdown -->
            <div x-show="openRecap" x-cloak x-transition class="mt-3.5 pt-3.5 border-t border-[#F2ECE0] grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach ($variantBreakdown as $vRow)
                    @php
                        $pct = (int) round(((int) $vRow->total_qty / $maxVariantQty) * 100);
                    @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-[#0B2538] truncate pr-2">{{ $vRow->variant_label }}</span>
                            <span class="font-extrabold text-[#8C2518] shrink-0">{{ (int) $vRow->total_qty }} pcs</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-[#F2ECE0] overflow-hidden">
                            <div class="h-full rounded-full bg-[#8C2518]" style="width: {{ max(8, $pct) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @php
        $activeOrderFilters = ($viewMode !== 'all' ? 1 : 0) + collect([$batchFilter, $deliveryFilter, $statusFilter, $paymentFilter])->filter(fn ($v) => filled($v))->count();
    @endphp
    <x-dashboard.filter-bar
        :search-value="$search"
        search-placeholder="Cari kode pesanan, nama, WA, atau NIM..."
        :reset-url="route('dashboard.admin.ithings-orders.index')"
        :active-count="$activeOrderFilters">
        <div>
            <label class="dash-label">Tampilan Data</label>
            <select name="view" class="dash-select w-full">
                <option value="all" {{ $viewMode === 'all' ? 'selected' : '' }}>Semua Pesanan</option>
                <option value="pickup" {{ $viewMode === 'pickup' ? 'selected' : '' }}>Checklist Ambil Sendiri</option>
                <option value="recap" {{ $viewMode === 'recap' ? 'selected' : '' }}>Rekap Produksi Vendor</option>
            </select>
        </div>
        <div>
            <label class="dash-label">Batch PO</label>
            <select name="batch_id" class="dash-select w-full">
                <option value="">Semua Batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" {{ (string) $batchFilter === (string) $batch->id ? 'selected' : '' }}>
                        {{ $batch->name }}{{ $batch->is_active ? ' (Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="dash-label">Metode Penerimaan</label>
            <select name="delivery_method" class="dash-select w-full">
                <option value="">Semua Metode</option>
                <option value="pickup" {{ $deliveryFilter === 'pickup' ? 'selected' : '' }}>Ambil Sendiri</option>
                <option value="shipping" {{ $deliveryFilter === 'shipping' ? 'selected' : '' }}>Kirim Ekspedisi</option>
            </select>
        </div>
        <div>
            <label class="dash-label">Status Pesanan</label>
            <select name="status" class="dash-select w-full">
                <option value="">Semua Status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" {{ $statusFilter === $status->value ? 'selected' : '' }}>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="dash-label">Status Pembayaran</label>
            <select name="payment_status" class="dash-input w-full">
                <option value="">Semua Status Bayar</option>
                @foreach ($paymentStatuses as $payment)
                    <option value="{{ $payment->value }}" {{ $paymentFilter === $payment->value ? 'selected' : '' }}>
                        {{ $payment->label() }}
                    </option>
                @endforeach
            </select>
        </div>
    </x-dashboard.filter-bar>

    @if ($viewMode === 'recap')
        <div class="dash-table-wrap">
            <div class="overflow-x-auto">
                <table class="dash-table">
                    <thead class="dash-thead">
                        <tr>
                            <th class="dash-th">Produk</th>
                            <th class="dash-th">Ukuran / Varian</th>
                            <th class="dash-th text-right">Jumlah Pesanan</th>
                            <th class="dash-th text-right">Total Pcs</th>
                            <th class="dash-th text-right">Total Nilai Produk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2ECE0]">
                        @forelse ($recapRows as $row)
                            <tr class="dash-tr">
                                <td class="dash-td font-bold text-[#0B2538]">{{ $row->product_name }}</td>
                                <td class="dash-td">
                                    <span class="dash-badge dash-badge-neutral">{{ $row->variant_label }}</span>
                                </td>
                                <td class="dash-td text-right">{{ $row->order_count }} pesanan</td>
                                <td class="dash-td text-right font-extrabold text-[#8C2518]">{{ $row->total_qty }} pcs</td>
                                <td class="dash-td text-right font-bold text-[#0B2538]">Rp {{ number_format((float) $row->total_amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-[#5F6368]">Belum ada data pesanan aktif untuk direkap.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- Mobile Stacked Cards (< md) -->
        <div class="md:hidden space-y-3 mb-4">
            @forelse ($orders as $order)
                <div class="dash-card p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('dashboard.admin.ithings-orders.show', $order) }}" class="font-extrabold text-sm text-[#0B2538] hover:text-[#8C2518]">
                                {{ $order->order_code }}
                            </a>
                            <div class="text-[11px] text-[#5F6368]">{{ $order->created_at?->format('d/m/Y H:i') }}</div>
                        </div>
                        <div class="flex flex-wrap justify-end gap-1">
                            <span class="dash-badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                            <span class="dash-badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                        </div>
                    </div>
                    <div class="text-xs space-y-1">
                        <div class="font-bold text-[#0B2538]">{{ $order->buyer_name }} <span class="font-normal text-[#5F6368]">({{ $order->buyer_whatsapp }})</span></div>
                        <div class="text-[#5F6368]">
                            {{ $order->deliveryMethodLabel() }} | {{ $order->items->sum('quantity') }} item
                            @if ($order->items->first())
                                - {{ $order->items->first()->product_name }}{{ $order->items->count() > 1 ? ' (+'.($order->items->count() - 1).' lainnya)' : '' }}
                            @endif
                        </div>
                        @if ($order->delivery_method === 'shipping' && (float) $order->shipping_cost <= 0)
                            <div class="text-[11px] font-semibold text-amber-700">Ongkir belum diinput (via WA)</div>
                        @endif
                    </div>
                    <div class="pt-2.5 border-t border-[#F2ECE0] flex items-center justify-between gap-2">
                        <div>
                            <div class="text-sm font-extrabold text-[#8C2518]">{{ $order->formatted_total_amount }}</div>
                            @if ($order->payment_proof_path)
                                <div class="text-[10px] font-semibold text-emerald-700">Bukti bayar ada</div>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5">
                            <a href="{{ $settingsService->buildOrderFollowUpUrl($order, $viewMode === 'pickup' ? 'ready' : 'confirm') }}"
                                target="_blank" rel="noopener noreferrer"
                                class="dash-btn-sm bg-emerald-600 hover:bg-emerald-700 text-white">WA</a>
                            @if ($viewMode === 'pickup' && $order->status !== \App\Enums\IthingsOrderStatus::Completed)
                                <form method="POST" action="{{ route('dashboard.admin.ithings-orders.complete', $order) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="dash-btn-sm dash-btn-primary">Diambil</button>
                                </form>
                            @endif
                            <a href="{{ route('dashboard.admin.ithings-orders.show', $order) }}" class="dash-btn-sm dash-btn-outline">Detail</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="dash-card p-8 text-center text-xs text-[#5F6368]">Belum ada pesanan iThings yang sesuai filter.</div>
            @endforelse
        </div>

        <div class="hidden md:block dash-table-wrap">
            <div class="overflow-x-auto">
                <table class="dash-table">
                    <thead class="dash-thead">
                        <tr>
                            <th class="dash-th">Kode / Tanggal</th>
                            <th class="dash-th">Pembeli</th>
                            <th class="dash-th">Metode & Item</th>
                            <th class="dash-th">Total</th>
                            <th class="dash-th">Status</th>
                            <th class="dash-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2ECE0]">
                        @forelse ($orders as $order)
                            <tr class="dash-tr">
                                <td class="dash-td whitespace-nowrap">
                                    <a href="{{ route('dashboard.admin.ithings-orders.show', $order) }}" class="font-extrabold text-[#0B2538] hover:text-[#8C2518]">
                                        {{ $order->order_code }}
                                    </a>
                                    <div class="text-xs text-[#5F6368]">{{ $order->created_at?->format('d/m/Y H:i') }}</div>
                                    @if ($order->batch)
                                        <div class="text-[11px] font-semibold text-[#8C2518] mt-0.5">{{ $order->batch->name }}</div>
                                    @endif
                                </td>
                                <td class="dash-td">
                                    <div class="font-bold text-[#0B2538]">{{ $order->buyer_name }}</div>
                                    <div class="text-xs text-[#5F6368]">{{ $order->buyerTypeLabel() }} | {{ $order->buyer_whatsapp }}</div>
                                    @if ($order->buyer_nim)
                                        <div class="text-[11px] text-[#5F6368]">NIM: {{ $order->buyer_nim }}</div>
                                    @endif
                                </td>
                                <td class="dash-td">
                                    <div class="text-xs font-semibold text-[#0B2538]">{{ $order->deliveryMethodLabel() }}</div>
                                    <div class="text-xs text-[#5F6368] mt-0.5">
                                        {{ $order->items->sum('quantity') }} item
                                        @if ($order->items->first())
                                            - {{ $order->items->first()->product_name }}{{ $order->items->count() > 1 ? ' (+'.($order->items->count() - 1).' lainnya)' : '' }}
                                        @endif
                                    </div>
                                    @if ($order->delivery_method === 'shipping')
                                        <div class="text-[11px] mt-0.5 {{ (float) $order->shipping_cost <= 0 ? 'font-semibold text-amber-700' : 'text-[#5F6368]' }}">
                                            @if ((float) $order->shipping_cost <= 0)
                                                Ongkir belum diinput (via WA)
                                            @else
                                                Ongkir: {{ $order->formatted_shipping_cost }}{{ $order->tracking_number ? ' | Resi: '.$order->tracking_number : '' }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="dash-td whitespace-nowrap">
                                    <div class="font-extrabold text-[#0B2538]">{{ $order->formatted_total_amount }}</div>
                                    <span class="dash-badge {{ $order->payment_status->badgeClass() }} mt-1">
                                        {{ $order->payment_status->label() }}
                                    </span>
                                    @if ($order->payment_proof_path)
                                        <div class="text-[11px] font-semibold text-emerald-700 mt-1">Bukti bayar ada</div>
                                    @endif
                                </td>
                                <td class="dash-td whitespace-nowrap">
                                    <span class="dash-badge {{ $order->status->badgeClass() }}">
                                        {{ $order->status->label() }}
                                    </span>
                                    @if ($order->picked_up_at)
                                        <div class="text-[11px] text-[#5F6368] mt-1">Diambil: {{ $order->picked_up_at->format('d/m H:i') }}</div>
                                    @endif
                                </td>
                                <td class="dash-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ $settingsService->buildOrderFollowUpUrl($order, $viewMode === 'pickup' ? 'ready' : 'confirm') }}"
                                            target="_blank" rel="noopener noreferrer"
                                            class="dash-btn-sm bg-emerald-600 hover:bg-emerald-700 text-white">
                                            WA
                                        </a>
                                        @if ($viewMode === 'pickup' && $order->status !== \App\Enums\IthingsOrderStatus::Completed)
                                            <form method="POST" action="{{ route('dashboard.admin.ithings-orders.complete', $order) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="dash-btn-sm dash-btn-primary">Sudah Diambil</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('dashboard.admin.ithings-orders.show', $order) }}" class="dash-btn-sm dash-btn-outline">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-[#5F6368]">Belum ada pesanan iThings yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-dashboard.pagination :paginator="$orders" />
    @endif
</x-dashboard.layout>
