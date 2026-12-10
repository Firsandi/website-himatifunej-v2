<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Mail\WelcomePengurusMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class OnboardingController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $activeAssignment = $user->activePeriodAssignment();

        return view('dashboard.onboarding.show', compact('user', 'activeAssignment'));
    }

    public function complete(Request $request): RedirectResponse
    {
        $user = $request->user();
        $passwordRequired = $user->must_change_password || $user->password_set_at === null;

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'linkedin' => ['nullable', 'string', 'max:255'],
            'password' => [$passwordRequired ? 'required' : 'nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ], [
            'password.required' => 'Buat password pribadi terlebih dahulu agar Anda bisa login pakai NIM kapan saja.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung minimal 1 angka.',
        ]);

        $updates = [
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: $user->phone,
            'instagram' => trim((string) ($validated['instagram'] ?? '')) ?: $user->instagram,
            'linkedin' => trim((string) ($validated['linkedin'] ?? '')) ?: $user->linkedin,
            'onboarded_at' => now(),
            'must_change_password' => false,
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
            $updates['password_set_at'] = now();
        }

        $user->forceFill($updates)->save();

        // Kirim email selamat datang ke email kampus UNEJ (non-blocking)
        $targetEmail = $user->campusEmail() ?? $user->email;
        if (filled($targetEmail)) {
            try {
                $assignment = $user->activePeriodAssignment();
                Mail::to($targetEmail)->send(new WelcomePengurusMail(
                    $user,
                    $assignment?->division?->name,
                    $assignment?->position?->label(),
                ));
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim WelcomePengurusMail: '.$e->getMessage());
            }
        }

        $target = $user->isAdmin()
            ? route('dashboard.admin.index')
            : route('dashboard.pengurus.index');

        return redirect()->to($target)->with([
            'type' => 'success',
            'message' => 'Selamat datang! Akun Anda sudah aktif dan siap digunakan.',
        ]);
    }

    public function completeTour(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->forceFill(['tour_completed_at' => now()])->save();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->back();
    }

    public function guide(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.guide.index', compact('user'));
    }
}
