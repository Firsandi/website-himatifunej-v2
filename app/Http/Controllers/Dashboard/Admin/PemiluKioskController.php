<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\ElectionKiosk;
use App\Models\NimRecord;
use App\Services\ElectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PemiluKioskController extends Controller
{
    public function __construct(
        private readonly ElectionService $electionService
    ) {}

    public function index(Request $request): View
    {
        $electionId = $request->query('election_id');
        $election = $electionId
            ? Election::query()->find($electionId)
            : $this->electionService->getActiveElection();

        if ($election && ! $election->kiosks()->exists()) {
            $election->kiosks()->create([
                'name' => 'Bilik 1',
                'code' => 'BILIK-1',
                'pairing_pin' => (string) random_int(1000, 9999),
                'is_enabled' => true,
            ]);
        }

        $kiosks = $election?->kiosks()->where('is_enabled', true)->get() ?? collect();
        $selectedKioskId = $request->query('kiosk') ? (int) $request->query('kiosk') : null;
        if ($selectedKioskId && ! $kiosks->contains('id', $selectedKioskId)) {
            $selectedKioskId = null;
        }

        $candidates = $election?->candidates()->get() ?? collect();
        $phase = $election ? $this->electionService->getPhase($election) : 'notstarted';
        $standaloneMode = false;
        $standaloneToken = null;

        return view('dashboard.admin.elections.kiosk', compact(
            'election',
            'kiosks',
            'selectedKioskId',
            'candidates',
            'phase',
            'standaloneMode',
            'standaloneToken'
        ));
    }

    public function showByToken(string $token): View
    {
        $kiosk = $this->findKioskByToken($token);
        abort_unless($kiosk->is_enabled, 403, 'Bilik suara sedang dinonaktifkan.');

        $election = $kiosk->election;
        $kiosks = collect([$kiosk]);
        $selectedKioskId = $kiosk->id;
        $candidates = $election?->candidates()->get() ?? collect();
        $phase = $election ? $this->electionService->getPhase($election) : 'notstarted';
        $standaloneMode = true;
        $standaloneToken = $kiosk->access_token;

        return view('dashboard.admin.elections.kiosk', compact(
            'election',
            'kiosks',
            'selectedKioskId',
            'candidates',
            'phase',
            'standaloneMode',
            'standaloneToken'
        ));
    }

    public function heartbeatByToken(string $token): JsonResponse
    {
        return $this->heartbeat($this->findKioskByToken($token));
    }

    public function submitVoteByToken(Request $request, string $token): JsonResponse
    {
        return $this->submitVote($request, $this->findKioskByToken($token));
    }

    public function verifyExitPinByToken(Request $request, string $token): JsonResponse
    {
        return $this->verifyExitPin($request, $this->findKioskByToken($token));
    }

    public function reportTamperByToken(Request $request, string $token): JsonResponse
    {
        return $this->reportTamper($request, $this->findKioskByToken($token));
    }

    public function heartbeat(ElectionKiosk $kiosk): JsonResponse
    {
        if (! $kiosk->is_enabled) {
            return response()->json([
                'state' => 'disabled',
                'message' => 'Bilik suara sedang dinonaktifkan.',
            ], 403);
        }

        $kiosk->loadMissing('election');
        $election = $kiosk->election;

        $kiosk->update(['last_seen_at' => now()]);

        if ($kiosk->active_voter_id !== null && ($kiosk->expires_at === null || $kiosk->expires_at->isPast())) {
            $kiosk->update([
                'active_voter_id' => null,
                'unlocked_at' => null,
                'expires_at' => null,
            ]);
        }

        $phase = $election ? $this->electionService->getPhase($election) : 'notstarted';

        if ($phase !== 'voting' && $kiosk->active_voter_id !== null) {
            $kiosk->update([
                'active_voter_id' => null,
                'unlocked_at' => null,
                'expires_at' => null,
            ]);
        }

        if ($phase === 'voting' && $kiosk->hasActiveSession()) {
            $voter = $kiosk->activeVoter;
            if ($voter && ! $voter->has_voted) {
                $studentName = NimRecord::query()->where('nim', $voter->nim)->value('name');
                $remaining = $kiosk->expires_at
                    ? max(0, (int) now()->diffInSeconds($kiosk->expires_at, false))
                    : 0;

                return response()->json([
                    'state' => 'unlocked',
                    'phase' => $phase,
                    'kiosk_name' => $kiosk->name,
                    'kiosk_code' => $kiosk->code,
                    'pairing_pin' => $kiosk->pairing_pin,
                    'voter_nim' => $voter->nim,
                    'student_name' => $studentName ?? 'Mahasiswa TI Aktif',
                    'remaining_seconds' => $remaining,
                ]);
            }

            $kiosk->update([
                'active_voter_id' => null,
                'unlocked_at' => null,
                'expires_at' => null,
            ]);
        }

        return response()->json([
            'state' => 'standby',
            'phase' => $phase,
            'kiosk_name' => $kiosk->name,
            'kiosk_code' => $kiosk->code,
            'pairing_pin' => $kiosk->pairing_pin,
        ]);
    }

    public function submitVote(Request $request, ElectionKiosk $kiosk): JsonResponse
    {
        if (! $kiosk->is_enabled) {
            return response()->json([
                'ok' => false,
                'message' => 'Bilik suara sedang dinonaktifkan.',
            ], 422);
        }

        $kiosk->loadMissing('election');
        $election = $kiosk->election;

        if (! $election || $this->electionService->getPhase($election) !== 'voting') {
            return response()->json([
                'ok' => false,
                'message' => 'Pemungutan suara sedang tidak aktif.',
            ], 422);
        }

        $validated = $request->validate([
            'candidate_id' => ['required', 'integer'],
        ], [
            'candidate_id.required' => 'Silakan pilih salah satu pasangan calon terlebih dahulu.',
        ]);

        $result = $this->electionService->submitKioskVote($kiosk, (int) $validated['candidate_id']);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function verifyExitPin(Request $request, ElectionKiosk $kiosk): JsonResponse
    {
        $kiosk->loadMissing('election');
        $expectedPin = trim((string) ($kiosk->election?->kiosk_pin ?? ''));
        $submittedPin = trim((string) $request->input('pin', ''));

        if ($expectedPin === '') {
            return response()->json([
                'ok' => false,
                'message' => 'PIN keamanan bilik belum dikonfigurasi oleh panitia.',
            ], 422);
        }

        if ($submittedPin === '' || ! hash_equals($expectedPin, $submittedPin)) {
            return response()->json([
                'ok' => false,
                'message' => 'PIN keamanan salah.',
            ], 422);
        }

        if ($kiosk->tamper_alert_at !== null) {
            $kiosk->update([
                'tamper_alert_at' => null,
                'tamper_reason' => null,
            ]);
        }

        return response()->json(['ok' => true]);
    }

    public function reportTamper(Request $request, ElectionKiosk $kiosk): JsonResponse
    {
        if (! $kiosk->is_enabled) {
            return response()->json(['ok' => false], 403);
        }

        $reason = trim((string) $request->input('reason', 'Keluar dari layar bilik suara'));
        $reason = mb_substr($reason !== '' ? $reason : 'Keluar dari layar bilik suara', 0, 120);

        $kiosk->forceFill([
            'tamper_alert_at' => now(),
            'tamper_reason' => $reason,
            'tamper_count' => (int) $kiosk->tamper_count + 1,
        ])->save();

        return response()->json([
            'ok' => true,
            'tamper_count' => $kiosk->tamper_count,
        ]);
    }

    private function findKioskByToken(string $token): ElectionKiosk
    {
        $kiosk = ElectionKiosk::query()
            ->with('election')
            ->where('access_token', $token)
            ->first();

        abort_if(! $kiosk || ! hash_equals((string) $kiosk->access_token, $token), 404);

        return $kiosk;
    }
}
