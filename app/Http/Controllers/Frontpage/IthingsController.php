<?php

namespace App\Http\Controllers\Frontpage;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Http\Controllers\Controller;
use App\Mail\IthingsOrderConfirmationMail;
use App\Models\IthingsBatch;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Models\IthingsPromo;
use App\Models\PortalNotification;
use App\Services\IthingsPromoService;
use App\Services\IthingsSettingsService;
use App\Services\NotificationService;
use App\Support\PrivateStorage;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IthingsController extends Controller
{
    public function index(Request $request, IthingsSettingsService $settingsService): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category');
        $orderType = in_array($request->query('order_type'), ['po', 'ready'], true) ? (string) $request->query('order_type') : '';
        $sort = in_array($request->query('sort'), ['latest', 'popular', 'price_asc', 'price_desc'], true)
            ? (string) $request->query('sort')
            : 'latest';

        $categories = IthingsCategory::query()->orderBy('name')->get();
        $carouselProducts = IthingsProduct::query()->available()->latest('id')->take(20)->get();
        $activeBatch = IthingsBatch::query()->active()->latest('id')->first();
        $storeSettings = $settingsService->get();

        $productsQuery = IthingsProduct::query()
            ->with('category')
            ->withSum([
                'orderItems as sold_count' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('status', '!=', IthingsOrderStatus::Cancelled->value)),
            ], 'quantity')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($categoryId, fn ($q) => $q->where('category_id', (int) $categoryId))
            ->when($orderType !== '', fn ($q) => $q->where('order_type', $orderType));

        match ($sort) {
            'price_asc' => $productsQuery->orderBy('price')->orderByDesc('id'),
            'price_desc' => $productsQuery->orderByDesc('price')->orderByDesc('id'),
            'popular' => $productsQuery->orderByDesc('sold_count')->orderByDesc('id'),
            default => $productsQuery->latest('id'),
        };

        $products = $productsQuery->paginate(9)->withQueryString();

        return view('frontpage.modules.ithings-index', compact(
            'products',
            'categories',
            'carouselProducts',
            'search',
            'categoryId',
            'orderType',
            'sort',
            'activeBatch',
            'storeSettings'
        ));
    }

    public function show(string $slug, IthingsSettingsService $settingsService): View
    {
        $product = IthingsProduct::query()
            ->with('category')
            ->withSum([
                'orderItems as sold_count' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('status', '!=', IthingsOrderStatus::Cancelled->value)),
            ], 'quantity')
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedProducts = IthingsProduct::query()
            ->available()
            ->where('id', '!=', $product->id)
            ->latest('id')
            ->get();

        $activeBatch = IthingsBatch::query()->active()->latest('id')->first();
        $storeSettings = $settingsService->get();

        return view('frontpage.modules.ithings-show', compact(
            'product',
            'relatedProducts',
            'activeBatch',
            'storeSettings'
        ));
    }

    public function checkout(IthingsSettingsService $settingsService): View
    {
        $activeBatch = IthingsBatch::query()->active()->latest('id')->first();
        $storeSettings = $settingsService->get();

        $availableProducts = IthingsProduct::query()
            ->available()
            ->get()
            ->keyBy('id')
            ->map(fn (IthingsProduct $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => (float) $product->price,
                'order_type' => $product->order_type,
                'stock' => $product->stock,
                'photo_url' => $product->photo
                    ? asset('storage/'.$product->photo)
                    : asset('img/placeholder/product-image-default.svg'),
                'available' => $product->isAvailableForOrder(),
                'variant_options' => $product->variant_options,
                'option_groups' => $product->normalizedOptionGroups(),
            ]);

        $idempotencyKey = (string) Str::uuid();

        return view('frontpage.modules.ithings-checkout', compact(
            'activeBatch',
            'storeSettings',
            'availableProducts',
            'idempotencyKey'
        ));
    }

    public function checkPromo(
        Request $request,
        IthingsPromoService $promoService,
        IthingsSettingsService $settingsService
    ): JsonResponse {
        $validated = $request->validate([
            'promo_code' => ['required', 'string', 'max:40'],
            'buyer_type' => ['nullable', 'in:ti,umum'],
            'buyer_whatsapp' => ['nullable', 'string', 'max:30'],
            'buyer_nim' => ['nullable', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:ithings_products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.variant' => ['nullable', 'string', 'max:255'],
            'items.*.selected_options' => ['nullable', 'array'],
        ]);

        // Compute subtotal strictly from database prices + server-validated option surcharges
        $subtotal = 0.0;
        foreach ($validated['items'] as $rawItem) {
            $product = IthingsProduct::query()->find((int) $rawItem['product_id']);
            if ($product && $product->status) {
                $resolved = $product->resolveSelectedOptions(
                    is_array($rawItem['selected_options'] ?? null) ? $rawItem['selected_options'] : [],
                    $rawItem['variant'] ?? null
                );
                $subtotal += $resolved['unit_price'] * (int) $rawItem['quantity'];
            }
        }

        $normalizedWa = filled($validated['buyer_whatsapp'] ?? null)
            ? $settingsService->normalizeWhatsapp((string) $validated['buyer_whatsapp'])
            : null;

        $result = $promoService->evaluate(
            rawCode: $validated['promo_code'],
            subtotal: $subtotal,
            buyerType: $validated['buyer_type'] ?? 'ti',
            normalizedWhatsapp: $normalizedWa ?: null,
            buyerNim: $validated['buyer_nim'] ?? null,
        );

        return response()->json([
            'valid' => $result['valid'],
            'code' => $result['valid'] ? $result['promo']?->code : null,
            'promo_name' => $result['valid'] ? $result['promo']?->name : null,
            'subtotal' => $subtotal,
            'discount' => $result['valid'] ? $result['discount'] : 0.0,
            'discount_formatted' => 'Rp '.number_format($result['valid'] ? $result['discount'] : 0.0, 0, ',', '.'),
            'net_total' => max(0.0, $subtotal - ($result['valid'] ? $result['discount'] : 0.0)),
            'net_total_formatted' => 'Rp '.number_format(max(0.0, $subtotal - ($result['valid'] ? $result['discount'] : 0.0)), 0, ',', '.'),
            'message' => $result['valid'] ? $result['message'] : IthingsPromoService::GENERIC_INVALID_MESSAGE,
        ], $result['valid'] ? 200 : 422);
    }

    public function checkoutPreview(
        Request $request,
        IthingsSettingsService $settingsService,
        IthingsPromoService $promoService,
    ): RedirectResponse {
        if (filled($request->input('website'))) {
            return redirect()->route('frontpage.ithings.index');
        }

        $storeSettings = $settingsService->get();
        if (! $storeSettings['is_open']) {
            return back()->withInput()->withErrors([
                'store' => 'Mohon maaf, pemesanan iThings sedang ditutup sementara.',
            ]);
        }

        $validated = $this->validateCheckoutPayload($request, $settingsService);
        $normalizedWa = $settingsService->normalizeWhatsapp($validated['buyer_whatsapp']);
        $paymentMethod = $validated['delivery_method'] === 'shipping'
            ? 'qris'
            : (($validated['payment_method'] ?? 'qris') === 'cash' ? 'cash' : 'qris');

        $subtotal = 0.0;
        $previewItems = [];
        $cumulativeReadyQty = [];

        foreach ($validated['items'] as $rawItem) {
            $product = IthingsProduct::query()->findOrFail((int) $rawItem['product_id']);
            $qty = (int) $rawItem['quantity'];

            if (! $product->status) {
                return back()->withInput()->withErrors([
                    'items' => "Produk \"{$product->name}\" saat ini sedang tidak tersedia.",
                ]);
            }

            $resolved = $product->resolveSelectedOptions(
                is_array($rawItem['selected_options'] ?? null) ? $rawItem['selected_options'] : [],
                $rawItem['variant'] ?? null
            );

            if ($resolved['errors'] !== []) {
                return back()->withInput()->withErrors([
                    'items' => $resolved['errors'][0],
                ]);
            }

            if ($product->order_type === 'ready' && $product->stock !== null) {
                $cumulativeReadyQty[$product->id] = ($cumulativeReadyQty[$product->id] ?? 0) + $qty;
                if ($product->stock < $cumulativeReadyQty[$product->id]) {
                    return back()->withInput()->withErrors([
                        'items' => "Stok untuk \"{$product->name}\" tidak mencukupi (tersisa {$product->stock}).",
                    ]);
                }
            }

            $unitPrice = $resolved['unit_price'];
            $lineSubtotal = $unitPrice * $qty;
            $subtotal += $lineSubtotal;

            $previewItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'variant' => $resolved['variant_summary'],
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'subtotal' => $lineSubtotal,
                'item_notes' => filled($rawItem['item_notes'] ?? null) ? trim((string) $rawItem['item_notes']) : null,
            ];
        }

        $discountAmount = 0.0;
        if (filled($validated['promo_code'] ?? null)) {
            $eval = $promoService->evaluate(
                rawCode: (string) $validated['promo_code'],
                subtotal: $subtotal,
                buyerType: $validated['buyer_type'],
                normalizedWhatsapp: $normalizedWa,
                buyerNim: $validated['buyer_type'] === 'ti' ? ($validated['buyer_nim'] ?? null) : null,
                forUpdate: false,
            );

            if (! $eval['valid'] || ! $eval['promo']) {
                return back()->withInput()->withErrors([
                    'promo_code' => $eval['message'],
                ]);
            }

            $discountAmount = (float) $eval['discount'];
        }

        $validated['payment_method'] = $paymentMethod;

        session()->put('ithings_pending_checkout', [
            'payload' => $validated,
            'preview_items' => $previewItems,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'total_amount' => max(0.0, $subtotal - $discountAmount),
            'payment_method' => $paymentMethod,
            'checkout_source' => $request->input('checkout_source') === 'direct' ? 'direct' : 'cart',
        ]);

        return redirect()->route('frontpage.ithings.payment');
    }

    public function paymentPage(IthingsSettingsService $settingsService): View|RedirectResponse
    {
        $draft = session()->get('ithings_pending_checkout');
        if (! is_array($draft) || empty($draft['payload'])) {
            return redirect()
                ->route('frontpage.ithings.checkout')
                ->with('info', 'Sesi checkout belum ada atau sudah berakhir. Silakan isi form pemesanan terlebih dahulu.');
        }

        return view('frontpage.modules.ithings-payment', [
            'draft' => $draft,
            'storeSettings' => $settingsService->get(),
            'activeBatch' => IthingsBatch::query()->active()->latest('id')->first(),
        ]);
    }

    public function placeDraftOrder(
        Request $request,
        IthingsSettingsService $settingsService,
        IthingsPromoService $promoService,
        NotificationService $notificationService,
    ): RedirectResponse {
        $storeSettings = $settingsService->get();
        if (! $storeSettings['is_open']) {
            return redirect()
                ->route('frontpage.ithings.checkout')
                ->withErrors([
                    'store' => 'Mohon maaf, pemesanan iThings sedang ditutup sementara.',
                ]);
        }

        $draft = session()->get('ithings_pending_checkout');
        if (! is_array($draft) || empty($draft['payload'])) {
            return redirect()
                ->route('frontpage.ithings.checkout')
                ->with('info', 'Sesi pembayaran sudah berakhir. Silakan ulangi pemesanan.');
        }

        $request->validate([
            'payment_proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'payment_proof.image' => 'Bukti pembayaran harus berupa gambar (JPG, PNG, atau WebP).',
            'payment_proof.max' => 'Ukuran gambar bukti pembayaran maksimal 3 MB.',
        ]);

        $payload = $draft['payload'];
        $proofFile = $request->hasFile('payment_proof') ? $request->file('payment_proof') : null;
        $isDuplicate = false;

        try {
            $order = $this->persistValidatedOrder(
                $payload,
                $settingsService,
                $promoService,
                $notificationService,
                $proofFile,
                $isDuplicate
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $isDirect = ($draft['checkout_source'] ?? 'cart') === 'direct';
        session()->forget('ithings_pending_checkout');

        if ($isDuplicate) {
            $recent = session()->get('ithings_recent_orders', []);
            if (! is_array($recent) || ! in_array($order->order_code, $recent, true)) {
                return redirect()
                    ->route('frontpage.ithings.index')
                    ->withErrors(['order' => 'Permintaan pesanan duplikat ditolak. Silakan ulangi checkout dari keranjang.']);
            }
        } else {
            $this->rememberRecentOrder($order->order_code);
        }

        return redirect()
            ->route('frontpage.ithings.order.success', $order->order_code)
            ->with($isDirect ? 'clear_ithings_direct' : 'clear_ithings_cart', true);
    }

    public function cancelDraftOrder(): RedirectResponse
    {
        session()->forget('ithings_pending_checkout');

        return redirect()
            ->route('frontpage.ithings.index')
            ->with('info', 'Pemesanan telah dibatalkan. Data pesanan Anda tidak disimpan ke sistem, silakan pilih kembali produk yang diinginkan.');
    }

    public function storeOrder(
        Request $request,
        IthingsSettingsService $settingsService,
        IthingsPromoService $promoService,
        NotificationService $notificationService
    ): RedirectResponse {
        // Silent honeypot check for automated bots
        if (filled($request->input('website'))) {
            return redirect()->route('frontpage.ithings.index');
        }

        $storeSettings = $settingsService->get();
        if (! $storeSettings['is_open']) {
            return back()->withInput()->withErrors([
                'store' => 'Mohon maaf, pemesanan iThings sedang ditutup sementara.',
            ]);
        }

        $validated = $this->validateCheckoutPayload($request, $settingsService);
        $isDuplicate = false;

        $order = $this->persistValidatedOrder(
            $validated,
            $settingsService,
            $promoService,
            $notificationService,
            null,
            $isDuplicate
        );

        if ($isDuplicate) {
            $recent = session()->get('ithings_recent_orders', []);
            if (! is_array($recent) || ! in_array($order->order_code, $recent, true)) {
                return redirect()
                    ->route('frontpage.ithings.index')
                    ->withErrors(['order' => 'Permintaan pesanan duplikat ditolak. Silakan ulangi checkout dari keranjang.']);
            }
        } else {
            $this->rememberRecentOrder($order->order_code);
        }

        return redirect()
            ->route('frontpage.ithings.order.success', $order->order_code)
            ->with('clear_ithings_cart', true);
    }

    private function validateCheckoutPayload(Request $request, IthingsSettingsService $settingsService): array
    {
        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'buyer_type' => ['required', 'in:ti,umum'],
            'buyer_name' => ['required', 'string', 'max:150'],
            'buyer_whatsapp' => ['required', 'string', 'max:30'],
            'buyer_email' => ['required', 'email', 'max:150'],
            'buyer_nim' => ['nullable', 'string', 'max:30'],
            'buyer_angkatan' => ['nullable', 'string', 'max:10'],
            'buyer_affiliation' => ['nullable', 'string', 'max:150'],
            'delivery_method' => ['required', 'in:pickup,shipping'],
            'payment_method' => ['nullable', 'in:qris,cash'],
            'shipping_province' => ['required_if:delivery_method,shipping', 'nullable', 'string', 'max:100'],
            'shipping_city' => ['required_if:delivery_method,shipping', 'nullable', 'string', 'max:100'],
            'shipping_district' => ['required_if:delivery_method,shipping', 'nullable', 'string', 'max:100'],
            'shipping_village' => ['required_if:delivery_method,shipping', 'nullable', 'string', 'max:100'],
            'shipping_postal_code' => ['required_if:delivery_method,shipping', 'nullable', 'digits:5'],
            'shipping_address' => ['required_if:delivery_method,shipping', 'nullable', 'string', 'max:500'],
            'shipping_landmark' => ['nullable', 'string', 'max:255'],
            'shipping_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'shipping_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'courier_preference' => ['nullable', 'string', 'max:50'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'buyer_notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:ithings_products,id'],
            'items.*.variant' => ['nullable', 'string', 'max:255'],
            'items.*.selected_options' => ['nullable', 'array'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.item_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $normalizedWa = $settingsService->normalizeWhatsapp($validated['buyer_whatsapp']);
        if (strlen($normalizedWa) < 9 || strlen($normalizedWa) > 16) {
            throw ValidationException::withMessages([
                'buyer_whatsapp' => 'Masukkan nomor WhatsApp aktif yang valid (contoh: 081234567890).',
            ]);
        }

        return $validated;
    }

    private function persistValidatedOrder(
        array $validated,
        IthingsSettingsService $settingsService,
        IthingsPromoService $promoService,
        NotificationService $notificationService,
        ?UploadedFile $proofFile = null,
        bool &$isDuplicate = false,
    ): IthingsOrder {
        $idempotencyKey = filled($validated['idempotency_key'] ?? null)
            ? trim((string) $validated['idempotency_key'])
            : null;

        if ($idempotencyKey !== null) {
            $existingOrder = IthingsOrder::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existingOrder) {
                $isDuplicate = true;

                return $existingOrder;
            }
        }

        $normalizedWa = $settingsService->normalizeWhatsapp($validated['buyer_whatsapp']);
        $activeBatch = IthingsBatch::query()->active()->latest('id')->first();
        $paymentMethod = $validated['delivery_method'] === 'shipping'
            ? 'qris'
            : (($validated['payment_method'] ?? 'qris') === 'cash' ? 'cash' : 'qris');

        $privateDisk = PrivateStorage::disk();
        $proofPath = $proofFile ? $proofFile->store('ithings/payment-proofs', $privateDisk) : null;

        try {
            $order = DB::transaction(function () use ($validated, $normalizedWa, $activeBatch, $promoService, $idempotencyKey, $paymentMethod, $proofPath, $privateDisk, &$isDuplicate): IthingsOrder {
                if ($idempotencyKey !== null) {
                    $lockedExisting = IthingsOrder::query()
                        ->where('idempotency_key', $idempotencyKey)
                        ->lockForUpdate()
                        ->first();
                    if ($lockedExisting) {
                        $isDuplicate = true;
                        if ($proofPath) {
                            Storage::disk($privateDisk)->delete($proofPath);
                        }

                        return $lockedExisting;
                    }
                }

                $activeUnpaidCount = IthingsOrder::query()
                    ->where('buyer_whatsapp', $normalizedWa)
                    ->where('status', IthingsOrderStatus::Pending->value)
                    ->where('payment_status', IthingsPaymentStatus::Unpaid->value)
                    ->lockForUpdate()
                    ->count();

                if ($activeUnpaidCount >= 3) {
                    throw ValidationException::withMessages([
                        'buyer_whatsapp' => 'Anda sudah memiliki 3 pesanan aktif yang belum dibayar. Selesaikan atau batalkan pesanan sebelumnya terlebih dahulu.',
                    ]);
                }

                $subtotal = 0.0;
                $preparedItems = [];

                foreach ($validated['items'] as $rawItem) {
                    $product = IthingsProduct::query()->lockForUpdate()->findOrFail((int) $rawItem['product_id']);
                    $qty = (int) $rawItem['quantity'];

                    if (! $product->status) {
                        throw ValidationException::withMessages([
                            'items' => "Produk \"{$product->name}\" saat ini sedang tidak tersedia.",
                        ]);
                    }

                    $resolved = $product->resolveSelectedOptions(
                        is_array($rawItem['selected_options'] ?? null) ? $rawItem['selected_options'] : [],
                        $rawItem['variant'] ?? null
                    );

                    if ($resolved['errors'] !== []) {
                        throw ValidationException::withMessages([
                            'items' => $resolved['errors'][0],
                        ]);
                    }

                    if ($product->order_type === 'ready' && $product->stock !== null) {
                        if ($product->stock < $qty) {
                            throw ValidationException::withMessages([
                                'items' => "Stok untuk \"{$product->name}\" tidak mencukupi (tersisa {$product->stock}).",
                            ]);
                        }
                        $product->decrement('stock', $qty);
                    }

                    $unitPrice = $resolved['unit_price'];
                    $lineSubtotal = $unitPrice * $qty;
                    $subtotal += $lineSubtotal;

                    $preparedItems[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'variant' => $resolved['variant_summary'],
                        'unit_price' => $unitPrice,
                        'quantity' => $qty,
                        'subtotal' => $lineSubtotal,
                        'item_notes' => filled($rawItem['item_notes'] ?? null) ? trim((string) $rawItem['item_notes']) : null,
                    ];
                }

                $promo = null;
                $discountAmount = 0.0;
                if (filled($validated['promo_code'] ?? null)) {
                    $eval = $promoService->evaluate(
                        rawCode: (string) $validated['promo_code'],
                        subtotal: $subtotal,
                        buyerType: $validated['buyer_type'],
                        normalizedWhatsapp: $normalizedWa,
                        buyerNim: $validated['buyer_type'] === 'ti' ? ($validated['buyer_nim'] ?? null) : null,
                        forUpdate: true,
                    );

                    if (! $eval['valid'] || ! $eval['promo']) {
                        throw ValidationException::withMessages([
                            'promo_code' => $eval['message'],
                        ]);
                    }

                    $promo = $eval['promo'];
                    $discountAmount = $eval['discount'];
                    $promo->increment('used_count');
                }

                $order = IthingsOrder::query()->create([
                    'order_code' => IthingsOrder::generateUniqueCode(),
                    'idempotency_key' => $idempotencyKey,
                    'batch_id' => $activeBatch?->id,
                    'promo_id' => $promo?->id,
                    'promo_code' => $promo?->code,
                    'buyer_type' => $validated['buyer_type'],
                    'buyer_name' => trim($validated['buyer_name']),
                    'buyer_whatsapp' => $normalizedWa,
                    'buyer_email' => filled($validated['buyer_email'] ?? null) ? trim((string) $validated['buyer_email']) : null,
                    'buyer_nim' => $validated['buyer_type'] === 'ti' && filled($validated['buyer_nim'] ?? null) ? trim((string) $validated['buyer_nim']) : null,
                    'buyer_angkatan' => $validated['buyer_type'] === 'ti' && filled($validated['buyer_angkatan'] ?? null) ? trim((string) $validated['buyer_angkatan']) : null,
                    'buyer_affiliation' => $validated['buyer_type'] === 'umum' && filled($validated['buyer_affiliation'] ?? null) ? trim((string) $validated['buyer_affiliation']) : null,
                    'delivery_method' => $validated['delivery_method'],
                    'payment_method' => $paymentMethod,
                    'shipping_province' => $validated['delivery_method'] === 'shipping' ? trim((string) ($validated['shipping_province'] ?? '')) : null,
                    'shipping_address' => $validated['delivery_method'] === 'shipping' ? trim((string) ($validated['shipping_address'] ?? '')) : null,
                    'shipping_city' => $validated['delivery_method'] === 'shipping' ? trim((string) ($validated['shipping_city'] ?? '')) : null,
                    'shipping_district' => $validated['delivery_method'] === 'shipping' ? trim((string) ($validated['shipping_district'] ?? '')) : null,
                    'shipping_village' => $validated['delivery_method'] === 'shipping' ? trim((string) ($validated['shipping_village'] ?? '')) : null,
                    'shipping_landmark' => $validated['delivery_method'] === 'shipping' && filled($validated['shipping_landmark'] ?? null) ? trim((string) $validated['shipping_landmark']) : null,
                    'shipping_postal_code' => $validated['delivery_method'] === 'shipping' && filled($validated['shipping_postal_code'] ?? null) ? trim((string) $validated['shipping_postal_code']) : null,
                    'shipping_lat' => $validated['delivery_method'] === 'shipping' && filled($validated['shipping_lat'] ?? null) ? (float) $validated['shipping_lat'] : null,
                    'shipping_lng' => $validated['delivery_method'] === 'shipping' && filled($validated['shipping_lng'] ?? null) ? (float) $validated['shipping_lng'] : null,
                    'courier_preference' => $validated['delivery_method'] === 'shipping' && filled($validated['courier_preference'] ?? null) ? trim((string) $validated['courier_preference']) : null,
                    'shipping_cost' => 0,
                    'buyer_notes' => filled($validated['buyer_notes'] ?? null) ? trim((string) $validated['buyer_notes']) : null,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'total_amount' => max(0.0, $subtotal - $discountAmount),
                    'payment_proof_path' => $proofPath,
                    'payment_proof_uploaded_at' => $proofPath ? now() : null,
                    'status' => IthingsOrderStatus::Pending,
                    'payment_status' => IthingsPaymentStatus::Unpaid,
                ]);

                $order->items()->createMany($preparedItems);

                return $order;
            });
        } catch (QueryException $e) {
            if ($proofPath) {
                Storage::disk($privateDisk)->delete($proofPath);
            }

            if ($idempotencyKey !== null && ($e->getCode() === '23000' || str_contains($e->getMessage(), 'idempotency_key'))) {
                $existing = IthingsOrder::query()->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    $isDuplicate = true;

                    return $existing;
                }
            }

            throw $e;
        } catch (\Throwable $e) {
            if ($proofPath) {
                Storage::disk($privateDisk)->delete($proofPath);
            }

            throw $e;
        }

        if (! $isDuplicate) {
            $notificationService->notifyIthingsOrderCreated($order);

            try {
                $order->loadMissing(['items', 'batch']);
                Mail::to($order->buyer_email)->send(new IthingsOrderConfirmationMail($order));
            } catch (\Throwable $e) {
                Log::warning('Failed to send iThings order confirmation email.', [
                    'order_code' => $order->order_code,
                    'email' => $order->buyer_email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $order;
    }

    public function orderSuccess(Request $request, string $orderCode, IthingsSettingsService $settingsService): Response|RedirectResponse
    {
        $order = IthingsOrder::query()
            ->with(['items', 'batch'])
            ->where('order_code', Str::upper(trim($orderCode)))
            ->firstOrFail();

        $recent = session()->get('ithings_recent_orders', []);
        $sessionAuthorized = is_array($recent) && in_array($order->order_code, $recent, true);

        if (! $sessionAuthorized) {
            return redirect()
                ->route('frontpage.ithings.track', ['order_code' => $order->order_code])
                ->with('info', 'Masukkan 4 digit terakhir nomor WhatsApp untuk melihat detail pesanan Anda.');
        }

        return response()
            ->view('frontpage.modules.ithings-order-success', [
                'order' => $order,
                'waAdminUrl' => $settingsService->buildBuyerToAdminOrderUrl($order),
                'storeSettings' => $settingsService->get(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function track(Request $request, IthingsSettingsService $settingsService): Response
    {
        $order = null;
        $orderCode = Str::upper(trim((string) $request->query('order_code', '')));
        $trackedCodes = session()->get('ithings_tracked_orders', []);

        if ($orderCode !== '' && is_array($trackedCodes) && in_array($orderCode, $trackedCodes, true)) {
            $order = IthingsOrder::query()
                ->with(['items', 'batch'])
                ->where('order_code', $orderCode)
                ->first();
        }

        return response()
            ->view('frontpage.modules.ithings-track', [
                'order' => $order,
                'orderCode' => $orderCode,
                'waLast4' => $order?->whatsappLast4() ?? '',
                'storeSettings' => $settingsService->get(),
                'waAdminUrl' => $order
                    ? $settingsService->buildBuyerToAdminOrderUrl($order)
                    : $settingsService->buildAdminWhatsappUrl('Halo Admin iThings HIMATIF, saya ingin menanyakan pesanan saya.'),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function trackLookup(Request $request, IthingsSettingsService $settingsService): Response|RedirectResponse
    {
        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:32'],
            'wa_last4' => ['required', 'digits:4'],
        ]);

        $orderCode = Str::upper(trim($validated['order_code']));
        $throttleKey = 'ithings-order-verify:'.$orderCode;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('order_code', 'wa_last4'))
                ->withErrors([
                    'order_code' => "Terlalu banyak percobaan verifikasi untuk kode pesanan ini. Coba lagi dalam {$seconds} detik.",
                ]);
        }

        $order = IthingsOrder::query()
            ->with(['items', 'batch'])
            ->where('order_code', $orderCode)
            ->first();

        if (! $order || ! hash_equals($order->whatsappLast4(), $validated['wa_last4'])) {
            RateLimiter::hit($throttleKey, 300);

            return back()
                ->withInput($request->only('order_code', 'wa_last4'))
                ->withErrors([
                    'order_code' => 'Kode pesanan atau 4 digit terakhir nomor WhatsApp tidak cocok.',
                ]);
        }

        RateLimiter::clear($throttleKey);

        $tracked = session()->get('ithings_tracked_orders', []);
        if (! is_array($tracked)) {
            $tracked = [];
        }
        $tracked[] = $order->order_code;
        session()->put('ithings_tracked_orders', array_slice(array_unique($tracked), -20));

        return response()
            ->view('frontpage.modules.ithings-track', [
                'order' => $order,
                'orderCode' => $order->order_code,
                'waLast4' => $validated['wa_last4'],
                'storeSettings' => $settingsService->get(),
                'waAdminUrl' => $settingsService->buildBuyerToAdminOrderUrl($order),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function uploadPaymentProof(
        Request $request,
        string $orderCode,
        NotificationService $notificationService
    ): RedirectResponse {
        $validated = $request->validate([
            'wa_last4' => ['nullable', 'digits:4'],
            'redirect_to' => ['nullable', 'in:success,track'],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $order = IthingsOrder::query()
            ->where('order_code', Str::upper(trim($orderCode)))
            ->firstOrFail();

        $recent = session()->get('ithings_recent_orders', []);
        $sessionAuthorized = is_array($recent) && in_array($order->order_code, $recent, true);
        $waAuthorized = false;

        if (! $sessionAuthorized) {
            $throttleKey = 'ithings-order-verify:'.$order->order_code;
            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                abort(429, 'Terlalu banyak percobaan verifikasi untuk pesanan ini. Coba lagi beberapa menit lagi.');
            }

            $waAuthorized = filled($validated['wa_last4'] ?? null)
                && hash_equals($order->whatsappLast4(), (string) $validated['wa_last4']);

            if ($waAuthorized) {
                RateLimiter::clear($throttleKey);
            } else {
                RateLimiter::hit($throttleKey, 300);
            }
        }

        if (! $sessionAuthorized && ! $waAuthorized) {
            abort(403, 'Verifikasi nomor WhatsApp tidak sesuai.');
        }

        if (in_array($order->status, [IthingsOrderStatus::Cancelled, IthingsOrderStatus::Completed], true) || $order->payment_status === IthingsPaymentStatus::Paid) {
            return back()->withErrors([
                'payment_proof' => 'Bukti pembayaran tidak dapat diunggah atau diubah karena pesanan sudah lunas, selesai, atau dibatalkan.',
            ]);
        }

        $privateDisk = PrivateStorage::disk();
        $oldProofPath = $order->payment_proof_path;
        $path = $request->file('payment_proof')->store('ithings/payment-proofs', $privateDisk);

        if (! is_string($path) || $path === '') {
            return back()->withErrors([
                'payment_proof' => 'Gagal menyimpan bukti pembayaran. Silakan coba lagi.',
            ]);
        }

        try {
            DB::transaction(function () use ($order, $path, $oldProofPath): void {
                $locked = IthingsOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                $locked->update([
                    'payment_proof_path' => $path,
                    'payment_proof_uploaded_at' => now(),
                ]);

                if (filled($oldProofPath) && $oldProofPath !== $path) {
                    DB::afterCommit(static function () use ($oldProofPath): void {
                        PrivateStorage::delete($oldProofPath);
                    });
                }
            });
        } catch (\Throwable $e) {
            Storage::disk($privateDisk)->delete($path);

            throw $e;
        }

        $notificationService->notifyIthingsPaymentProofUploaded($order);

        if (($validated['redirect_to'] ?? 'track') === 'success') {
            session()->put("ithings_payment_confirmed_{$order->order_code}", true);

            return redirect()
                ->route('frontpage.ithings.order.success', $order->order_code)
                ->with('success', 'Bukti pembayaran berhasil dikirim dan disimpan. Lanjutkan konfirmasi melalui WhatsApp agar pesanan segera diproses.');
        }

        return redirect()
            ->route('frontpage.ithings.track', ['order_code' => $order->order_code])
            ->with('success', 'Bukti pembayaran berhasil diunggah. Admin akan segera memverifikasi pembayaran Anda.');
    }

    public function confirmOrder(string $orderCode): RedirectResponse
    {
        $order = IthingsOrder::query()
            ->where('order_code', Str::upper(trim($orderCode)))
            ->firstOrFail();

        $recent = session()->get('ithings_recent_orders', []);
        if (! is_array($recent) || ! in_array($order->order_code, $recent, true)) {
            abort(403, 'Sesi pesanan tidak ditemukan.');
        }

        session()->put("ithings_payment_confirmed_{$order->order_code}", true);

        return redirect()
            ->route('frontpage.ithings.order.success', $order->order_code)
            ->with('success', 'Pesanan berhasil disimpan. Silakan lanjutkan konfirmasi melalui WhatsApp ke admin.');
    }

    public function cancelOrder(string $orderCode): RedirectResponse
    {
        $normalizedCode = Str::upper(trim($orderCode));
        $recent = session()->get('ithings_recent_orders', []);
        if (! is_array($recent) || ! in_array($normalizedCode, $recent, true)) {
            abort(403, 'Sesi pesanan tidak ditemukan.');
        }

        $cancelError = DB::transaction(function () use ($normalizedCode): ?string {
            $order = IthingsOrder::query()
                ->with('items')
                ->where('order_code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return null;
            }

            if ($order->status !== IthingsOrderStatus::Pending || $order->payment_status !== IthingsPaymentStatus::Unpaid) {
                return 'Pesanan sudah diproses atau dibayar sehingga tidak dapat dibatalkan langsung. Silakan hubungi admin melalui WhatsApp.';
            }

            foreach ($order->items as $item) {
                $product = IthingsProduct::query()->whereKey($item->product_id)->lockForUpdate()->first();
                if (! $product) {
                    continue;
                }

                if ($product->order_type === 'ready' && $product->stock !== null) {
                    $product->increment('stock', $item->quantity);
                }
            }

            if ($order->promo_id) {
                $promo = IthingsPromo::query()->whereKey($order->promo_id)->lockForUpdate()->first();
                if ($promo && (int) $promo->used_count > 0) {
                    $promo->update([
                        'used_count' => max(0, (int) $promo->used_count - 1),
                    ]);
                }
            }

            if (filled($order->payment_proof_path)) {
                $order->deletePaymentProof();
            }

            PortalNotification::query()
                ->where('related_type', 'ithings_order')
                ->where('related_id', $order->id)
                ->delete();

            $order->items()->delete();
            $order->delete();

            return null;
        });

        if ($cancelError !== null) {
            return back()->withErrors(['order' => $cancelError]);
        }

        session()->put('ithings_recent_orders', array_values(array_diff($recent, [$normalizedCode])));
        session()->forget("ithings_payment_confirmed_{$normalizedCode}");

        return redirect()
            ->route('frontpage.ithings.index')
            ->with('info', "Pesanan {$normalizedCode} telah dibatalkan dan tidak disimpan.");
    }

    private function rememberRecentOrder(string $orderCode): void
    {
        $recent = session()->get('ithings_recent_orders', []);
        if (! is_array($recent)) {
            $recent = [];
        }
        $recent[] = $orderCode;
        session()->put('ithings_recent_orders', array_slice(array_unique($recent), -20));
    }
}
