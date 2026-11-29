<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Models\IthingsCategory;
use App\Models\IthingsProduct;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IthingsController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category');

        $categories = IthingsCategory::query()->orderBy('name')->get();
        $carouselProducts = IthingsProduct::query()->available()->latest('id')->take(20)->get();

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
            'categoryId'
        ));
    }

    public function show(string $slug): View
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

        return view('frontpage.modules.ithings-show', compact('product', 'relatedProducts'));
    }
}
