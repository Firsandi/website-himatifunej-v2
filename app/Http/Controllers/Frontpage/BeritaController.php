<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BeritaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $posts = Post::query()
            ->with('category')
            ->published()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->latest('published_at')
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        return view('frontpage.modules.berita-index', compact('posts', 'search'));
    }

    public function show(string $slug): View
    {
        $post = Post::query()
            ->with(['category', 'user'])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $otherPosts = Post::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->latest('id')
            ->take(4)
            ->get();

        return view('frontpage.modules.berita-show', compact('post', 'otherPosts'));
    }
}
