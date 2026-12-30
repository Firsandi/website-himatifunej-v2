<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlumniReview;
use App\Services\ImageOptimizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AlumniReviewController extends Controller
{
    public function index(): View
    {
        $reviews = AlumniReview::query()
            ->orderByDesc('is_active')
            ->latest('id')
            ->paginate(15);

        return view('dashboard.admin.review-alumni.index', compact('reviews'));
    }

    public function create(): View
    {
        return view('dashboard.admin.review-alumni.form', [
            'review' => new AlumniReview(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:32'],
            'angkatan' => ['nullable', 'string', 'max:16'],
            'tempat_kerja' => ['nullable', 'string', 'max:255'],
            'experience' => ['required', 'string'],
            'motivation' => ['nullable', 'string'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $photoPath = $request->hasFile('photo')
            ? app(ImageOptimizerService::class)->storeOptimized($request->file('photo'), 'alumni', 800)
            : null;

        AlumniReview::query()->create([
            'name' => $validated['name'],
            'nim' => $validated['nim'] ?? '',
            'phone' => $validated['phone'] ?? '',
            'angkatan' => $validated['angkatan'] ?? '',
            'tempat_kerja' => $validated['tempat_kerja'] ?? '',
            'experience' => $validated['experience'],
            'motivation' => $validated['motivation'] ?? '',
            'instagram' => $validated['instagram'] ?? null,
            'photo' => $photoPath,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('dashboard.admin.review-alumni.index')->with([
            'type' => 'success',
            'message' => 'Review alumni berhasil ditambahkan.',
        ]);
    }

    public function edit(AlumniReview $reviewAlumni): View
    {
        return view('dashboard.admin.review-alumni.form', [
            'review' => $reviewAlumni,
        ]);
    }

    public function update(Request $request, AlumniReview $reviewAlumni): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:32'],
            'angkatan' => ['nullable', 'string', 'max:16'],
            'tempat_kerja' => ['nullable', 'string', 'max:255'],
            'experience' => ['required', 'string'],
            'motivation' => ['nullable', 'string'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $photoPath = $reviewAlumni->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = app(ImageOptimizerService::class)->storeOptimized($request->file('photo'), 'alumni', 800);
        }

        $reviewAlumni->update([
            'name' => $validated['name'],
            'nim' => $validated['nim'] ?? '',
            'phone' => $validated['phone'] ?? '',
            'angkatan' => $validated['angkatan'] ?? '',
            'tempat_kerja' => $validated['tempat_kerja'] ?? '',
            'experience' => $validated['experience'],
            'motivation' => $validated['motivation'] ?? '',
            'instagram' => $validated['instagram'] ?? null,
            'photo' => $photoPath,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('dashboard.admin.review-alumni.index')->with([
            'type' => 'success',
            'message' => 'Review alumni berhasil diperbarui.',
        ]);
    }

    public function destroy(AlumniReview $reviewAlumni): RedirectResponse
    {
        if ($reviewAlumni->photo) {
            Storage::disk('public')->delete($reviewAlumni->photo);
        }

        $reviewAlumni->delete();

        return redirect()->route('dashboard.admin.review-alumni.index')->with([
            'type' => 'success',
            'message' => 'Review alumni berhasil dihapus.',
        ]);
    }
}
