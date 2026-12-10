<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Proker;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $scopedProkerIds = $user && ! $user->canManageAllFormsAndCertificates()
            ? $user->managedBphProkerIds()
            : null;

        $search = trim((string) $request->query('q', ''));
        $prokerId = $request->query('proker_id');
        $category = (string) $request->query('category', '');

        $certificates = Certificate::query()
            ->with('proker')
            ->when($scopedProkerIds !== null, fn ($q) => $q->whereIn('proker_id', $scopedProkerIds))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('recipient_name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('institution', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('certificate_number', 'like', "%{$search}%");
                });
            })
            ->when($prokerId, fn ($q) => $q->where('proker_id', (int) $prokerId))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $prokers = Proker::query()
            ->when($scopedProkerIds !== null, fn ($q) => $q->whereIn('id', $scopedProkerIds))
            ->orderBy('name')
            ->get(['id', 'name']);
        $users = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'nim']);
        $categories = Certificate::CATEGORIES;

        return view('dashboard.admin.certificates.index', compact(
            'certificates',
            'search',
            'prokerId',
            'category',
            'prokers',
            'users',
            'categories'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $scopedProkerIds = $user && ! $user->canManageAllFormsAndCertificates()
            ? $user->managedBphProkerIds()
            : null;

        $validated = $request->validate([
            'proker_id' => [$scopedProkerIds !== null ? 'required' : 'nullable', 'exists:prokers,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:32'],
            'institution' => ['nullable', 'string', 'max:255'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'issued_at' => ['nullable', 'date'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'proker_id.required' => 'Pilih program kerja yang Anda kelola untuk menerbitkan e-sertifikat.',
            'file.required' => 'File sertifikat (PDF/JPG/PNG) wajib diunggah.',
            'file.mimes' => 'Format file sertifikat harus PDF, JPG, PNG, atau WebP.',
            'file.max' => 'Ukuran file sertifikat maksimal 5 MB.',
        ]);

        if ($scopedProkerIds !== null && ! in_array((int) ($validated['proker_id'] ?? 0), $scopedProkerIds, true)) {
            abort(403, 'Anda hanya dapat menerbitkan e-sertifikat untuk program kerja yang Anda kelola.');
        }

        $path = $request->file('file')->store('certificates', 'public');
        $nimValue = isset($validated['nim']) ? trim($validated['nim']) : null;

        Certificate::query()->create([
            'proker_id' => $validated['proker_id'] ?? null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'recipient_name' => $validated['recipient_name'],
            'nim' => $nimValue !== '' ? $nimValue : null,
            'institution' => isset($validated['institution']) && trim($validated['institution']) !== '' ? trim($validated['institution']) : null,
            'recipient_email' => isset($validated['recipient_email']) && trim($validated['recipient_email']) !== '' ? trim($validated['recipient_email']) : null,
            'certificate_number' => $validated['certificate_number'] ?? null,
            'file_path' => $path,
            'issued_at' => $validated['issued_at'] ?? null,
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('dashboard.admin.certificates.index')->with([
            'type' => 'success',
            'message' => 'E-Sertifikat berhasil ditambahkan.',
        ]);
    }

    public function destroy(Request $request, Certificate $certificate): RedirectResponse
    {
        $user = $request->user();
        if ($user && ! $user->canManageAllFormsAndCertificates()) {
            abort_unless(
                $certificate->proker_id !== null && in_array((int) $certificate->proker_id, $user->managedBphProkerIds(), true),
                403,
                'Anda hanya dapat menghapus e-sertifikat milik program kerja Anda.'
            );
        }

        if ($certificate->file_path) {
            Storage::disk('public')->delete($certificate->file_path);
        }

        $certificate->delete();

        return redirect()->route('dashboard.admin.certificates.index')->with([
            'type' => 'success',
            'message' => 'E-Sertifikat berhasil dihapus.',
        ]);
    }
}
