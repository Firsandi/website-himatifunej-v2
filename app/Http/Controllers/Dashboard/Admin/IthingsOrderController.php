<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\IthingsBatch;
use App\Models\IthingsOrder;
use App\Models\IthingsOrderItem;
use App\Models\IthingsProduct;
use App\Models\IthingsPromo;
use App\Services\IthingsSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IthingsOrderController extends Controller
{
    public function index(Request $request, IthingsSettingsService $settingsService): View
    {
        $viewMode = in_array($request->query('view'), ['all', 'pickup', 'recap'], true)
            ? (string) $request->query('view')
            : 'all';
        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');
        $paymentFilter = (string) $request->query('payment_status', '');
        $batchFilter = $request->query('batch_id');
        $deliveryFilter = (string) $request->query('delivery_method', '');

        $batches = IthingsBatch::query()->orderByDesc('is_active')->orderByDesc('id')->get();
        $activeBatch = $batches->firstWhere('is_active', true);

        $kpiBase = IthingsOrder::query()
            ->when($batchFilter, fn ($q) => $q->where('batch_id', (int) $batchFilter));

        $stats = [
            'pending' => (clone $kpiBase)->where('status', IthingsOrderStatus::Pending->value)->count(),
            'processing' => (clone $kpiBase)->whereIn('status', [
                IthingsOrderStatus::Confirmed->value,
                IthingsOrderStatus::Processing->value,
            ])->count(),
            'ready' => (clone $kpiBase)->where('status', IthingsOrderStatus::ReadyPickup->value)->count(),
            'revenue' => (float) (clone $kpiBase)
                ->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                ->whereIn('payment_status', [
                    IthingsPaymentStatus::Dp->value,
                    IthingsPaymentStatus::Paid->value,
                ])
                ->sum('total_amount'),
        ];

        $ordersQuery = IthingsOrder::query()
            ->with(['batch', 'items'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('order_code', 'like', "%{$search}%")
                        ->orWhere('buyer_name', 'like', "%{$search}%")
                        ->orWhere('buyer_whatsapp', 'like', "%{$search}%")
                        ->orWhere('buyer_nim', 'like', "%{$search}%");
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($paymentFilter !== '', fn ($q) => $q->where('payment_status', $paymentFilter))
            ->when($batchFilter, fn ($q) => $q->where('batch_id', (int) $batchFilter))
            ->when($deliveryFilter !== '', fn ($q) => $q->where('delivery_method', $deliveryFilter))
            ->when($viewMode === 'pickup', function ($q): void {
                $q->where('delivery_method', 'pickup')
                    ->where('status', '!=', IthingsOrderStatus::Cancelled->value);
            })
            ->latest('id');

        $orders = $ordersQuery->paginate(20)->withQueryString();

        $recapRows = collect();
        if ($viewMode === 'recap') {
            $recapPaymentFilter = $paymentFilter !== '' ? [$paymentFilter] : [];

            $recapRows = IthingsOrderItem::query()
                ->selectRaw('product_name, COALESCE(variant, "-") as variant_label, SUM(quantity) as total_qty, SUM(subtotal) as total_amount, COUNT(DISTINCT order_id) as order_count')
                ->whereHas('order', function ($q) use ($batchFilter, $recapPaymentFilter, $statusFilter): void {
                    $q->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                        ->when($batchFilter, fn ($sub) => $sub->where('batch_id', (int) $batchFilter))
                        ->when($statusFilter !== '', fn ($sub) => $sub->where('status', $statusFilter))
                        ->when(count($recapPaymentFilter) > 0, fn ($sub) => $sub->whereIn('payment_status', $recapPaymentFilter));
                })
                ->groupBy('product_name', DB::raw('COALESCE(variant, "-")'))
                ->orderBy('product_name')
                ->orderBy('variant_label')
                ->get();
        }

        return view('dashboard.admin.ithings.orders-index', [
            'orders' => $orders,
            'batches' => $batches,
            'activeBatch' => $activeBatch,
            'stats' => $stats,
            'viewMode' => $viewMode,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'paymentFilter' => $paymentFilter,
            'batchFilter' => $batchFilter,
            'deliveryFilter' => $deliveryFilter,
            'statuses' => IthingsOrderStatus::cases(),
            'paymentStatuses' => IthingsPaymentStatus::cases(),
            'recapRows' => $recapRows,
            'settingsService' => $settingsService,
        ]);
    }

    public function show(IthingsOrder $ithingsOrder, IthingsSettingsService $settingsService): View
    {
        $ithingsOrder->load(['items.product', 'batch']);

        return view('dashboard.admin.ithings.orders-show', [
            'order' => $ithingsOrder,
            'batches' => IthingsBatch::query()->orderByDesc('is_active')->orderByDesc('id')->get(),
            'statuses' => IthingsOrderStatus::cases(),
            'paymentStatuses' => IthingsPaymentStatus::cases(),
            'waConfirmUrl' => $settingsService->buildOrderFollowUpUrl($ithingsOrder, 'confirm'),
            'waReadyUrl' => $settingsService->buildOrderFollowUpUrl($ithingsOrder, 'ready'),
        ]);
    }

    public function update(Request $request, IthingsOrder $ithingsOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(IthingsOrderStatus::class)],
            'payment_status' => ['required', Rule::enum(IthingsPaymentStatus::class)],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'batch_id' => ['nullable', 'exists:ithings_batches,id'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($ithingsOrder, $validated): void {
            $order = IthingsOrder::query()->with('items')->lockForUpdate()->findOrFail($ithingsOrder->id);
            $previousStatus = $order->status;
            $newStatus = IthingsOrderStatus::from($validated['status']);

            // Adjust ready-stock product quantities when transitioning to/from Cancelled
            if ($previousStatus !== IthingsOrderStatus::Cancelled && $newStatus === IthingsOrderStatus::Cancelled) {
                foreach ($order->items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }
                    $product = IthingsProduct::query()->lockForUpdate()->find($item->product_id);
                    if ($product && $product->order_type === 'ready' && $product->stock !== null) {
                        $product->increment('stock', $item->quantity);
                    }
                }
                if ($order->promo_id) {
                    $promo = IthingsPromo::query()->lockForUpdate()->find($order->promo_id);
                    if ($promo && $promo->used_count > 0) {
                        $promo->decrement('used_count');
                    }
                }
            } elseif ($previousStatus === IthingsOrderStatus::Cancelled && $newStatus !== IthingsOrderStatus::Cancelled) {
                foreach ($order->items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }
                    $product = IthingsProduct::query()->lockForUpdate()->find($item->product_id);
                    if ($product && $product->order_type === 'ready' && $product->stock !== null) {
                        $product->decrement('stock', min($product->stock, $item->quantity));
                    }
                }
                if ($order->promo_id) {
                    $promo = IthingsPromo::query()->lockForUpdate()->find($order->promo_id);
                    if ($promo) {
                        $promo->increment('used_count');
                    }
                }
            }

            $shippingCost = (float) ($validated['shipping_cost'] ?? 0);
            $totalAmount = max(0.0, (float) $order->subtotal - (float) $order->discount_amount) + $shippingCost;

            $contactedAt = $order->contacted_at;
            if (! $contactedAt && in_array($newStatus, [
                IthingsOrderStatus::Confirmed,
                IthingsOrderStatus::Processing,
                IthingsOrderStatus::ReadyPickup,
                IthingsOrderStatus::Shipped,
                IthingsOrderStatus::Completed,
            ], true)) {
                $contactedAt = now();
            }

            $pickedUpAt = $order->picked_up_at;
            if ($newStatus === IthingsOrderStatus::Completed && ! $pickedUpAt) {
                $pickedUpAt = now();
            } elseif ($newStatus !== IthingsOrderStatus::Completed) {
                $pickedUpAt = null;
            }

            $order->update([
                'status' => $newStatus,
                'payment_status' => IthingsPaymentStatus::from($validated['payment_status']),
                'payment_method' => filled($validated['payment_method'] ?? null) ? trim((string) $validated['payment_method']) : null,
                'shipping_cost' => $shippingCost,
                'total_amount' => $totalAmount,
                'tracking_number' => filled($validated['tracking_number'] ?? null) ? trim((string) $validated['tracking_number']) : null,
                'batch_id' => $validated['batch_id'] ?? null,
                'admin_notes' => $validated['admin_notes'] ?? null,
                'contacted_at' => $contactedAt,
                'picked_up_at' => $pickedUpAt,
            ]);
        });

        return back()->with([
            'type' => 'success',
            'message' => 'Status dan rincian pesanan berhasil diperbarui.',
        ]);
    }

    public function quickComplete(IthingsOrder $ithingsOrder): RedirectResponse
    {
        $result = DB::transaction(function () use ($ithingsOrder): array {
            $order = IthingsOrder::query()->lockForUpdate()->findOrFail($ithingsOrder->id);

            if ($order->status === IthingsOrderStatus::Cancelled) {
                return ['ok' => false, 'code' => $order->order_code];
            }

            if ($order->status === IthingsOrderStatus::Completed) {
                return ['ok' => true, 'code' => $order->order_code, 'already' => true];
            }

            $order->update([
                'status' => IthingsOrderStatus::Completed,
                'contacted_at' => $order->contacted_at ?? now(),
                'picked_up_at' => now(),
            ]);

            return ['ok' => true, 'code' => $order->order_code, 'already' => false];
        });

        if (! $result['ok']) {
            return back()->with([
                'type' => 'error',
                'message' => 'Pesanan yang dibatalkan tidak dapat ditandai selesai.',
            ]);
        }

        return back()->with([
            'type' => 'success',
            'message' => "Pesanan {$result['code']} ditandai selesai / sudah diambil.",
        ]);
    }

    public function paymentProof(IthingsOrder $ithingsOrder): StreamedResponse
    {
        abort_unless(
            filled($ithingsOrder->payment_proof_path) && Storage::disk('local')->exists($ithingsOrder->payment_proof_path),
            404,
            'Bukti pembayaran tidak ditemukan.'
        );

        return Storage::disk('local')->response($ithingsOrder->payment_proof_path);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $batchFilter = $request->query('batch_id');
        $statusFilter = (string) $request->query('status', '');
        $paymentFilter = (string) $request->query('payment_status', '');
        $deliveryFilter = (string) $request->query('delivery_method', '');

        $orders = IthingsOrder::query()
            ->with(['items', 'batch'])
            ->when($batchFilter, fn ($q) => $q->where('batch_id', (int) $batchFilter))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($paymentFilter !== '', fn ($q) => $q->where('payment_status', $paymentFilter))
            ->when($deliveryFilter !== '', fn ($q) => $q->where('delivery_method', $deliveryFilter))
            ->latest('id')
            ->get();

        $filename = 'pesanan-ithings-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Kode Pesanan',
                'Tanggal',
                'Batch',
                'Tipe Pembeli',
                'Nama',
                'NIM',
                'Angkatan',
                'Instansi/Kota',
                'WhatsApp',
                'Metode',
                'Alamat Pengiriman',
                'Kurir',
                'No Resi',
                'Rincian Produk',
                'Subtotal',
                'Ongkir',
                'Total',
                'Status Pesanan',
                'Status Bayar',
                'Catatan Pembeli',
            ]);

            foreach ($orders as $order) {
                $itemsText = $order->items
                    ->map(fn ($item) => $item->product_name.($item->variant ? " ({$item->variant})" : '')." x{$item->quantity}")
                    ->implode('; ');

                fputcsv($out, [
                    $order->order_code,
                    $order->created_at?->format('Y-m-d H:i'),
                    $order->batch?->name ?? '-',
                    $order->buyerTypeLabel(),
                    $order->buyer_name,
                    $order->buyer_nim ?? '-',
                    $order->buyer_angkatan ?? '-',
                    $order->buyer_affiliation ?? '-',
                    $order->buyer_whatsapp,
                    $order->deliveryMethodLabel(),
                    trim(implode(', ', array_filter([$order->shipping_address, $order->shipping_city, $order->shipping_postal_code]))),
                    $order->courier_preference ?? '-',
                    $order->tracking_number ?? '-',
                    $itemsText,
                    (float) $order->subtotal,
                    (float) $order->shipping_cost,
                    (float) $order->total_amount,
                    $order->status->label(),
                    $order->payment_status->label(),
                    $order->buyer_notes ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportProductionRecapCsv(Request $request): StreamedResponse
    {
        $batchFilter = $request->query('batch_id');
        $paymentFilter = (string) $request->query('payment_status', '');
        $statusFilter = (string) $request->query('status', '');

        $rows = IthingsOrderItem::query()
            ->selectRaw('product_name, COALESCE(variant, "-") as variant_label, SUM(quantity) as total_qty, SUM(subtotal) as total_amount, COUNT(DISTINCT order_id) as order_count')
            ->whereHas('order', function ($q) use ($batchFilter, $paymentFilter, $statusFilter): void {
                $q->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                    ->when($batchFilter, fn ($sub) => $sub->where('batch_id', (int) $batchFilter))
                    ->when($statusFilter !== '', fn ($sub) => $sub->where('status', $statusFilter))
                    ->when($paymentFilter !== '', fn ($sub) => $sub->where('payment_status', $paymentFilter));
            })
            ->groupBy('product_name', DB::raw('COALESCE(variant, "-")'))
            ->orderBy('product_name')
            ->orderBy('variant_label')
            ->get();

        $filename = 'rekap-produksi-ithings-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Produk', 'Ukuran / Varian', 'Jumlah Pesanan', 'Total Pcs', 'Total Nilai (Rp)']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->product_name,
                    $row->variant_label,
                    (int) $row->order_count,
                    (int) $row->total_qty,
                    (float) $row->total_amount,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Request $request, IthingsOrder $ithingsOrder): RedirectResponse
    {
        abort_unless($request->user()?->canManageSystem(), 403, 'Hanya Admin atau PEMTEK yang dapat menghapus data pesanan.');

        $proofPath = null;
        $code = $ithingsOrder->order_code;

        DB::transaction(function () use ($ithingsOrder, &$proofPath, &$code): void {
            $order = IthingsOrder::query()->with('items')->lockForUpdate()->find($ithingsOrder->id);
            if (! $order) {
                return;
            }

            $proofPath = $order->payment_proof_path;
            $code = $order->order_code;

            if ($order->status !== IthingsOrderStatus::Cancelled) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        $product = IthingsProduct::query()->lockForUpdate()->find($item->product_id);
                        if ($product && $product->order_type === 'ready' && $product->stock !== null) {
                            $product->increment('stock', (int) $item->quantity);
                        }
                    }
                }

                if ($order->promo_id) {
                    $promo = IthingsPromo::query()->lockForUpdate()->find($order->promo_id);
                    if ($promo && $promo->used_count > 0) {
                        $promo->decrement('used_count');
                    }
                }
            }

            $order->delete();
        });

        if (filled($proofPath)) {
            Storage::disk('local')->delete($proofPath);
        }

        return redirect()->route('dashboard.admin.ithings-orders.index')->with([
            'type' => 'success',
            'message' => "Pesanan {$code} berhasil dihapus.",
        ]);
    }
}
