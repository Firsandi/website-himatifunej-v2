<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Http\Controllers\Controller;
use App\Mail\IthingsOrderStatusUpdatedMail;
use App\Models\IthingsBatch;
use App\Models\IthingsOrder;
use App\Models\IthingsOrderItem;
use App\Models\IthingsProduct;
use App\Models\IthingsPromo;
use App\Services\ActivityLogger;
use App\Services\IthingsSettingsService;
use App\Services\SimpleXlsxExportService;
use App\Support\PrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
            'dp_count' => (clone $kpiBase)
                ->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                ->where('payment_status', IthingsPaymentStatus::Dp->value)
                ->count(),
            'dp_revenue' => (float) (clone $kpiBase)
                ->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                ->where('payment_status', IthingsPaymentStatus::Dp->value)
                ->sum('total_amount'),
            'paid_count' => (clone $kpiBase)
                ->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                ->where('payment_status', IthingsPaymentStatus::Paid->value)
                ->count(),
            'paid_revenue' => (float) (clone $kpiBase)
                ->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                ->where('payment_status', IthingsPaymentStatus::Paid->value)
                ->sum('total_amount'),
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
                ->whereHas('order', function ($q) use ($batchFilter, $recapPaymentFilter, $statusFilter, $deliveryFilter): void {
                    $q->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                        ->when($batchFilter, fn ($sub) => $sub->where('batch_id', (int) $batchFilter))
                        ->when($statusFilter !== '', fn ($sub) => $sub->where('status', $statusFilter))
                        ->when(count($recapPaymentFilter) > 0, fn ($sub) => $sub->whereIn('payment_status', $recapPaymentFilter))
                        ->when($deliveryFilter !== '', fn ($sub) => $sub->where('delivery_method', $deliveryFilter));
                })
                ->groupBy('product_name', DB::raw('COALESCE(variant, "-")'))
                ->orderBy('product_name')
                ->orderBy('variant_label')
                ->get();
        }

        $variantBreakdown = IthingsOrderItem::query()
            ->selectRaw('variant, SUM(quantity) as total_qty')
            ->whereHas('order', function ($q) use ($batchFilter): void {
                $q->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                    ->when($batchFilter, fn ($sub) => $sub->where('batch_id', (int) $batchFilter));
            })
            ->groupBy('variant')
            ->get()
            ->groupBy(fn ($row): string => trim((string) ($row->variant ?? '')) !== '' ? trim((string) $row->variant) : 'Tanpa Varian')
            ->map(fn ($group, $label) => (object) [
                'variant_label' => $label,
                'total_qty' => (int) $group->sum('total_qty'),
            ])
            ->sortByDesc('total_qty')
            ->take(10)
            ->values();

        $totalActivePcs = (int) IthingsOrderItem::query()
            ->whereHas('order', function ($q) use ($batchFilter): void {
                $q->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                    ->when($batchFilter, fn ($sub) => $sub->where('batch_id', (int) $batchFilter));
            })
            ->sum('quantity');

        return view('dashboard.admin.ithings.orders-index', [
            'orders' => $orders,
            'batches' => $batches,
            'activeBatch' => $activeBatch,
            'stats' => $stats,
            'variantBreakdown' => $variantBreakdown,
            'totalActivePcs' => $totalActivePcs,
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
            'waReadyText' => $settingsService->buildOrderFollowUpText($ithingsOrder, 'ready'),
        ]);
    }

    public function update(Request $request, IthingsOrder $ithingsOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(IthingsOrderStatus::class)],
            'payment_status' => ['required', Rule::enum(IthingsPaymentStatus::class)],
            'payment_method' => ['nullable', 'string', Rule::in(['qris', 'cash', 'tunai'])],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'batch_id' => ['nullable', 'exists:ithings_batches,id'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $emailNotice = DB::transaction(function () use ($ithingsOrder, $validated): ?array {
            $order = IthingsOrder::query()->with(['items', 'batch'])->lockForUpdate()->findOrFail($ithingsOrder->id);
            $previousStatus = $order->status;
            $previousPaymentStatus = $order->payment_status;
            $previousTracking = trim((string) ($order->tracking_number ?? ''));
            $newStatus = IthingsOrderStatus::from($validated['status']);
            $newPaymentStatus = IthingsPaymentStatus::from($validated['payment_status']);
            $newTracking = filled($validated['tracking_number'] ?? null) ? trim((string) $validated['tracking_number']) : null;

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
                        if ($product->stock < $item->quantity) {
                            throw ValidationException::withMessages([
                                'status' => "Pesanan tidak dapat diaktifkan kembali karena stok \"{$product->name}\" tidak mencukupi (tersisa {$product->stock}).",
                            ]);
                        }
                        $product->decrement('stock', $item->quantity);
                    }
                }
                if ($order->promo_id) {
                    $promo = IthingsPromo::query()->lockForUpdate()->find($order->promo_id);
                    if ($promo) {
                        if ($promo->max_uses !== null && $promo->used_count >= $promo->max_uses) {
                            throw ValidationException::withMessages([
                                'status' => "Pesanan tidak dapat diaktifkan kembali karena kuota promo {$promo->code} sudah habis.",
                            ]);
                        }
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
                'payment_status' => $newPaymentStatus,
                'payment_method' => filled($validated['payment_method'] ?? null) ? trim((string) $validated['payment_method']) : null,
                'shipping_cost' => $shippingCost,
                'total_amount' => $totalAmount,
                'tracking_number' => $newTracking,
                'batch_id' => $validated['batch_id'] ?? null,
                'admin_notes' => $validated['admin_notes'] ?? null,
                'contacted_at' => $contactedAt,
                'picked_up_at' => $pickedUpAt,
            ]);

            if (! filled($order->buyer_email)) {
                return null;
            }

            if ($newStatus !== $previousStatus && $newStatus === IthingsOrderStatus::Cancelled) {
                return [
                    'order' => $order->fresh(['items', 'batch']),
                    'headline' => 'Pesanan Dibatalkan',
                    'message' => 'Pesanan iThings kamu telah dibatalkan oleh admin. Jika ada pertanyaan, silakan hubungi narahubung iThings melalui WhatsApp.',
                ];
            }

            if ($newTracking !== null && $newTracking !== $previousTracking) {
                return [
                    'order' => $order->fresh(['items', 'batch']),
                    'headline' => 'Pesanan Dikirim',
                    'message' => "Pesanan iThings kamu telah dikirim melalui ekspedisi dengan nomor resi {$newTracking}.",
                ];
            }

            if ($newStatus !== $previousStatus && $newStatus === IthingsOrderStatus::ReadyPickup) {
                return [
                    'order' => $order->fresh(['items', 'batch']),
                    'headline' => 'Siap Diambil',
                    'message' => 'Pesanan iThings kamu sudah siap diambil! Cek jadwal dan lokasi pengambilan di bawah ini.',
                ];
            }

            if ($newStatus !== $previousStatus && $newStatus === IthingsOrderStatus::Shipped) {
                return [
                    'order' => $order->fresh(['items', 'batch']),
                    'headline' => 'Pesanan Dikirim',
                    'message' => 'Pesanan iThings kamu sudah diserahkan ke pihak ekspedisi untuk pengiriman.',
                ];
            }

            if ($newStatus !== $previousStatus && $newStatus === IthingsOrderStatus::Completed) {
                return [
                    'order' => $order->fresh(['items', 'batch']),
                    'headline' => 'Pesanan Selesai',
                    'message' => 'Pesanan iThings kamu telah ditandai selesai. Terima kasih telah mendukung HIMATIF UNEJ!',
                ];
            }

            if ($newPaymentStatus !== $previousPaymentStatus && $newPaymentStatus === IthingsPaymentStatus::Paid) {
                return [
                    'order' => $order->fresh(['items', 'batch']),
                    'headline' => 'Pembayaran Terverifikasi',
                    'message' => 'Pembayaran untuk pesanan iThings kamu telah kami terima dan verifikasi. Pesanan kamu segera kami proses.',
                ];
            }

            return null;
        });

        if ($emailNotice !== null) {
            $this->sendStatusUpdateMail($emailNotice['order'], $emailNotice['headline'], $emailNotice['message']);
        }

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

            return ['ok' => true, 'code' => $order->order_code, 'already' => false, 'order' => $order->fresh(['items', 'batch'])];
        });

        if (! $result['ok']) {
            return back()->with([
                'type' => 'error',
                'message' => 'Pesanan yang dibatalkan tidak dapat ditandai selesai.',
            ]);
        }

        if (! ($result['already'] ?? true) && isset($result['order']) && filled($result['order']->buyer_email)) {
            $this->sendStatusUpdateMail(
                $result['order'],
                'Pesanan Selesai',
                'Pesanan iThings kamu telah ditandai selesai / sudah diambil. Terima kasih telah berbelanja di iThings HIMATIF!'
            );
        }

        return back()->with([
            'type' => 'success',
            'message' => "Pesanan {$result['code']} ditandai selesai / sudah diambil.",
        ]);
    }

    private function sendStatusUpdateMail(IthingsOrder $order, string $headline, string $message): void
    {
        try {
            Mail::to((string) $order->buyer_email)->send(new IthingsOrderStatusUpdatedMail($order, $headline, $message));
        } catch (\Throwable $e) {
            Log::warning('Failed to send iThings order status update email.', [
                'order_code' => $order->order_code,
                'email' => $order->buyer_email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function paymentProof(IthingsOrder $ithingsOrder): StreamedResponse
    {
        $disk = $ithingsOrder->resolvePaymentProofDisk();
        abort_unless(
            $disk !== null && filled($ithingsOrder->payment_proof_path),
            404,
            'Bukti pembayaran tidak ditemukan.'
        );

        $filename = basename((string) $ithingsOrder->payment_proof_path);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $headers = ['X-Content-Type-Options' => 'nosniff'];

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $headers['Content-Security-Policy'] = "default-src 'none'; sandbox";

            return Storage::disk($disk)->response($ithingsOrder->payment_proof_path, $filename, $headers);
        }

        return Storage::disk($disk)->download($ithingsOrder->payment_proof_path, $filename, $headers);
    }

    public function exportCsv(Request $request, SimpleXlsxExportService $xlsx): StreamedResponse
    {
        $viewMode = (string) $request->query('view', 'all');
        $search = trim((string) $request->query('q', ''));
        $batchFilter = $request->query('batch_id');
        $statusFilter = (string) $request->query('status', '');
        $paymentFilter = (string) $request->query('payment_status', '');
        $deliveryFilter = (string) $request->query('delivery_method', '');

        $orders = IthingsOrder::query()
            ->with(['items', 'batch'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('order_code', 'like', "%{$search}%")
                        ->orWhere('buyer_name', 'like', "%{$search}%")
                        ->orWhere('buyer_whatsapp', 'like', "%{$search}%")
                        ->orWhere('buyer_nim', 'like', "%{$search}%");
                });
            })
            ->when($batchFilter, fn ($q) => $q->where('batch_id', (int) $batchFilter))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($paymentFilter !== '', fn ($q) => $q->where('payment_status', $paymentFilter))
            ->when($deliveryFilter !== '', fn ($q) => $q->where('delivery_method', $deliveryFilter))
            ->when($viewMode === 'pickup', function ($q): void {
                $q->where('delivery_method', 'pickup')
                    ->where('status', '!=', IthingsOrderStatus::Cancelled->value);
            })
            ->latest('id')
            ->get();

        $headers = [
            'No',
            'Kode Pesanan',
            'Tanggal Pesan',
            'Batch PO',
            'Kategori Pembeli',
            'Nama Pembeli',
            'NIM',
            'Angkatan',
            'Instansi / Asal',
            'No. WhatsApp',
            'Email',
            'Metode Penerimaan',
            'Alamat Pengiriman',
            'No. Resi',
            'Rincian Produk',
            'Total Qty',
            'Subtotal Produk (Rp)',
            'Diskon Promo (Rp)',
            'Ongkos Kirim (Rp)',
            'Total Akhir (Rp)',
            'Metode Bayar',
            'Status Bayar',
            'Bukti Bayar',
            'Status Pesanan',
            'Catatan Pembeli',
        ];

        $rows = [];
        $sumQty = 0;
        $sumSubtotal = 0.0;
        $sumDiscount = 0.0;
        $sumShipping = 0.0;
        $sumTotal = 0.0;

        foreach ($orders as $index => $order) {
            $orderQty = (int) $order->items->sum('quantity');
            $itemsText = $order->items
                ->map(function ($item): string {
                    $line = "- {$item->product_name}";
                    if (filled($item->variant)) {
                        $line .= " ({$item->variant})";
                    }
                    $line .= " x{$item->quantity}";
                    if (filled($item->item_notes)) {
                        $line .= " [Catatan: {$item->item_notes}]";
                    }

                    return $line;
                })
                ->implode("\n");

            $sumQty += $orderQty;
            $sumSubtotal += (float) $order->subtotal;
            $sumDiscount += (float) $order->discount_amount;
            $sumShipping += (float) $order->shipping_cost;
            $sumTotal += (float) $order->total_amount;

            $isShipping = $order->delivery_method === 'shipping';

            $rows[] = [
                ['value' => $index + 1, 'type' => 'int'],
                $order->order_code,
                $order->created_at?->format('d/m/Y H:i') ?? '-',
                $order->batch?->name ?? '-',
                $order->buyerTypeLabel(),
                $order->buyer_name,
                $order->buyer_nim ?: '-',
                $order->buyer_angkatan ?: '-',
                $order->buyer_affiliation ?: '-',
                $order->buyer_whatsapp,
                $order->buyer_email ?: '-',
                $order->deliveryMethodLabel(),
                $isShipping ? ($order->fullShippingAddress() ?: '-') : '-',
                $isShipping ? ($order->tracking_number ?: '-') : '-',
                $itemsText !== '' ? $itemsText : '-',
                ['value' => $orderQty, 'type' => 'int'],
                ['value' => (float) $order->subtotal, 'type' => 'currency'],
                ['value' => (float) $order->discount_amount, 'type' => 'currency'],
                ['value' => (float) $order->shipping_cost, 'type' => 'currency'],
                ['value' => (float) $order->total_amount, 'type' => 'currency'],
                $order->paymentMethodLabel(),
                $order->payment_status->label(),
                $order->payment_proof_path ? 'Ada' : 'Belum',
                $order->status->label(),
                $order->buyer_notes ?: '-',
            ];
        }

        $totalRow = array_fill(0, count($headers), '');
        $totalRow[1] = 'TOTAL ('.count($orders).' Pesanan)';
        $totalRow[15] = ['value' => $sumQty, 'type' => 'int'];
        $totalRow[16] = ['value' => $sumSubtotal, 'type' => 'currency'];
        $totalRow[17] = ['value' => $sumDiscount, 'type' => 'currency'];
        $totalRow[18] = ['value' => $sumShipping, 'type' => 'currency'];
        $totalRow[19] = ['value' => $sumTotal, 'type' => 'currency'];

        $batchLabel = $batchFilter
            ? (IthingsBatch::query()->find((int) $batchFilter)?->name ?? 'Batch #'.$batchFilter)
            : 'Semua Batch';

        return $xlsx->download(
            filename: 'pesanan-ithings-'.now()->format('Ymd-His').'.xlsx',
            sheetTitle: 'Pesanan iThings',
            reportHeading: 'LAPORAN DATA PESANAN iTHINGS HIMATIF UNEJ',
            metaLines: [
                'Diekspor pada: '.now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                'Filter: '.$batchLabel.' | Metode: '.($deliveryFilter !== '' ? $deliveryFilter : 'Semua').' | Status: '.($statusFilter !== '' ? $statusFilter : 'Semua').' | Bayar: '.($paymentFilter !== '' ? $paymentFilter : 'Semua'),
            ],
            headers: $headers,
            rows: $rows,
            totalRow: $totalRow,
        );
    }

    public function exportProductionRecapCsv(Request $request, SimpleXlsxExportService $xlsx): StreamedResponse
    {
        $batchFilter = $request->query('batch_id');
        $paymentFilter = (string) $request->query('payment_status', '');
        $statusFilter = (string) $request->query('status', '');
        $deliveryFilter = (string) $request->query('delivery_method', '');

        $rowsData = IthingsOrderItem::query()
            ->selectRaw('product_name, COALESCE(variant, "-") as variant_label, SUM(quantity) as total_qty, SUM(subtotal) as total_amount, COUNT(DISTINCT order_id) as order_count')
            ->whereHas('order', function ($q) use ($batchFilter, $paymentFilter, $statusFilter, $deliveryFilter): void {
                $q->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                    ->when($batchFilter, fn ($sub) => $sub->where('batch_id', (int) $batchFilter))
                    ->when($statusFilter !== '', fn ($sub) => $sub->where('status', $statusFilter))
                    ->when($paymentFilter !== '', fn ($sub) => $sub->where('payment_status', $paymentFilter))
                    ->when($deliveryFilter !== '', fn ($sub) => $sub->where('delivery_method', $deliveryFilter));
            })
            ->groupBy('product_name', DB::raw('COALESCE(variant, "-")'))
            ->orderBy('product_name')
            ->orderBy('variant_label')
            ->get();

        $headers = [
            'No',
            'Nama Produk',
            'Ukuran / Varian',
            'Jumlah Pesanan',
            'Total Pcs',
            'Estimasi Nilai (Rp)',
        ];

        $rows = [];
        $sumQty = 0;
        $sumAmount = 0.0;

        foreach ($rowsData as $index => $row) {
            $qty = (int) $row->total_qty;
            $amt = (float) $row->total_amount;
            $sumQty += $qty;
            $sumAmount += $amt;

            $rows[] = [
                ['value' => $index + 1, 'type' => 'int'],
                $row->product_name,
                $row->variant_label,
                ['value' => (int) $row->order_count, 'type' => 'int'],
                ['value' => $qty, 'type' => 'int'],
                ['value' => $amt, 'type' => 'currency'],
            ];
        }

        $totalRow = [
            '',
            'GRAND TOTAL',
            count($rows).' Varian',
            '',
            ['value' => $sumQty, 'type' => 'int'],
            ['value' => $sumAmount, 'type' => 'currency'],
        ];

        $batchLabel = $batchFilter
            ? (IthingsBatch::query()->find((int) $batchFilter)?->name ?? 'Batch #'.$batchFilter)
            : 'Semua Batch';

        return $xlsx->download(
            filename: 'rekap-produksi-ithings-'.now()->format('Ymd-His').'.xlsx',
            sheetTitle: 'Rekap Produksi',
            reportHeading: 'REKAP PRODUKSI VENDOR iTHINGS HIMATIF UNEJ',
            metaLines: [
                'Diekspor pada: '.now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB (Pesanan dibatalkan tidak dihitung)',
                'Filter: '.$batchLabel.' | Status: '.($statusFilter !== '' ? $statusFilter : 'Semua Aktif').' | Bayar: '.($paymentFilter !== '' ? $paymentFilter : 'Semua'),
            ],
            headers: $headers,
            rows: $rows,
            totalRow: $totalRow,
        );
    }

    public function destroy(Request $request, IthingsOrder $ithingsOrder): RedirectResponse
    {
        abort_unless($request->user()?->canManageCriticalSystem(), 403, 'Hanya Admin, Kasubdiv PEMTEK, atau Kadiv MEDIATEK yang dapat menghapus data pesanan.');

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

        ActivityLogger::record('ithings_order.delete', "Menghapus pesanan iThings {$code}.", $ithingsOrder);

        if (filled($proofPath)) {
            PrivateStorage::delete($proofPath);
        }

        return redirect()->route('dashboard.admin.ithings-orders.index')->with([
            'type' => 'success',
            'message' => "Pesanan {$code} berhasil dihapus.",
        ]);
    }
}
