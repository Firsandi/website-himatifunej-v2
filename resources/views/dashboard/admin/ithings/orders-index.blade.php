<x-dashboard.layout title="Pesanan iThings" header="Pesanan iThings">
    <x-dashboard.page-header
        eyebrow="Marketplace & Merchandise"
        title="Pesanan iThings"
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

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <a href="{{ route('dashboard.admin.ithings-orders.index', ['status' => 'pending', 'batch_id' => $batchFilter]) }}"
            class="group dash-card p-4 flex items-end justify-between gap-3 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg cursor-pointer">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Menunggu Konfirmasi</div>
                <div class="text-2xl font-extrabold text-[#B45309] mt-1">{{ $stats['pending'] }}</div>
                <div class="text-xs text-[#5F6368] mt-1">Perlu segera dihubungi WA</div>
            </div>
            <span aria-hidden="true"
                class="w-9 h-9 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#0B2538] flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:-rotate-12 group-hover:bg-[#0B2538] group-hover:text-white group-hover:border-[#0B2538]">
                <svg class="w-4 h-4 transition-transform duration-300 group-hover:-translate-x-0.5 group-hover:-translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7M7 7H17M7 7V17" />
                </svg>
            </span>
        </a>
        <a href="{{ route('dashboard.admin.ithings-orders.index', ['status' => 'processing', 'batch_id' => $batchFilter]) }}"
            class="group dash-card p-4 flex items-end justify-between gap-3 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg cursor-pointer">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Dikonfirmasi / Produksi</div>
                <div class="text-2xl font-extrabold text-[#0B2538] mt-1">{{ $stats['processing'] }}</div>
                <div class="text-xs text-[#5F6368] mt-1">Dalam proses PO / persiapan</div>
            </div>
            <span aria-hidden="true"
                class="w-9 h-9 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#0B2538] flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:-rotate-12 group-hover:bg-[#0B2538] group-hover:text-white group-hover:border-[#0B2538]">
                <svg class="w-4 h-4 transition-transform duration-300 group-hover:-translate-x-0.5 group-hover:-translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7M7 7H17M7 7V17" />
                </svg>
            </span>
        </a>
        <a href="{{ route('dashboard.admin.ithings-orders.index', ['status' => 'ready_pickup', 'batch_id' => $batchFilter]) }}"
            class="group dash-card p-4 flex items-end justify-between gap-3 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg cursor-pointer">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Siap Diambil</div>
                <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['ready'] }}</div>
                <div class="text-xs text-[#5F6368] mt-1">Menunggu pengambilan serentak</div>
            </div>
            <span aria-hidden="true"
                class="w-9 h-9 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#0B2538] flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:-rotate-12 group-hover:bg-[#0B2538] group-hover:text-white group-hover:border-[#0B2538]">
                <svg class="w-4 h-4 transition-transform duration-300 group-hover:-translate-x-0.5 group-hover:-translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7M7 7H17M7 7V17" />
                </svg>
            </span>
        </a>
        <a href="{{ route('dashboard.admin.ithings-orders.index', ['payment_status' => 'paid', 'batch_id' => $batchFilter]) }}"
            class="group dash-card p-4 flex items-end justify-between gap-3 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg cursor-pointer">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#5F6368]">Total DP / Lunas</div>
                <div class="text-2xl font-extrabold text-[#8C2518] mt-1">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</div>
                <div class="text-xs text-[#5F6368] mt-1">Pesanan aktif terbayar</div>
            </div>
            <span aria-hidden="true"
                class="w-9 h-9 rounded-full bg-[#FAF5EB] border border-[#DDD4C0] text-[#0B2538] flex items-center justify-center shrink-0 transition-all duration-300 group-hover:scale-110 group-hover:-rotate-12 group-hover:bg-[#0B2538] group-hover:text-white group-hover:border-[#0B2538]">
                <svg class="w-4 h-4 transition-transform duration-300 group-hover:-translate-x-0.5 group-hover:-translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7M7 7H17M7 7V17" />
                </svg>
            </span>
        </a>
    </div>

    <div class="flex flex-wrap items-center gap-2 mb-4">
        <a href="{{ route('dashboard.admin.ithings-orders.index', array_merge(request()->except('page'), ['view' => 'all'])) }}"
            class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $viewMode === 'all' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#0B2538] border-[#DDD4C0] hover:bg-[#FAF5EB]' }}">
            Semua Pesanan
        </a>
        <a href="{{ route('dashboard.admin.ithings-orders.index', array_merge(request()->except('page'), ['view' => 'pickup'])) }}"
            class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $viewMode === 'pickup' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#0B2538] border-[#DDD4C0] hover:bg-[#FAF5EB]' }}">
            Checklist Ambil Sendiri
        </a>
        <a href="{{ route('dashboard.admin.ithings-orders.index', array_merge(request()->except('page'), ['view' => 'recap'])) }}"
            class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $viewMode === 'recap' ? 'bg-[#0B2538] text-white border-[#0B2538]' : 'bg-white text-[#0B2538] border-[#DDD4C0] hover:bg-[#FAF5EB]' }}">
            Rekap Produksi Vendor
        </a>
        @if ($activeBatch)
            <span class="ml-auto text-xs font-semibold text-[#5F6368] bg-[#FAF5EB] border border-[#DDD4C0] rounded-full px-3.5 py-1.5">
                Batch Aktif: <strong class="text-[#0B2538]">{{ $activeBatch->name }}</strong>
                @if ($activeBatch->pickup_schedule)
                    | Ambil: {{ $activeBatch->pickup_schedule }}
                @endif
            </span>
        @endif
    </div>

    <div class="dash-card p-4 mb-5">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2.5">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Kode, nama, WA, atau NIM..."
                class="lg:col-span-2 dash-input py-2">
            <select name="batch_id" class="dash-input py-2">
                <option value="">Semua Batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" {{ (string) $batchFilter === (string) $batch->id ? 'selected' : '' }}>
                        {{ $batch->name }}{{ $batch->is_active ? ' (Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
            <select name="delivery_method" class="dash-input py-2">
                <option value="">Semua Metode</option>
                <option value="pickup" {{ $deliveryFilter === 'pickup' ? 'selected' : '' }}>Ambil Sendiri</option>
                <option value="shipping" {{ $deliveryFilter === 'shipping' ? 'selected' : '' }}>Kirim Ekspedisi</option>
            </select>
            <select name="status" class="dash-input py-2">
                <option value="">Semua Status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" {{ $statusFilter === $status->value ? 'selected' : '' }}>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
            <select name="payment_status" class="dash-input py-2">
                <option value="">Semua Bayar</option>
                @foreach ($paymentStatuses as $payment)
                    <option value="{{ $payment->value }}" {{ $paymentFilter === $payment->value ? 'selected' : '' }}>
                        {{ $payment->label() }}
                    </option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="dash-btn dash-btn-secondary py-2 flex-1">Filter</button>
                <a href="{{ route('dashboard.admin.ithings-orders.index', ['view' => $viewMode]) }}" class="dash-btn dash-btn-soft py-2">Reset</a>
            </div>
        </form>
    </div>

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
                            <th class="dash-th text-right">Estimasi Nilai</th>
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
        <div class="dash-table-wrap">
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
