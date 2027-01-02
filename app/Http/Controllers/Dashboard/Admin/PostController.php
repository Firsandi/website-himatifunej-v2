<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Services\DocxToHtmlService;
use App\Services\ImageOptimizerService;
use App\Services\PostContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(
        private readonly PostContentService $postContentService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = $request->query('status');

        $posts = Post::query()
            ->with(['category', 'user'])
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when($statusFilter !== null && $statusFilter !== '', fn ($q) => $q->where('status', (int) $statusFilter))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => Post::query()->count(),
            'published' => Post::query()->where('status', PostStatus::Published)->count(),
            'draft' => Post::query()->where('status', PostStatus::Draft)->count(),
        ];

        return view('dashboard.admin.posts.index', compact('posts', 'counts', 'search', 'statusFilter'));
    }

    public function create(): View
    {
        return view('dashboard.admin.posts.form', [
            'post' => new Post(['status' => PostStatus::Published, 'is_featured' => false]),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'status' => ['required', 'in:0,1'],
            'is_featured' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $photoPath = $request->hasFile('photo')
            ? app(ImageOptimizerService::class)->storeOptimized($request->file('photo'), 'posts')
            : null;

        $status = PostStatus::from((int) $validated['status']);
        $slug = Str::slug($validated['title']);
        if (Post::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(5));
        }

        Post::query()->create([
            'user_id' => $request->user()?->id,
            'category_id' => (int) $validated['category_id'],
            'title' => $validated['title'],
            'slug' => $slug,
            'photo' => $photoPath,
            'body' => $this->postContentService->normalizeBody($validated['body']),
            'status' => $status,
            'is_featured' => $request->boolean('is_featured'),
            'published_at' => $status === PostStatus::Published ? now() : null,
        ]);

        return redirect()->route('dashboard.admin.posts.index')->with([
            'type' => 'success',
            'message' => 'Berita berhasil ditambahkan.',
        ]);
    }

    public function edit(Post $post): View
    {
        return view('dashboard.admin.posts.form', [
            'post' => $post,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'status' => ['required', 'in:0,1'],
            'is_featured' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $photoPath = $post->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = app(ImageOptimizerService::class)->storeOptimized($request->file('photo'), 'posts');
        }

        $status = PostStatus::from((int) $validated['status']);

        $post->update([
            'category_id' => (int) $validated['category_id'],
            'title' => $validated['title'],
            'photo' => $photoPath,
            'body' => $this->postContentService->normalizeBody($validated['body']),
            'status' => $status,
            'is_featured' => $request->boolean('is_featured'),
            'published_at' => $status === PostStatus::Published ? ($post->published_at ?? now()) : null,
        ]);

        return redirect()->route('dashboard.admin.posts.edit', $post)->with([
            'type' => 'success',
            'message' => 'Berita berhasil diperbarui.',
        ]);
    }

    public function importGoogleDocs(Request $request): JsonResponse
    {
        $request->validate([
            'url' => ['required', 'url', 'max:1000'],
        ], [
            'url.required' => 'Link Google Docs harus diisi.',
            'url.url' => 'Format link tidak valid.',
        ]);

        $result = $this->postContentService->fetchGoogleDocsAsDocxBase64((string) $request->input('url'));

        return response()->json($result['payload'], $result['status']);
    }

    public function importDocx(Request $request, DocxToHtmlService $docxToHtml): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:docx', 'max:10240'],
        ], [
            'file.required' => 'Pilih file .docx terlebih dahulu.',
            'file.mimes' => 'File harus berformat .docx (Microsoft Word).',
            'file.max' => 'Ukuran file .docx maksimal 10 MB.',
        ]);

        $uploaded = $request->file('file');
        $html = $docxToHtml->convertFile($uploaded->getRealPath());

        if (trim($html) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Isi dokumen .docx tidak terbaca atau kosong.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'filename' => $uploaded->getClientOriginalName(),
            'html' => $html,
        ]);
    }

    public function destroy(Post $post): RedirectResponse
    {
        if ($post->photo) {
            Storage::disk('public')->delete($post->photo);
        }
        $post->delete();

        return redirect()->route('dashboard.admin.posts.index')->with([
            'type' => 'success',
            'message' => 'Berita berhasil dihapus.',
        ]);
    }
}
