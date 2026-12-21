<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $certificates = collect();

        if (mb_strlen($query) >= 3) {
            $certificates = Certificate::query()
                ->with(['proker:id,name', 'template'])
                ->where(function ($q) use ($query): void {
                    $q->where('nim', 'like', "%{$query}%")
                        ->orWhere('recipient_name', 'like', "%{$query}%")
                        ->orWhere('recipient_role', 'like', "%{$query}%")
                        ->orWhere('institution', 'like', "%{$query}%")
                        ->orWhere('certificate_number', 'like', "%{$query}%")
                        ->orWhere('title', 'like', "%{$query}%");
                })
                ->latest('issued_at')
                ->latest('id')
                ->limit(30)
                ->get();
        }

        return view('frontpage.modules.certificates', compact('query', 'certificates'));
    }

    public function download(string $token): View|RedirectResponse
    {
        $certificate = Certificate::query()
            ->with(['proker:id,name', 'template'])
            ->where('public_token', $token)
            ->firstOrFail();

        if (! $certificate->usesTemplate() && $certificate->fileUrl()) {
            return redirect()->away($certificate->fileUrl());
        }

        return view('frontpage.modules.certificate-download', compact('certificate'));
    }

    public function sendEmail(Request $request, Certificate $certificate): RedirectResponse
    {
        if ($request->filled('website_hp')) {
            return redirect()->back()->with('error', 'Permintaan ditolak oleh sistem anti-spam.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email tujuan wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $expected = $certificate->expectedRecipientEmail();
        if ($expected !== null && strtolower(trim($validated['email'])) !== $expected) {
            return redirect()->back()->with(
                'error',
                'Alamat email tujuan harus sesuai dengan email terdaftar milik penerima sertifikat.'
            );
        }

        try {
            $certificate->loadMissing('template');
            Mail::to($validated['email'])->send(new CertificateMail($certificate));

            return redirect()->back()->with(
                'success',
                "E-Sertifikat \"{$certificate->title}\" berhasil dikirim ke {$validated['email']}."
            );
        } catch (\Throwable $e) {
            report($e);

            return redirect()->back()->with(
                'error',
                'Gagal mengirim email sertifikat. Silakan coba lagi atau hubungi panitia HIMATIF.'
            );
        }
    }
}
