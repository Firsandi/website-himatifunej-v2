<?php

namespace App\Http\Controllers\Frontpage;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\IthingsBatch;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Services\IthingsSettingsService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $categories = IthingsCategory::query()->orderBy('name')->get();
        $carouselProducts = IthingsProduct::query()->available()->latest('id')->take(20)->get();
        $activeBatch = IthingsBatch::query()->active()->latest('id')->first();
        $storeSettings = $settingsService->get();

        $products = IthingsProduct::query()
            ->with('category')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($categoryId, fn ($q) => $q->where('category_id', (int) $categoryId))
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        return view('frontpage.modules.ithings-index', compact(
            'products',
            'categories',
            'carouselProducts',
            'search',
            'categoryId',
            'activeBatch',
            'storeSettings'
        ));
    }

    public function show(string $slug, IthingsSettingsService $settingsService): View
    {
        $product = IthingsProduct::query()
            ->with('category')
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedProducts = IthingsProduct::query()
            ->available()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->latest('id')
            ->take(4)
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
            ]);

        return view('frontpage.modules.ithings-checkout', compact(
            'activeBatch',
            'storeSettings',
            'availableProducts'
        ));
    }

    public function storeOrder(
        Request $request,
        IthingsSettingsService $settingsService,
        NotificationService $notificationService
    ): RedirectResponse {
        // Simple anti-spam honeypot
        if (filled($request->input('website'))) {
            abort(422, 'Permintaan tidak valid.');
        }

        $storeSettings = $settingsService->get();
        if (! $storeSettings['is_open']) {
            return back()->withInput()->withErrors([
                'store' => 'Mohon maaf, pemesanan iThings sedang ditutup sementara.',
            ]);
        }

        $validated = $request->validate([
            'buyer_type' => ['required', 'in:ti,umum'],
            'buyer_name' => ['required', 'string', 'max:150'],
            'buyer_whatsapp' => ['required', 'string', 'max:30'],
            'buyer_email' => ['nullable', 'email', 'max:150'],
            'buyer_nim' => ['nullable', 'string', 'max:30'],
            'buyer_angkatan' => ['nullable', 'string', 'max:10'],
            'buyer_affiliation' => ['nullable', 'string', 'max:150'],
            'delivery_method' => ['required', 'in:pickup,shipping'],
            'shipping_address' => ['required_if:delivery_method,shipping', 'nullable', 'string', 'max:1000'],
            'shipping_city' => ['required_if:delivery_method,shipping', 'nullable', 'string', 'max:150'],
            'shipping_postal_code' => ['nullable', 'string', 'max:20'],
            'courier_preference' => ['nullable', 'string', 'max:50'],
            'buyer_notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:ithings_products,id'],
            'items.*.variant' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.item_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $normalizedWa = $settingsService->normalizeWhatsapp($validated['buyer_whatsapp']);
        if (strlen($normalizedWa) < 9 || strlen($normalizedWa) > 16) {
            throw ValidationException::withMessages([
                'buyer_whatsapp' => 'Masukkan nomor WhatsApp aktif yang valid (contoh: 081234567890).',
            ]);
        }

        $activeBatch = IthingsBatch::query()->active()->latest('id')->first();

        $order = DB::transaction(function () use ($validated, $normalizedWa, $activeBatch): IthingsOrder {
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

                if ($product->order_type === 'ready' && $product->stock !== null) {
                    if ($product->stock < $qty) {
                        throw ValidationException::withMessages([
                            'items' => "Stok untuk \"{$product->name}\" tidak mencukupi (tersisa {$product->stock}).",
                        ]);
                    }
                    $product->decrement('stock', $qty);
                }

                // Always trust database price, never client payload
                $unitPrice = (float) $product->price;
                $lineSubtotal = $unitPrice * $qty;
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'variant' => filled($rawItem['variant'] ?? null) ? trim((string) $rawItem['variant']) : null,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $lineSubtotal,
                    'item_notes' => filled($rawItem['item_notes'] ?? null) ? trim((string) $rawItem['item_notes']) : null,
                ];
            }

            $order = IthingsOrder::query()->create([
                'order_code' => IthingsOrder::generateUniqueCode(),
                'batch_id' => $activeBatch?->id,
                'buyer_type' => $validated['buyer_type'],
                'buyer_name' => trim($validated['buyer_name']),
                'buyer_whatsapp' => $normalizedWa,
                'buyer_email' => filled($validated['buyer_email'] ?? null) ? trim((string) $validated['buyer_email']) : null,
                'buyer_nim' => $validated['buyer_type'] === 'ti' && filled($validated['buyer_nim'] ?? null) ? trim((string) $validated['buyer_nim']) : null,
                'buyer_angkatan' => $validated['buyer_type'] === 'ti' && filled($validated['buyer_angkatan'] ?? null) ? trim((string) $validated['buyer_angkatan']) : null,
                'buyer_affiliation' => $validated['buyer_type'] === 'umum' && filled($validated['buyer_affiliation'] ?? null) ? trim((string) $validated['buyer_affiliation']) : null,
                'delivery_method' => $validated['delivery_method'],
                'shipping_address' => $validated['delivery_method'] === 'shipping' ? trim((string) ($validated['shipping_address'] ?? '')) : null,
                'shipping_city' => $validated['delivery_method'] === 'shipping' ? trim((string) ($validated['shipping_city'] ?? '')) : null,
                'shipping_postal_code' => $validated['delivery_method'] === 'shipping' && filled($validated['shipping_postal_code'] ?? null) ? trim((string) $validated['shipping_postal_code']) : null,
                'courier_preference' => $validated['delivery_method'] === 'shipping' && filled($validated['courier_preference'] ?? null) ? trim((string) $validated['courier_preference']) : null,
                'shipping_cost' => 0,
                'buyer_notes' => filled($validated['buyer_notes'] ?? null) ? trim((string) $validated['buyer_notes']) : null,
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'status' => IthingsOrderStatus::Pending,
                'payment_status' => IthingsPaymentStatus::Unpaid,
            ]);

            $order->items()->createMany($preparedItems);

            return $order;
        });

        $recent = session()->get('ithings_recent_orders', []);
        if (! is_array($recent)) {
            $recent = [];
        }
        $recent[] = $order->order_code;
        session()->put('ithings_recent_orders', array_slice(array_unique($recent), -20));

        $notificationService->notifyIthingsOrderCreated($order);

        return redirect()
            ->route('frontpage.ithings.order.success', $order->order_code)
            ->with('clear_ithings_cart', true);
    }

    public function orderSuccess(Request $request, string $orderCode, IthingsSettingsService $settingsService): View|RedirectResponse
    {
        $order = IthingsOrder::query()
            ->with(['items', 'batch'])
            ->where('order_code', Str::upper(trim($orderCode)))
            ->firstOrFail();

        $recent = session()->get('ithings_recent_orders', []);
        $waQuery = preg_replace('/\D+/', '', (string) $request->query('wa', '')) ?? '';
        $authorized = (is_array($recent) && in_array($order->order_code, $recent, true))
            || (strlen($waQuery) === 4 && hash_equals($order->whatsappLast4(), $waQuery));

        if (! $authorized) {
            return redirect()
                ->route('frontpage.ithings.track', ['order_code' => $order->order_code])
                ->with('info', 'Masukkan 4 digit terakhir nomor WhatsApp untuk melihat detail pesanan Anda.');
        }

        return view('frontpage.modules.ithings-order-success', [
            'order' => $order,
            'waAdminUrl' => $settingsService->buildBuyerToAdminOrderUrl($order),
            'storeSettings' => $settingsService->get(),
        ]);
    }

    public function track(Request $request, IthingsSettingsService $settingsService): View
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

        return view('frontpage.modules.ithings-track', [
            'order' => $order,
            'orderCode' => $orderCode,
            'storeSettings' => $settingsService->get(),
            'waAdminUrl' => $order
                ? $settingsService->buildBuyerToAdminOrderUrl($order)
                : $settingsService->buildAdminWhatsappUrl('Halo Admin iThings HIMATIF, saya ingin menanyakan pesanan saya.'),
        ]);
    }

    public function trackLookup(Request $request, IthingsSettingsService $settingsService): View|RedirectResponse
    {
        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:32'],
            'wa_last4' => ['required', 'digits:4'],
        ]);

        $orderCode = Str::upper(trim($validated['order_code']));
        $order = IthingsOrder::query()
            ->with(['items', 'batch'])
            ->where('order_code', $orderCode)
            ->first();

        if (! $order || ! hash_equals($order->whatsappLast4(), $validated['wa_last4'])) {
            return back()
                ->withInput($request->only('order_code'))
                ->withErrors([
                    'order_code' => 'Kode pesanan atau 4 digit terakhir nomor WhatsApp tidak cocok.',
                ]);
        }

        $tracked = session()->get('ithings_tracked_orders', []);
        if (! is_array($tracked)) {
            $tracked = [];
        }
        $tracked[] = $order->order_code;
        session()->put('ithings_tracked_orders', array_slice(array_unique($tracked), -20));

        return view('frontpage.modules.ithings-track', [
            'order' => $order,
            'orderCode' => $order->order_code,
            'storeSettings' => $settingsService->get(),
            'waAdminUrl' => $settingsService->buildBuyerToAdminOrderUrl($order),
        ]);
    }

    public function uploadPaymentProof(
        Request $request,
        string $orderCode,
        NotificationService $notificationService
    ): RedirectResponse {
        $validated = $request->validate([
            'wa_last4' => ['required', 'digits:4'],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $order = IthingsOrder::query()
            ->where('order_code', Str::upper(trim($orderCode)))
            ->firstOrFail();

        if (! hash_equals($order->whatsappLast4(), $validated['wa_last4'])) {
            abort(403, 'Verifikasi nomor WhatsApp tidak sesuai.');
        }

        if ($order->status === IthingsOrderStatus::Cancelled) {
            return back()->withErrors([
                'payment_proof' => 'Pesanan ini telah dibatalkan dan tidak dapat menerima bukti pembayaran.',
            ]);
        }

        if (filled($order->payment_proof_path)) {
            Storage::disk('local')->delete($order->payment_proof_path);
        }

        $path = $request->file('payment_proof')->store('ithings/payment-proofs', 'local');

        $order->update([
            'payment_proof_path' => $path,
            'payment_proof_uploaded_at' => now(),
        ]);

        $notificationService->notifyIthingsPaymentProofUploaded($order);

        return redirect()
            ->route('frontpage.ithings.track', ['order_code' => $order->order_code])
            ->with('success', 'Bukti pembayaran berhasil diunggah. Tim iThings akan segera memverifikasi.');
    }
}
