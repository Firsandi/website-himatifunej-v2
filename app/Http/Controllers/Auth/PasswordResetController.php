<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ], [
            'identifier.required' => 'Masukkan NIM atau email kampus Anda.',
        ]);

        $identifier = trim($validated['identifier']);
        $nimFromEmail = null;
        if (preg_match('/^(\d{6,20})@mail\.unej\.ac\.id$/i', $identifier, $m)) {
            $nimFromEmail = $m[1];
        }

        $user = User::query()
            ->where('is_active', true)
            ->where(function ($query) use ($identifier, $nimFromEmail): void {
                if (str_contains($identifier, '@')) {
                    $query->whereRaw('LOWER(email) = ?', [Str::lower($identifier)]);
                    if ($nimFromEmail !== null) {
                        $query->orWhere('nim', $nimFromEmail);
                    }
                } else {
                    $validNim = User::normalizeValidNim($identifier);
                    if ($validNim === null) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->where('nim', $validNim);
                    }
                }
            })
            ->first();

        if (! $user) {
            return back()->withErrors([
                'identifier' => 'Akun pengurus aktif dengan NIM / email tersebut tidak ditemukan.',
            ])->onlyInput('identifier');
        }

        $targetEmail = $user->campusEmail() ?? $user->email;
        $maskedTargetEmail = $this->maskEmail($targetEmail);

        // Cegah spam: cooldown 60 detik per akun
        $existing = DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->first();

        if ($existing && $existing->created_at) {
            $elapsed = (int) now()->diffInSeconds($existing->created_at, absolute: true);
            if ($elapsed < 60) {
                $remaining = max(1, 60 - $elapsed);

                return back()->with([
                    'status' => "Tautan reset sudah dikirim ke {$maskedTargetEmail}. Tunggu {$remaining} detik sebelum mengirim ulang.",
                    'reset_sent_to' => $maskedTargetEmail,
                    'cooldown' => $remaining,
                ])->onlyInput('identifier');
            }
        }

        $baseUrl = self::resolveResetBaseUrl();
        if ($baseUrl === null) {
            Log::error('APP_URL tidak valid atau kosong untuk membuat tautan reset password.');

            return back()->withErrors([
                'identifier' => 'Layanan reset password sedang tidak tersedia karena konfigurasi alamat situs belum valid. Silakan login menggunakan Google (Email Kampus) atau hubungi PEMTEK.',
            ]);
        }

        $plainToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($plainToken),
                'created_at' => now(),
            ]
        );

        $resetUrl = $baseUrl.route('password.reset', [
            'token' => $plainToken,
            'email' => $user->email,
        ], absolute: false);

        try {
            Mail::send('emails.password-reset', [
                'user' => $user,
                'resetUrl' => $resetUrl,
            ], function ($message) use ($targetEmail): void {
                $message->to($targetEmail)
                    ->subject('Reset Password Portal Pengurus HIMATIF UNEJ');
            });
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email reset password: '.$e->getMessage());

            return back()->withErrors([
                'identifier' => 'Gagal mengirim email reset password saat ini. Silakan login langsung menggunakan tombol "Masuk dengan Google (Email Kampus)".',
            ]);
        }

        return back()->with([
            'status' => "Tautan reset password berhasil dikirim ke {$maskedTargetEmail}. Cek kotak masuk atau folder spam Anda.",
            'reset_sent_to' => $maskedTargetEmail,
            'cooldown' => 60,
        ])->onlyInput('identifier');
    }

    /**
     * Resolve a trusted base URL from APP_URL (never from the incoming Host header).
     * Returns null (fail-closed) when empty, malformed, or a local placeholder in production.
     */
    public static function resolveResetBaseUrl(): ?string
    {
        $configured = rtrim(trim((string) config('app.url')), '/');
        if ($configured === '') {
            return null;
        }

        $parts = parse_url($configured);
        if (! is_array($parts)) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || preg_match('/^[a-z0-9.\-]+$/', $host) !== 1) {
            return null;
        }

        if (app()->isProduction()) {
            $isLocalPlaceholder = in_array($host, ['localhost', '127.0.0.1', '0.0.0.0'], true) || ! str_contains($host, '.');
            if ($isLocalPlaceholder) {
                return null;
            }
        }

        $port = isset($parts['port']) ? ':'.(int) $parts['port'] : '';
        $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';

        return "{$scheme}://{$host}{$port}{$path}";
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $len = strlen($local);
        if ($len <= 2) {
            $maskedLocal = substr($local, 0, 1).'***';
        } elseif ($len <= 5) {
            $maskedLocal = substr($local, 0, 1).'***'.substr($local, -1);
        } else {
            $maskedLocal = substr($local, 0, 2).'***'.substr($local, -2);
        }

        return $maskedLocal.'@'.$domain;
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung minimal 1 angka.',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (! $record || ! Hash::check($validated['token'], (string) $record->token)) {
            return back()->withErrors([
                'email' => 'Tautan reset password tidak valid atau sudah digunakan.',
            ])->onlyInput('email');
        }

        if (now()->diffInMinutes($record->created_at, absolute: true) > 60) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            return back()->withErrors([
                'email' => 'Tautan reset password sudah kedaluwarsa. Silakan minta ulang.',
            ])->onlyInput('email');
        }

        $user = User::query()
            ->where('email', $validated['email'])
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return back()->withErrors([
                'email' => 'Akun pengurus aktif tidak ditemukan.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'password_set_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return redirect()->route('login')->with('status', 'Password berhasil diperbarui! Silakan masuk menggunakan NIM dan password baru Anda.');
    }
}
