<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        if ($user->isExternal() && ! $user->hasActiveExternalAccess()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Masa kepanitiaan proker Anda telah berakhir sehingga akses portal dinonaktifkan.',
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Masa kepanitiaan proker Anda telah berakhir sehingga akses portal dinonaktifkan.',
            ]);
        }

        if (
            $user->isPengurus()
            && $user->must_change_password
            && $request->is('dashboard', 'dashboard/*')
            && ! $request->routeIs(
                'dashboard.onboarding.*',
                'dashboard.account.password.update',
                'logout'
            )
        ) {
            return redirect()->route('dashboard.onboarding.show');
        }

        return $next($request);
    }
}
