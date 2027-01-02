<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Controller;
use App\Models\ProkerJobdesk;
use App\Models\PublicationTicket;
use App\Models\PublicationTicketLog;
use App\Models\User;
use App\Services\ImageOptimizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return $this->renderProfile($request->user(), $request->user());
    }

    public function showMember(Request $request, User $user): View
    {
        $actor = $request->user();
        abort_unless(
            $actor->isAdmin() || $actor->isBphUmum() || $actor->isPemtek() || (int) $actor->id === (int) $user->id,
            403,
            'Anda tidak memiliki akses untuk melihat profil pengurus lain.'
        );

        return $this->renderProfile($actor, $user);
    }

    public function updateProfile(Request $request, ImageOptimizerService $optimizer): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'linkedin' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'avatar.image' => 'File avatar harus berupa gambar (JPG, PNG, atau WebP).',
            'avatar.max' => 'Ukuran avatar maksimal 4 MB.',
        ]);

        $data = [
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'instagram' => trim((string) ($validated['instagram'] ?? '')) ?: null,
            'linkedin' => trim((string) ($validated['linkedin'] ?? '')) ?: null,
        ];

        if ($request->boolean('remove_avatar') && $user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $data['avatar'] = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $optimizer->storeOptimized($request->file('avatar'), 'photo/avatars', 512, 85);
        }

        $user->update($data);

        return redirect()->route('dashboard.account.show')->with([
            'type' => 'success',
            'message' => 'Profil akun pribadi berhasil diperbarui (foto resmi website tetap terjaga).',
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isPengurus() && $user->must_change_password) {
            return redirect()->route('dashboard.onboarding.show');
        }

        $requireCurrent = filled($user->password);

        $rules = [
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ];

        if ($requireCurrent) {
            $rules['current_password'] = ['required', 'string'];
        }

        $validated = $request->validate($rules, [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung minimal 1 angka.',
        ]);

        if ($requireCurrent && ! Hash::check($validated['current_password'], (string) $user->password)) {
            return redirect()->back()->withErrors([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'password_set_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        Auth::logoutOtherDevices($validated['password']);
        $this->purgeOtherDatabaseSessions($request, $user);
        $request->session()->regenerate();

        return redirect()->route('dashboard.account.show')->with([
            'type' => 'success',
            'message' => 'Password pribadi berhasil diperbarui dan semua sesi di perangkat lain telah dikeluarkan.',
        ]);
    }

    public function sendPasswordSetupLink(Request $request): RedirectResponse
    {
        $user = $request->user();
        $targetEmail = $user->campusEmail() ?? $user->email;

        if (! filled($targetEmail)) {
            return redirect()->back()->withErrors([
                'password_setup' => 'Email akun Anda belum terdaftar. Hubungi PEMTEK untuk bantuan.',
            ]);
        }

        $baseUrl = PasswordResetController::resolveResetBaseUrl();
        if ($baseUrl === null) {
            Log::error('APP_URL tidak valid atau kosong untuk membuat tautan atur password akun.');

            return redirect()->back()->withErrors([
                'password_setup' => 'Layanan tautan atur password sedang tidak tersedia. Hubungi PEMTEK.',
            ]);
        }

        $existing = DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->first();

        if ($existing && $existing->created_at) {
            $elapsed = (int) now()->diffInSeconds($existing->created_at, absolute: true);
            if ($elapsed < 60) {
                $remaining = max(1, 60 - $elapsed);

                return redirect()->route('dashboard.account.show')->with([
                    'type' => 'warning',
                    'message' => "Tautan atur password sudah dikirim. Tunggu {$remaining} detik sebelum mengirim ulang.",
                ]);
            }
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
                    ->subject('Atur Password Portal HIMATIF UNEJ');
            });
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email atur password: '.$e->getMessage());

            return redirect()->back()->withErrors([
                'password_setup' => 'Gagal mengirim email tautan atur password saat ini. Silakan coba lagi nanti.',
            ]);
        }

        return redirect()->route('dashboard.account.show')->with([
            'type' => 'success',
            'message' => 'Tautan pembuatan/reset password telah dikirim ke email akun Anda. Keluar terlebih dahulu atau buka tautan di jendela samaran untuk mengatur password baru.',
        ]);
    }

    public function logoutOtherDevices(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hasPassword = filled($user->password);

        if ($hasPassword) {
            $validated = $request->validate([
                'session_password' => ['required', 'string'],
            ], [
                'session_password.required' => 'Masukkan password saat ini untuk mengeluarkan perangkat lain.',
            ]);

            if (! Hash::check($validated['session_password'], (string) $user->password)) {
                return redirect()->back()->withErrors([
                    'session_password' => 'Password saat ini tidak sesuai.',
                ]);
            }

            Auth::logoutOtherDevices($validated['session_password']);
        } else {
            $user->forceFill([
                'remember_token' => Str::random(60),
            ])->save();
        }

        $this->purgeOtherDatabaseSessions($request, $user);
        $request->session()->regenerate();

        return redirect()->route('dashboard.account.show')->with([
            'type' => 'success',
            'message' => 'Berhasil keluar dari semua perangkat lain. Hanya sesi perangkat ini yang tetap aktif.',
        ]);
    }

    private function purgeOtherDatabaseSessions(Request $request, User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::table($table)
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();
    }

    public function resetTour(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill(['tour_completed_at' => null])->save();

        $target = $user->dashboardRoute();

        return redirect()->to($target)->with([
            'type' => 'success',
            'message' => 'Tur interaktif diaktifkan kembali.',
        ]);
    }

    private function renderProfile(User $viewer, User $profileUser): View
    {
        $isSelf = (int) $viewer->id === (int) $profileUser->id;

        $periodAssignments = $profileUser->periodAssignments()
            ->with(['period', 'division'])
            ->get()
            ->sortByDesc(fn ($a): int => $a->period?->startYear() ?? 0)
            ->values();

        $prokerAssignments = $profileUser->prokerAssignments()
            ->with(['proker.period', 'prokerDivision'])
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($viewer)
            ->latest('id')
            ->get();

        // Compute personal jobdesk summary across all assigned prokers
        $bphProkerIds = $prokerAssignments
            ->where('level', ProkerMemberLevel::BphProker)
            ->pluck('proker_id')
            ->unique()
            ->values();

        $memberScopes = $prokerAssignments
            ->where('level', '!=', ProkerMemberLevel::BphProker)
            ->filter(fn ($a): bool => (bool) $a->proker_division_id);

        $jobdeskTotal = 0;
        $jobdeskDone = 0;
        $jobdeskOverdue = 0;
        $jobdeskInProgress = 0;

        if ($bphProkerIds->isNotEmpty() || $memberScopes->isNotEmpty()) {
            $jobdeskQuery = ProkerJobdesk::query()->where(function ($query) use ($bphProkerIds, $memberScopes): void {
                if ($bphProkerIds->isNotEmpty()) {
                    $query->orWhereIn('proker_id', $bphProkerIds);
                }
                foreach ($memberScopes as $scope) {
                    $query->orWhere(function ($q) use ($scope): void {
                        $q->where('proker_id', $scope->proker_id)
                            ->where('proker_division_id', $scope->proker_division_id);
                    });
                }
            });

            $jobdesks = $jobdeskQuery->get(['id', 'status', 'deadline_at']);
            $jobdeskTotal = $jobdesks->count();
            $jobdeskDone = $jobdesks->where('status', JobdeskStatus::Done)->count();
            $jobdeskInProgress = $jobdesks->where('status', '!=', JobdeskStatus::Done)->count();
            $jobdeskOverdue = $jobdesks->filter(
                fn (ProkerJobdesk $j): bool => $j->status !== JobdeskStatus::Done
                    && $j->deadline_at !== null
                    && $j->deadline_at->isPast()
            )->count();
        }

        $ticketsCreatedCount = PublicationTicket::query()
            ->where('created_by', $profileUser->id)
            ->count();

        $ticketsActedCount = PublicationTicketLog::query()
            ->where('user_id', $profileUser->id)
            ->distinct('publication_ticket_id')
            ->count('publication_ticket_id');

        $activeAssignment = $profileUser->activePeriodAssignment();
        $googleOauthConfigured = filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));

        return view('dashboard.account.show', compact(
            'profileUser',
            'isSelf',
            'activeAssignment',
            'periodAssignments',
            'prokerAssignments',
            'jobdeskTotal',
            'jobdeskDone',
            'jobdeskInProgress',
            'jobdeskOverdue',
            'ticketsCreatedCount',
            'ticketsActedCount',
            'googleOauthConfigured'
        ));
    }
}
