<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\IthingsCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IthingsCategoryController extends Controller
{
    public function index(): View
    {
        $categories = IthingsCategory::query()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return view('dashboard.admin.ithings.categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        IthingsCategory::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
        ]);

        return redirect()->route('dashboard.admin.ithings-categories.index')->with([
            'type' => 'success',
            'message' => 'Kategori iThings berhasil ditambahkan.',
        ]);
    }

    public function update(Request $request, IthingsCategory $ithingsCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $ithingsCategory->update([
            'name' => $validated['name'],
        ]);

        return redirect()->route('dashboard.admin.ithings-categories.index')->with([
            'type' => 'success',
            'message' => 'Kategori iThings berhasil diperbarui.',
        ]);
    }

    public function destroy(IthingsCategory $ithingsCategory): RedirectResponse
    {
        if ($ithingsCategory->products()->exists()) {
            return redirect()->route('dashboard.admin.ithings-categories.index')->with([
                'type' => 'error',
                'message' => 'Kategori tidak dapat dihapus karena masih memiliki produk terkait.',
            ]);
        }

        $ithingsCategory->delete();

        return redirect()->route('dashboard.admin.ithings-categories.index')->with([
            'type' => 'success',
            'message' => 'Kategori iThings berhasil dihapus.',
        ]);
    }
}
