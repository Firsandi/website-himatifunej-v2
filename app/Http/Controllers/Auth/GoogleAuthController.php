<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');

        if (! $clientId || ! $clientSecret) {
            return redirect()->route('login')->withErrors([
                'email' => 'Login Google belum dikonfigurasi. Silakan masuk menggunakan email dan password.',
            ]);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->save();
        Cache::put('google_oauth_state:'.$state, $request->ip(), now()->addMinutes(10));

        $redirectUri = config('services.google.redirect') ?: route('auth.google.callback');

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $incomingState = (string) $request->query('state', '');
        $cachedIp = $incomingState !== '' ? Cache::pull('google_oauth_state:'.$incomingState) : null;

        $sessionValid = $expectedState !== '' && hash_equals($expectedState, $incomingState);
        $cacheValid = $incomingState !== '' && is_string($cachedIp) && $cachedIp === $request->ip();

        if (! $sessionValid && ! $cacheValid) {
            return redirect()->route('login')->withErrors([
                'email' => 'Sesi login Google tidak valid atau kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        $code = (string) $request->query('code', '');

        if ($code === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Login Google dibatalkan.',
            ]);
        }

        $redirectUri = config('services.google.redirect') ?: route('auth.google.callback');

        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
            'code' => $code,
        ]);

        if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Gagal memverifikasi akun Google. Silakan coba lagi atau gunakan login password.',
            ]);
        }

        $userInfoResponse = Http::withToken((string) $tokenResponse->json('access_token'))
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        $email = Str::lower(trim((string) $userInfoResponse->json('email', '')));
        $emailVerified = (bool) $userInfoResponse->json('email_verified', false);

        if (! $userInfoResponse->successful() || $email === '' || ! $emailVerified) {
            return redirect()->route('login')->withErrors([
                'email' => 'Email Google tidak terverifikasi.',
            ]);
        }

        // Validasi whitelist ketat: cocokkan email terdaftar ATAU <NIM>@mail.unej.ac.id pada pengurus aktif
        $nimFromCampusEmail = null;
        if (preg_match('/^(\d{6,20})@mail\.unej\.ac\.id$/', $email, $matches)) {
            $nimFromCampusEmail = $matches[1];
        }

        $user = User::query()
            ->where('is_active', true)
            ->where(function ($query) use ($email, $nimFromCampusEmail): void {
                $query->whereRaw('LOWER(email) = ?', [$email]);
                if ($nimFromCampusEmail !== null) {
                    $query->orWhere('nim', $nimFromCampusEmail);
                }
            })
            ->first();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Email kampus Anda tidak terdaftar sebagai pengurus HIMATIF aktif. Hubungi PEMTEK jika ini keliru.',
            ]);
        }

        if ($user->hasExceededMaxPeriods()) {
            $user->update(['is_active' => false]);

            return redirect()->route('login')->withErrors([
                'email' => 'Masa kepengurusan Anda (maksimal 3 periode) telah berakhir sehingga akun dinonaktifkan secara otomatis.',
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->isPengurus() && ($user->onboarded_at === null || $user->must_change_password)) {
            return redirect()->route('dashboard.onboarding.show');
        }

        $defaultRoute = $user->role === UserRole::Admin
            ? route('dashboard.admin.index')
            : route('dashboard.pengurus.index');

        return redirect()->intended($defaultRoute);
    }
}
