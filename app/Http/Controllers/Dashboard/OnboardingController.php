<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Controller;
use App\Mail\WelcomePengurusMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class OnboardingController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->must_change_password && $user->onboarded_at !== null) {
            return redirect()->to($user->dashboardRoute());
        }

        $activeAssignment = $user->activePeriodAssignment();

        return view('dashboard.onboarding.show', compact('user', 'activeAssignment'));
    }

    public function complete(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(
            ! $user->must_change_password && $user->onboarded_at !== null,
            403,
            'Onboarding akun sudah selesai. Ubah password melalui menu Akun Saya.'
        );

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
            $updates['remember_token'] = Str::random(60);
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

        $target = $user->dashboardRoute();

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
        $canSeeSystemTab = $user->canManageSystem() || $user->isBphUmum();

        $allowedTabs = ['akun', 'plotting', 'proker', 'publikasi', 'layanan'];
        if ($canSeeSystemTab) {
            $allowedTabs[] = 'sistem';
        }

        $initialTab = (string) $request->query('tab', 'akun');
        if (! in_array($initialTab, $allowedTabs, true)) {
            $initialTab = 'akun';
        }

        $allowedSections = ['forms', 'sertifikat', 'pemilu', 'ithings'];
        $initialSection = (string) $request->query('section', 'forms');
        if (! in_array($initialSection, $allowedSections, true)) {
            $initialSection = 'forms';
        }

        $roleProfile = $this->buildGuideRoleProfile($user, $canSeeSystemTab);
        $waSopSummary = implode("\n", [
            'RINGKASAN SOP PUBLIKASI & TIMELINE SHARE HIMATIF',
            '',
            '1. Seluruh pengajuan & revisi konten wajib lewat Portal: Menu Approval Publikasi (Tiket 7 Tahap).',
            '   Urutan: CO Humas (Skrip) -> Medsos -> CO PDD (Desain) -> Medfo -> Ketupel -> BPH Umum -> Tayang.',
            '2. Seluruh jadwal upload IG & WA Story wajib diajukan lewat menu Timeline Share (IG & WA) maksimal H-5.',
            '3. Review jadwal Timeline Share dilakukan eksklusif oleh Tim Medsos.',
            '4. Jam konsultasi konten bersama Medsos: 07.00 - 21.00 WIB. Hari-H, CO Humas kirim reminder ke Medsos sesuai jadwal ACC.',
            '5. Reminder otomatis tiket berjalan di 6 jam / 24 jam / eskalasi 48 jam (jam tenang 22.00 - 07.00 WIB).',
            '6. WA Story mengikuti jadwal pembagian divisi: BPH, LITBANG, PSDM, HUMAS, MEDIATEK.',
            '',
            'Panduan lengkap: '.route('dashboard.guide.index', ['tab' => 'publikasi']),
        ]);

        return view('dashboard.guide.index', compact(
            'user',
            'initialTab',
            'initialSection',
            'canSeeSystemTab',
            'roleProfile',
            'waSopSummary',
        ));
    }

    /**
     * Detect the authenticated user's active organizational and committee roles
     * to surface the most relevant quick-start guide cards without hiding other modules.
     *
     * @return array{badges: array<int, string>, quickTasks: array<int, array<string, mixed>>, canSeeSystemTab: bool}
     */
    private function buildGuideRoleProfile(User $user, bool $canSeeSystemTab): array
    {
        $badges = [];
        $quickTasks = [];

        $assignment = $user->activePeriodAssignment();
        if ($user->isAdmin()) {
            $badges[] = 'Admin Darurat (Break-Glass)';
        } elseif ($assignment) {
            $divLabel = $assignment->division?->short_name ?: ($assignment->division?->name ?? 'HIMATIF');
            $posLabel = $assignment->position?->label() ?? 'Pengurus';
            $badges[] = "{$posLabel} - {$divLabel}";
        } else {
            $badges[] = 'Pengurus HIMATIF';
        }

        $activeCommittees = $user->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($user)
            ->whereHas('proker', fn ($q) => $q->where('status', true))
            ->with(['proker:id,name', 'prokerDivision:id,name,slug'])
            ->get();

        $hasBphProker = $activeCommittees->contains(fn ($m): bool => $m->level === ProkerMemberLevel::BphProker);
        $hasCoHumas = false;
        $hasCoPdd = false;

        foreach ($activeCommittees as $membership) {
            $prokerName = $membership->proker?->name ?? 'Proker';
            $divName = strtolower((string) ($membership->prokerDivision?->name ?? ''));
            $divSlug = strtolower((string) ($membership->prokerDivision?->slug ?? ''));

            if ($membership->level === ProkerMemberLevel::BphProker) {
                $badges[] = "BPH Proker - {$prokerName}";
            } elseif ($membership->level === ProkerMemberLevel::Co) {
                $badges[] = "CO {$membership->prokerDivision?->shortName()} - {$prokerName}";
                if (str_contains($divSlug, 'humas') || str_contains($divName, 'humas') || str_contains($divName, 'hubungan')) {
                    $hasCoHumas = true;
                }
                if (str_contains($divSlug, 'pdd') || str_contains($divName, 'pdd') || str_contains($divName, 'publikasi') || str_contains($divName, 'dekorasi') || str_contains($divName, 'dokumentasi') || str_contains($divName, 'media')) {
                    $hasCoPdd = true;
                }
            }
        }

        if ($user->isMedsos()) {
            $quickTasks[] = [
                'badge' => 'Medsos',
                'title' => 'Review Skrip & Timeline Share',
                'desc' => 'ACC/revisi skrip Tahap 2 dan kelola persetujuan jadwal upload IG & WA Story (H-5).',
                'tab' => 'publikasi',
                'section' => null,
                'url' => route('dashboard.publications.timeline.index'),
                'urlLabel' => 'Buka Timeline Share',
            ];
        }

        if ($user->isMedfo()) {
            $quickTasks[] = [
                'badge' => 'Medfo',
                'title' => 'Review Visual Desain (Tahap 4)',
                'desc' => 'Cek kualitas desain & brand guideline dari CO PDD sebelum diajukan ke BPH Umum.',
                'tab' => 'publikasi',
                'section' => null,
                'url' => route('dashboard.publications.index'),
                'urlLabel' => 'Buka Approval Publikasi',
            ];
        }

        if ($user->isBphUmum()) {
            $quickTasks[] = [
                'badge' => 'BPH Umum',
                'title' => 'Panel Plotting & ACC Final',
                'desc' => 'Atur window plotting, tetapkan BPH Proker, dan berikan ACC final publikasi Tahap 6.',
                'tab' => 'plotting',
                'section' => null,
                'url' => route('dashboard.plotting.index'),
                'urlLabel' => 'Buka Panel Plotting',
            ];
        } elseif ($user->canParticipateInPlotting()) {
            $quickTasks[] = [
                'badge' => 'Periode '.$user->tenureInPeriod(),
                'title' => 'Pilih Divisi (SIE) Proker',
                'desc' => 'Cek kuota & tupoksi tiap SIE saat jadwal plotting dibuka oleh BPH Umum.',
                'tab' => 'plotting',
                'section' => null,
                'url' => route('dashboard.pengurus.plotting.index'),
                'urlLabel' => 'Buka Plotting Proker',
            ];
        }

        if ($hasCoHumas) {
            $quickTasks[] = [
                'badge' => 'CO Humas',
                'title' => 'Ajukan Skrip & Jadwal H-5',
                'desc' => 'Buat tiket publikasi Tahap 1 ke Medsos dan ajukan jadwal upload di Timeline Share.',
                'tab' => 'publikasi',
                'section' => null,
                'url' => route('dashboard.publications.index'),
                'urlLabel' => 'Buka Publikasi',
            ];
        }

        if ($hasCoPdd) {
            $quickTasks[] = [
                'badge' => 'CO PDD',
                'title' => 'Setor Desain & Template Sertifikat',
                'desc' => 'Konsulkan link desain Tahap 3 ke Medfo dan gunakan patokan safe area 2000 x 1414 px.',
                'tab' => 'publikasi',
                'section' => null,
                'url' => route('dashboard.publications.index'),
                'urlLabel' => 'Buka Tiket Desain',
            ];
        }

        if ($hasBphProker) {
            $quickTasks[] = [
                'badge' => 'BPH Proker',
                'title' => 'Kelola Kepanitiaan & Arsip',
                'desc' => 'Atur SIE, panitia eksternal, review jobdesk, arsip 6 slot, formulir, dan e-sertifikat proker.',
                'tab' => 'proker',
                'section' => null,
                'url' => route('dashboard.pengurus.prokers.index'),
                'urlLabel' => 'Buka Proker Saya',
            ];
        }

        if ($user->canManageSystem()) {
            $quickTasks[] = [
                'badge' => 'PEMTEK',
                'title' => 'Pantau Adopsi & Kelola Sistem',
                'desc' => 'Cek kesiapan login, password NIM, dan Web Push pengurus serta kelola data master organisasi.',
                'tab' => 'sistem',
                'section' => null,
                'url' => route('dashboard.adoption.index'),
                'urlLabel' => 'Buka Pantauan Adopsi',
            ];
        }

        if ($user->canManagePemilu()) {
            $quickTasks[] = [
                'badge' => 'Pemilu',
                'title' => 'DPT TI Aktif, TPS & Kiosk',
                'desc' => 'Kelola pemilih Online/Offline, token otomatis H-1 jam, QR Fast-Lane, dan bilik suara.',
                'tab' => 'layanan',
                'section' => 'pemilu',
                'url' => route('dashboard.admin.elections.index'),
                'urlLabel' => 'Buka Panel Pemilu',
            ];
        }

        if ($user->canManageIthings()) {
            $quickTasks[] = [
                'badge' => 'iThings',
                'title' => 'Kelola Batch PO & Pesanan',
                'desc' => 'Atur katalog, verifikasi bukti bayar privat, status Ambil Sendiri, dan rekap produksi.',
                'tab' => 'layanan',
                'section' => 'ithings',
                'url' => route('dashboard.admin.ithings-orders.index'),
                'urlLabel' => 'Buka Pesanan iThings',
            ];
        }

        if (count($quickTasks) < 3 && $user->isPengurus()) {
            $quickTasks[] = [
                'badge' => 'Proker & Rapat',
                'title' => 'Setor Jobdesk & Cek Rapat',
                'desc' => 'Kumpulkan link/file tugas privat per tahap acara dan pantau jadwal rapat divisi Anda.',
                'tab' => 'proker',
                'section' => null,
                'url' => route('dashboard.pengurus.prokers.index'),
                'urlLabel' => 'Buka Proker Saya',
            ];
        }

        if (count($quickTasks) < 3) {
            $quickTasks[] = [
                'badge' => 'PWA & Notif',
                'title' => 'Install App & Nyalakan Notif',
                'desc' => 'Pasang portal ke layar utama HP dan aktifkan notifikasi Web Push untuk pengingat tugas.',
                'tab' => 'akun',
                'section' => null,
                'url' => route('dashboard.account.show'),
                'urlLabel' => 'Buka Akun Saya',
            ];
        }

        return [
            'badges' => array_slice(array_values(array_unique($badges)), 0, 5),
            'quickTasks' => array_slice($quickTasks, 0, 4),
            'canSeeSystemTab' => $canSeeSystemTab,
        ];
    }
}
