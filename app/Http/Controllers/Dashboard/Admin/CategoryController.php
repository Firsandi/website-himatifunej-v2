<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()->withCount('posts')->orderBy('name')->paginate(15);

        return view('dashboard.admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        Category::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
        ]);

        return redirect()->route('dashboard.admin.categories.index')->with([
            'type' => 'success',
            'message' => 'Kategori berita berhasil ditambahkan.',
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $category->update([
            'name' => $validated['name'],
        ]);

        return redirect()->route('dashboard.admin.categories.index')->with([
            'type' => 'success',
            'message' => 'Kategori berita berhasil diperbarui.',
        ]);
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('dashboard.admin.categories.index')->with([
            'type' => 'success',
            'message' => 'Kategori berita berhasil dihapus.',
        ]);
    }
}
