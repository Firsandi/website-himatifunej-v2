<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\IthingsCategory;
use App\Models\IthingsProduct;
use App\Services\ImageOptimizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IthingsProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $products = IthingsProduct::query()
            ->with('category')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.admin.ithings.products-index', compact('products', 'search'));
    }

    public function create(): View
    {
        return view('dashboard.admin.ithings.products-form', [
            'product' => new IthingsProduct(['status' => true, 'order_type' => 'po']),
            'categories' => IthingsCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:ithings_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'size' => ['nullable', 'string', 'max:255'],
            'order_type' => ['nullable', 'in:po,ready'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'status' => ['nullable', 'boolean'],
        ]);

        $orderType = $validated['order_type'] ?? 'po';
        $photoPath = $request->hasFile('photo')
            ? app(ImageOptimizerService::class)->storeOptimized($request->file('photo'), 'ithings', 1200)
            : null;

        IthingsProduct::query()->create([
            'category_id' => (int) $validated['category_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'photo' => $photoPath,
            'price' => $validated['price'],
            'size' => $validated['size'] ?? null,
            'order_type' => $orderType,
            'stock' => $orderType === 'ready' && isset($validated['stock']) ? (int) $validated['stock'] : null,
            'description' => $validated['description'] ?? null,
            'status' => $request->boolean('status', true),
        ]);

        return redirect()->route('dashboard.admin.ithings-products.index')->with([
            'type' => 'success',
            'message' => 'Produk iThings berhasil ditambahkan.',
        ]);
    }

    public function edit(IthingsProduct $ithingsProduct): View
    {
        return view('dashboard.admin.ithings.products-form', [
            'product' => $ithingsProduct,
            'categories' => IthingsCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, IthingsProduct $ithingsProduct): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:ithings_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'size' => ['nullable', 'string', 'max:255'],
            'order_type' => ['nullable', 'in:po,ready'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'status' => ['nullable', 'boolean'],
        ]);

        $orderType = $validated['order_type'] ?? $ithingsProduct->order_type ?? 'po';
        $photoPath = $ithingsProduct->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = app(ImageOptimizerService::class)->storeOptimized($request->file('photo'), 'ithings', 1200);
        }

        $ithingsProduct->update([
            'category_id' => (int) $validated['category_id'],
            'name' => $validated['name'],
            'photo' => $photoPath,
            'price' => $validated['price'],
            'size' => $validated['size'] ?? null,
            'order_type' => $orderType,
            'stock' => $orderType === 'ready' && isset($validated['stock']) ? (int) $validated['stock'] : null,
            'description' => $validated['description'] ?? null,
            'status' => $request->boolean('status'),
        ]);

        return redirect()->route('dashboard.admin.ithings-products.index')->with([
            'type' => 'success',
            'message' => 'Produk iThings berhasil diperbarui.',
        ]);
    }

    public function destroy(IthingsProduct $ithingsProduct): RedirectResponse
    {
        if ($ithingsProduct->photo) {
            Storage::disk('public')->delete($ithingsProduct->photo);
        }

        $ithingsProduct->delete();

        return redirect()->route('dashboard.admin.ithings-products.index')->with([
            'type' => 'success',
            'message' => 'Produk iThings berhasil dihapus.',
        ]);
    }
}
