<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\EmailStatus;
use App\Enums\VotingMode;
use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\ElectionKiosk;
use App\Models\ElectionVoter;
use App\Models\NimRecord;
use App\Services\ElectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TpsOperatorController extends Controller
{
    private const KIOSK_SESSION_SECONDS = 90;

    public function __construct(
        private readonly ElectionService $electionService
    ) {}

    public function index(Election $election): View
    {
        $this->ensureDefaultKiosk($election);

        $kiosks = $election->kiosks()->with('activeVoter')->get();
        $phase = $this->electionService->getPhase($election);
        $stats = $this->buildStats($election);

        return view('dashboard.admin.elections.tps', compact('election', 'kiosks', 'phase', 'stats'));
    }

    public function status(Election $election): JsonResponse
    {
        $this->clearExpiredSessions($election);

        $kiosks = $election->kiosks()
            ->with('activeVoter')
            ->get()
            ->map(function (ElectionKiosk $kiosk): array {
                $active = $kiosk->hasActiveSession();
                $remaining = $active && $kiosk->expires_at
                    ? max(0, (int) now()->diffInSeconds($kiosk->expires_at, false))
                    : 0;

                return [
                    'id' => $kiosk->id,
                    'name' => $kiosk->name,
                    'code' => $kiosk->code,
                    'pairing_pin' => $kiosk->pairing_pin,
                    'standalone_url' => $kiosk->standaloneUrl(),
                    'is_online' => $kiosk->isOnline(),
                    'is_enabled' => (bool) $kiosk->is_enabled,
                    'has_active_session' => $active,
                    'active_nim' => $active ? $kiosk->activeVoter?->nim : null,
                    'remaining_seconds' => $remaining,
                    'has_tamper_alert' => $kiosk->hasActiveTamperAlert(),
                    'tamper_reason' => $kiosk->tamper_reason,
                    'tamper_count' => (int) $kiosk->tamper_count,
                    'tamper_alert_label' => $kiosk->tamper_alert_at?->format('H:i:s'),
                    'last_seen_label' => $kiosk->last_seen_at?->diffForHumans() ?? 'Belum pernah terhubung',
                    'last_voted_label' => $kiosk->last_voted_at?->format('H:i:s') ?? '-',
                ];
            })
            ->values();

        return response()->json([
            'phase' => $this->electionService->getPhase($election),
            'stats' => $this->buildStats($election),
            'kiosks' => $kiosks,
        ]);
    }

    public function lookupVoter(Request $request, Election $election): JsonResponse
    {
        $phase = $this->electionService->getPhase($election);
        if ($phase !== 'voting') {
            return response()->json([
                'ok' => false,
                'message' => $phase === 'ended'
                    ? 'Masa pemungutan suara telah berakhir. Fitur TPS & pengecekan NIM sudah ditutup.'
                    : 'Pemungutan suara belum dibuka. Fitur TPS hanya aktif saat jadwal voting berlangsung.',
            ], 422);
        }

        $nim = trim((string) $request->query('nim', ''));
        if ($nim === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Masukkan NIM mahasiswa terlebih dahulu.',
            ], 422);
        }

        $eligibilityError = $this->electionService->validateEligibleTiVoter($nim);
        $nimRecord = NimRecord::query()->where('nim', $nim)->first();
        $voter = $election->voters()->where('nim', $nim)->first();

        if ($eligibilityError !== null && ! $voter) {
            return response()->json([
                'ok' => false,
                'eligible' => false,
                'message' => $eligibilityError,
                'student' => $nimRecord ? [
                    'nim' => $nimRecord->nim,
                    'name' => $nimRecord->name,
                    'angkatan' => $nimRecord->angkatan,
                    'status' => $nimRecord->status?->value,
                ] : null,
            ], 422);
        }

        // Eligible TI Aktif student who didn't pre-register: allow instant registration at TPS.
        if (! $voter) {
            return response()->json([
                'ok' => true,
                'eligible' => true,
                'registered' => false,
                'message' => 'Mahasiswa TI Aktif valid, belum masuk DPT. Klik "Daftarkan ke TPS & Buka Bilik" untuk melayani.',
                'student' => [
                    'nim' => $nim,
                    'name' => $nimRecord?->name ?? 'Mahasiswa TI Aktif',
                    'angkatan' => $nimRecord?->angkatan ?? '-',
                    'status' => $nimRecord?->status?->value ?? 'Aktif',
                ],
                'voter' => null,
            ]);
        }

        $canSeeToken = (bool) $request->user()?->canManagePemiluFull();
        $fastLaneUrl = ($canSeeToken && ! $voter->has_voted)
            ? route('frontpage.pemilu.vote', ['nim' => $voter->nim, 'token' => $voter->token])
            : null;

        return response()->json([
            'ok' => true,
            'eligible' => $eligibilityError === null,
            'registered' => true,
            'eligibility_warning' => $eligibilityError,
            'student' => [
                'nim' => $voter->nim,
                'name' => $nimRecord?->name ?? 'Terdaftar di DPT',
                'angkatan' => $nimRecord?->angkatan ?? '-',
                'status' => $nimRecord?->status?->value ?? '-',
            ],
            'voter' => [
                'id' => $voter->id,
                'nim' => $voter->nim,
                'voting_mode' => $voter->voting_mode?->value ?? 'online',
                'voting_mode_label' => $voter->voting_mode?->label() ?? 'Online (Email)',
                'has_voted' => (bool) $voter->has_voted,
                'voted_at' => $voter->voted_at?->format('d M Y H:i:s'),
                'vote_channel' => $voter->vote_channel,
                'email_status_label' => $voter->email_status?->label() ?? 'Pending',
                'token' => ($canSeeToken && ! $voter->has_voted) ? $voter->token : null,
                'fast_lane_url' => $fastLaneUrl,
            ],
        ]);
    }

    public function unlockKiosk(Request $request, Election $election): JsonResponse
    {
        $phase = $this->electionService->getPhase($election);
        if ($phase !== 'voting') {
            return response()->json([
                'ok' => false,
                'message' => $phase === 'ended'
                    ? 'Masa pemungutan suara telah berakhir. Bilik TPS sudah ditutup.'
                    : 'Bilik hanya dapat dibuka saat jadwal pemungutan suara sedang berlangsung.',
            ], 422);
        }

        $validated = $request->validate([
            'kiosk_id' => ['required', 'integer'],
            'nim' => ['required', 'string', 'max:32'],
        ]);

        $nim = trim($validated['nim']);
        $kioskId = (int) $validated['kiosk_id'];

        $result = DB::transaction(function () use ($election, $kioskId, $nim): array {
            $kiosk = ElectionKiosk::query()
                ->where('election_id', $election->id)
                ->whereKey($kioskId)
                ->lockForUpdate()
                ->first();

            if (! $kiosk || ! $kiosk->is_enabled) {
                return ['status' => 422, 'ok' => false, 'message' => 'Bilik tidak ditemukan atau sedang dinonaktifkan.'];
            }

            if ($kiosk->hasActiveSession()) {
                $occupiedNim = $kiosk->activeVoter?->nim ?? '-';

                return [
                    'status' => 422,
                    'ok' => false,
                    'message' => "{$kiosk->name} masih digunakan oleh NIM {$occupiedNim}. Tunggu selesai atau kunci paksa terlebih dahulu.",
                ];
            }

            $voter = ElectionVoter::query()
                ->where('election_id', $election->id)
                ->where('nim', $nim)
                ->lockForUpdate()
                ->first();

            if (! $voter) {
                if ($eligibilityError = $this->electionService->validateEligibleTiVoter($nim)) {
                    return ['status' => 422, 'ok' => false, 'message' => $eligibilityError];
                }

                $voter = $election->voters()->create([
                    'nim' => $nim,
                    'token' => $this->electionService->generateUniqueToken($election),
                    'voting_mode' => VotingMode::Offline,
                    'has_voted' => false,
                    'email_status' => EmailStatus::Pending,
                ]);
            }

            if ($voter->has_voted) {
                return [
                    'status' => 422,
                    'ok' => false,
                    'message' => "DITOLAK: NIM {$nim} sudah tercatat menggunakan hak pilihnya.",
                ];
            }

            // Release any other booth holding this same voter so only one booth is unlocked at a time.
            ElectionKiosk::query()
                ->where('election_id', $election->id)
                ->where('active_voter_id', $voter->id)
                ->where('id', '!=', $kiosk->id)
                ->update([
                    'active_voter_id' => null,
                    'unlocked_at' => null,
                    'expires_at' => null,
                ]);

            $now = now();
            $kiosk->update([
                'active_voter_id' => $voter->id,
                'unlocked_at' => $now,
                'expires_at' => $now->copy()->addSeconds(self::KIOSK_SESSION_SECONDS),
            ]);

            return [
                'status' => 200,
                'ok' => true,
                'message' => "{$kiosk->name} berhasil dibuka untuk NIM {$nim} selama ".self::KIOSK_SESSION_SECONDS.' detik.',
            ];
        });

        return response()->json([
            'ok' => $result['ok'],
            'message' => $result['message'],
        ], $result['status']);
    }

    public function lockKiosk(Election $election, ElectionKiosk $kiosk): JsonResponse
    {
        abort_unless($kiosk->election_id === $election->id, 404);

        $kiosk->update([
            'active_voter_id' => null,
            'unlocked_at' => null,
            'expires_at' => null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "{$kiosk->name} dikunci kembali ke mode Standby.",
        ]);
    }

    public function storeKiosk(Request $request, Election $election): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
        ]);

        $name = trim(preg_replace('/\s+/', ' ', $validated['name']) ?? '');

        $duplicateExists = $election->kiosks()
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->exists();

        if ($duplicateExists) {
            return redirect()->route('dashboard.admin.elections.tps.index', $election)
                ->withErrors(['name' => "Nama bilik \"{$name}\" sudah ada pada periode pemilu ini."])
                ->withInput();
        }

        $baseCode = Str::upper(Str::slug($name, '-') ?: 'BILIK');
        $code = $baseCode;
        $counter = 2;

        while ($election->kiosks()->where('code', $code)->exists()) {
            $code = $baseCode.'-'.$counter++;
        }

        $kiosk = $election->kiosks()->create([
            'name' => $name,
            'code' => $code,
            'pairing_pin' => (string) random_int(1000, 9999),
            'is_enabled' => true,
        ]);

        return redirect()->route('dashboard.admin.elections.tps.index', $election)->with([
            'type' => 'success',
            'message' => "Bilik {$kiosk->name} ditambahkan (Kode Pairing: {$kiosk->pairing_pin}).",
        ]);
    }

    public function destroyKiosk(Election $election, ElectionKiosk $kiosk): RedirectResponse
    {
        abort_unless($kiosk->election_id === $election->id, 404);

        if ($election->kiosks()->count() <= 1) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => 'Minimal harus tersedia 1 bilik suara untuk Pemilu.',
            ]);
        }

        $kiosk->delete();

        return redirect()->route('dashboard.admin.elections.tps.index', $election)->with([
            'type' => 'success',
            'message' => "Bilik {$kiosk->name} berhasil dihapus.",
        ]);
    }

    public function clearTamper(Election $election, ElectionKiosk $kiosk): JsonResponse
    {
        abort_unless($kiosk->election_id === $election->id, 404);

        $kiosk->update([
            'tamper_alert_at' => null,
            'tamper_reason' => null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Peringatan keamanan {$kiosk->name} telah ditandai selesai.",
        ]);
    }

    public function rotateToken(Election $election, ElectionKiosk $kiosk): JsonResponse
    {
        abort_unless($kiosk->election_id === $election->id, 404);

        $kiosk->update([
            'access_token' => Str::random(48),
            'tamper_alert_at' => null,
            'tamper_reason' => null,
        ]);

        return response()->json([
            'ok' => true,
            'standalone_url' => $kiosk->standaloneUrl(),
            'message' => "Link terisolasi {$kiosk->name} berhasil diperbarui. Link lama otomatis tidak berlaku.",
        ]);
    }

    private function ensureDefaultKiosk(Election $election): void
    {
        if ($election->kiosks()->exists()) {
            return;
        }

        $election->kiosks()->create([
            'name' => 'Bilik 1',
            'code' => 'BILIK-1',
            'pairing_pin' => (string) random_int(1000, 9999),
            'is_enabled' => true,
        ]);
    }

    private function clearExpiredSessions(Election $election): void
    {
        ElectionKiosk::query()
            ->where('election_id', $election->id)
            ->whereNotNull('active_voter_id')
            ->where('expires_at', '<=', now())
            ->update([
                'active_voter_id' => null,
                'unlocked_at' => null,
                'expires_at' => null,
            ]);
    }

    /**
     * @return array<string, int>
     */
    private function buildStats(Election $election): array
    {
        return [
            'total' => $election->voters()->count(),
            'voted' => $election->voters()->where('has_voted', true)->count(),
            'voted_online' => $election->voters()
                ->where('has_voted', true)
                ->where(fn ($q) => $q->whereNull('vote_channel')->orWhere('vote_channel', '!=', 'kiosk'))
                ->count(),
            'voted_kiosk' => $election->voters()->where('has_voted', true)->where('vote_channel', 'kiosk')->count(),
            'offline_total' => $election->voters()->where('voting_mode', VotingMode::Offline)->count(),
            'offline_remaining' => $election->voters()->where('voting_mode', VotingMode::Offline)->where('has_voted', false)->count(),
        ];
    }
}
