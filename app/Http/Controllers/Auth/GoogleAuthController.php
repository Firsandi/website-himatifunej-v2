<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        $redirectUri = $this->resolveRedirectUri($request);
        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_redirect_uri', $redirectUri);
        $request->session()->save();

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
        $storedRedirectUri = (string) $request->session()->pull('google_oauth_redirect_uri', '');
        $incomingState = (string) $request->query('state', '');

        $sessionValid = $expectedState !== '' && hash_equals($expectedState, $incomingState);

        if (! $sessionValid) {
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

        $redirectUri = $storedRedirectUri !== '' ? $storedRedirectUri : $this->resolveRedirectUri($request);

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

        // Validasi whitelist ketat: pengurus wajib menggunakan Email Kampus UNEJ (@mail.unej.ac.id)
        $nimFromCampusEmail = null;
        if (preg_match('/^(\d{6,20})@mail\.unej\.ac\.id$/', $email, $matches)) {
            $nimFromCampusEmail = $matches[1];
        }

        $isCampusEmail = str_ends_with($email, '@mail.unej.ac.id');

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
                'email' => $isCampusEmail
                    ? 'Email kampus Anda tidak terdaftar sebagai pengurus atau panitia eksternal HIMATIF aktif. Hubungi PEMTEK jika ini keliru.'
                    : 'Gunakan akun Google Email Kampus UNEJ (@mail.unej.ac.id), bukan email pribadi.',
            ]);
        }

        $requiresCampusEmail = $user->isPengurus()
            || ($user->isExternal() && $user->campusEmail() !== null);

        if ($requiresCampusEmail && ! $isCampusEmail) {
            return redirect()->route('login')->withErrors([
                'email' => 'Login mahasiswa hanya diperbolehkan menggunakan Email Kampus UNEJ (@mail.unej.ac.id), bukan email pribadi.',
            ]);
        }

        if ($user->hasExceededMaxPeriods()) {
            $user->update(['is_active' => false]);

            return redirect()->route('login')->withErrors([
                'email' => 'Masa kepengurusan Anda (maksimal 3 periode) telah berakhir sehingga akun dinonaktifkan secara otomatis.',
            ]);
        }

        if ($user->isExternal() && ! $user->hasActiveExternalAccess()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Masa kepanitiaan proker Anda telah berakhir sehingga akses portal dinonaktifkan.',
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->isPengurus() && ($user->onboarded_at === null || $user->must_change_password)) {
            return redirect()->route('dashboard.onboarding.show')->with('show_dashboard_splash', true);
        }

        $defaultRoute = $user->dashboardRoute();

        return redirect()->intended($defaultRoute)->with('show_dashboard_splash', true);
    }

    private function resolveRedirectUri(Request $request): string
    {
        $host = strtolower(trim($request->getHost()));
        $rawAllowed = config('services.google.allowed_hosts', []);
        $allowedHosts = array_values(array_filter(array_map(
            static fn ($item): string => strtolower(trim((string) $item)),
            is_array($rawAllowed) ? $rawAllowed : explode(',', (string) $rawAllowed)
        )));

        if ($host !== '' && in_array($host, $allowedHosts, true)) {
            $scheme = app()->isProduction() ? 'https' : ($request->isSecure() ? 'https' : 'http');
            if (app()->isProduction()) {
                $authority = $host;
            } else {
                $port = $request->getPort();
                $defaultPort = $scheme === 'https' ? 443 : 80;
                $authority = $port !== null && $port !== $defaultPort ? "{$host}:{$port}" : $host;
            }

            $path = route('auth.google.callback', absolute: false);

            return "{$scheme}://{$authority}{$path}";
        }

        return (string) (config('services.google.redirect') ?: route('auth.google.callback'));
    }
}
