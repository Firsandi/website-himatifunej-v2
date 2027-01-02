<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email atau NIM wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $identifier = trim($credentials['email']);
        $throttleKey = Str::transliterate(Str::lower($identifier).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        $loginField = str_contains($identifier, '@') ? 'email' : 'nim';
        $loginValue = $loginField === 'email' ? Str::lower($identifier) : $identifier;

        if ($loginField === 'nim') {
            $validNim = User::normalizeValidNim($loginValue);
            if ($validNim === null) {
                RateLimiter::hit($throttleKey, 60);

                return back()->withErrors([
                    'email' => 'Email / NIM atau password salah, atau akun tidak aktif.',
                ])->onlyInput('email');
            }
            $loginValue = $validNim;
        }

        // Jika pengurus atau panitia eksternal ber-NIM mahasiswa memasukkan email pribadi, tolak dan arahkan pakai NIM / email kampus
        if ($loginField === 'email' && ! str_ends_with($loginValue, '@mail.unej.ac.id')) {
            $candidate = User::query()
                ->whereRaw('LOWER(email) = ?', [$loginValue])
                ->first();

            $requiresCampusEmail = $candidate && (
                $candidate->isPengurus()
                || ($candidate->isExternal() && $candidate->campusEmail() !== null)
            );

            if ($requiresCampusEmail) {
                RateLimiter::hit($throttleKey, 60);

                return back()->withErrors([
                    'email' => 'Login mahasiswa hanya menggunakan NIM atau Email Kampus UNEJ (@mail.unej.ac.id), bukan email pribadi.',
                ])->onlyInput('email');
            }
        }

        if (! Auth::attempt([
            $loginField => $loginValue,
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'email' => 'Email / NIM atau password salah, atau akun tidak aktif.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user = $request->user();

        if ($user && $user->hasExceededMaxPeriods()) {
            $user->update(['is_active' => false]);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Masa kepengurusan Anda (maksimal 3 periode) telah berakhir sehingga akun dinonaktifkan secara otomatis.',
            ])->onlyInput('email');
        }

        if ($user && $user->isExternal() && ! $user->hasActiveExternalAccess()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Masa kepanitiaan proker Anda telah berakhir sehingga akses portal dinonaktifkan.',
            ])->onlyInput('email');
        }

        $user?->forceFill(['last_login_at' => now()])->save();

        if ($user && $user->isPengurus() && $user->must_change_password) {
            return redirect()->route('dashboard.onboarding.show')->with('show_dashboard_splash', true);
        }

        $defaultRoute = $user?->dashboardRoute() ?? route('dashboard.pengurus.index');

        return redirect()->intended($defaultRoute)->with('show_dashboard_splash', true);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
