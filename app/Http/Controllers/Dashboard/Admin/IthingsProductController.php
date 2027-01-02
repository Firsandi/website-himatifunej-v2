<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\IthingsCategory;
use App\Models\IthingsProduct;
use App\Services\ImageOptimizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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
            'compare_price' => ['nullable', 'numeric', 'min:0', 'gt:price'],
            'size' => ['nullable', 'string', 'max:255'],
            'option_groups_json' => ['nullable', 'string'],
            'order_type' => ['nullable', 'in:po,ready'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'badge_label' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_photos' => ['nullable', 'array', 'max:5'],
            'gallery_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'size_chart_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'model_3d' => ['nullable', 'file', 'max:15360', 'extensions:glb', $this->glbHeaderRule()],
            'status' => ['nullable', 'boolean'],
        ]);

        $optimizer = app(ImageOptimizerService::class);
        $orderType = $validated['order_type'] ?? 'po';
        $photoPath = $request->hasFile('photo')
            ? $optimizer->storeOptimized($request->file('photo'), 'ithings', 1200)
            : null;

        $galleryPaths = [];
        if ($request->hasFile('gallery_photos')) {
            foreach ($request->file('gallery_photos') as $file) {
                $galleryPaths[] = $optimizer->storeOptimized($file, 'ithings/gallery', 1200);
            }
        }

        $sizeChartPath = $request->hasFile('size_chart_photo')
            ? $optimizer->storeOptimized($request->file('size_chart_photo'), 'ithings/size-charts', 1400)
            : null;

        $model3dPath = $request->hasFile('model_3d')
            ? $request->file('model_3d')->store('ithings/models', 'public')
            : null;

        IthingsProduct::query()->create([
            'category_id' => (int) $validated['category_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'photo' => $photoPath,
            'gallery_photos' => ! empty($galleryPaths) ? $galleryPaths : null,
            'size_chart_photo' => $sizeChartPath,
            'model_3d' => $model3dPath,
            'price' => $validated['price'],
            'compare_price' => filled($validated['compare_price'] ?? null) ? $validated['compare_price'] : null,
            'size' => $validated['size'] ?? null,
            'option_groups' => $this->parseOptionGroups($validated['option_groups_json'] ?? null),
            'order_type' => $orderType,
            'stock' => $orderType === 'ready' && isset($validated['stock']) ? (int) $validated['stock'] : null,
            'badge_label' => filled($validated['badge_label'] ?? null) ? trim((string) $validated['badge_label']) : null,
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
            'compare_price' => ['nullable', 'numeric', 'min:0', 'gt:price'],
            'size' => ['nullable', 'string', 'max:255'],
            'option_groups_json' => ['nullable', 'string'],
            'order_type' => ['nullable', 'in:po,ready'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'badge_label' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_photos' => ['nullable', 'array', 'max:5'],
            'gallery_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_gallery_photos' => ['nullable', 'array'],
            'remove_gallery_photos.*' => ['string'],
            'size_chart_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_size_chart' => ['nullable', 'boolean'],
            'model_3d' => ['nullable', 'file', 'max:15360', 'extensions:glb', $this->glbHeaderRule()],
            'remove_model_3d' => ['nullable', 'boolean'],
            'status' => ['nullable', 'boolean'],
        ]);

        $optimizer = app(ImageOptimizerService::class);
        $orderType = $validated['order_type'] ?? $ithingsProduct->order_type ?? 'po';
        $photoPath = $ithingsProduct->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $optimizer->storeOptimized($request->file('photo'), 'ithings', 1200);
        }

        $existingGallery = is_array($ithingsProduct->gallery_photos) ? $ithingsProduct->gallery_photos : [];
        $toRemove = $validated['remove_gallery_photos'] ?? [];
        if (! empty($toRemove)) {
            $remaining = [];
            foreach ($existingGallery as $path) {
                if (in_array($path, $toRemove, true)) {
                    Storage::disk('public')->delete($path);
                } else {
                    $remaining[] = $path;
                }
            }
            $existingGallery = $remaining;
        }
        if ($request->hasFile('gallery_photos')) {
            foreach ($request->file('gallery_photos') as $file) {
                if (count($existingGallery) >= 5) {
                    break;
                }
                $existingGallery[] = $optimizer->storeOptimized($file, 'ithings/gallery', 1200);
            }
        }

        $sizeChartPath = $ithingsProduct->size_chart_photo;
        if ($request->boolean('remove_size_chart') && $sizeChartPath) {
            Storage::disk('public')->delete($sizeChartPath);
            $sizeChartPath = null;
        }
        if ($request->hasFile('size_chart_photo')) {
            if ($sizeChartPath) {
                Storage::disk('public')->delete($sizeChartPath);
            }
            $sizeChartPath = $optimizer->storeOptimized($request->file('size_chart_photo'), 'ithings/size-charts', 1400);
        }

        $model3dPath = $ithingsProduct->model_3d;
        if ($request->boolean('remove_model_3d') && $model3dPath) {
            Storage::disk('public')->delete($model3dPath);
            $model3dPath = null;
        }
        if ($request->hasFile('model_3d')) {
            if ($model3dPath) {
                Storage::disk('public')->delete($model3dPath);
            }
            $model3dPath = $request->file('model_3d')->store('ithings/models', 'public');
        }

        $ithingsProduct->update([
            'category_id' => (int) $validated['category_id'],
            'name' => $validated['name'],
            'photo' => $photoPath,
            'gallery_photos' => ! empty($existingGallery) ? array_values($existingGallery) : null,
            'size_chart_photo' => $sizeChartPath,
            'model_3d' => $model3dPath,
            'price' => $validated['price'],
            'compare_price' => filled($validated['compare_price'] ?? null) ? $validated['compare_price'] : null,
            'size' => $validated['size'] ?? null,
            'option_groups' => $this->parseOptionGroups($validated['option_groups_json'] ?? null),
            'order_type' => $orderType,
            'stock' => $orderType === 'ready' && isset($validated['stock']) ? (int) $validated['stock'] : null,
            'badge_label' => filled($validated['badge_label'] ?? null) ? trim((string) $validated['badge_label']) : null,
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
        if (is_array($ithingsProduct->gallery_photos)) {
            foreach ($ithingsProduct->gallery_photos as $path) {
                if (filled($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }
        if ($ithingsProduct->size_chart_photo) {
            Storage::disk('public')->delete($ithingsProduct->size_chart_photo);
        }
        if ($ithingsProduct->model_3d) {
            Storage::disk('public')->delete($ithingsProduct->model_3d);
        }

        $ithingsProduct->delete();

        return redirect()->route('dashboard.admin.ithings-products.index')->with([
            'type' => 'success',
            'message' => 'Produk iThings berhasil dihapus.',
        ]);
    }

    /**
     * @return array<int, array{name: string, required: bool, choices: array<int, array{label: string, extra_price: int}>}>|null
     */
    private function parseOptionGroups(?string $rawJson): ?array
    {
        if (! filled($rawJson)) {
            return null;
        }

        $decoded = json_decode((string) $rawJson, true);
        if (! is_array($decoded)) {
            return null;
        }

        $clean = [];
        foreach ($decoded as $group) {
            if (! is_array($group)) {
                continue;
            }

            $name = trim((string) ($group['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $choices = [];
            foreach (($group['choices'] ?? []) as $choice) {
                if (! is_array($choice)) {
                    continue;
                }

                $label = trim((string) ($choice['label'] ?? ''));
                if ($label === '') {
                    continue;
                }

                $choices[] = [
                    'label' => $label,
                    'extra_price' => max(0, (int) ($choice['extra_price'] ?? 0)),
                ];
            }

            if ($choices !== []) {
                $clean[] = [
                    'name' => $name,
                    'required' => (bool) ($group['required'] ?? true),
                    'choices' => $choices,
                ];
            }
        }

        return $clean !== [] ? $clean : null;
    }

    private function glbHeaderRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! $value instanceof UploadedFile) {
                return;
            }

            $realPath = $value->getRealPath();
            $handle = $realPath ? @fopen($realPath, 'rb') : false;
            $header = $handle ? fread($handle, 12) : false;
            if ($handle) {
                fclose($handle);
            }

            if (! is_string($header) || strlen($header) < 12 || substr($header, 0, 4) !== 'glTF') {
                $fail('File model 3D tidak valid. Pastikan file benar-benar berformat binary glTF (.glb).');

                return;
            }

            $version = unpack('V', substr($header, 4, 4))[1] ?? 0;
            if ($version !== 2) {
                $fail('Model 3D harus menggunakan format glTF 2.0 (.glb).');

                return;
            }

            $declaredLength = unpack('V', substr($header, 8, 4))[1] ?? 0;
            $actualSize = $value->getSize();
            if ($declaredLength < 12 || ($actualSize !== false && $declaredLength !== $actualSize)) {
                $fail('Struktur ukuran header file model 3D (.glb) tidak valid.');
            }
        };
    }
}
