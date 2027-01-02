<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontpage\SubmitVoteRequest;
use App\Services\ElectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PemiluController extends Controller
{
    public function __construct(
        private readonly ElectionService $electionService
    ) {}

    public function index(): View
    {
        $election = $this->electionService->getActiveElection();
        $candidates = $election?->candidates()->get() ?? collect();
        $tahun = $election?->year ?? date('Y');
        $tema = $election?->theme ?? '';
        $phase = $election ? $this->electionService->getPhase($election) : 'notstarted';

        return view('frontpage.modules.pemilu-index', compact('election', 'candidates', 'tahun', 'tema', 'phase'));
    }

    public function voteForm(Request $request): Response
    {
        $election = $this->electionService->getActiveElection();
        $candidates = $election?->candidates()->get() ?? collect();
        $tahun = $election?->year ?? date('Y');
        $prefillNim = trim((string) $request->query('nim', ''));
        $prefillToken = strtoupper(trim((string) $request->query('token', '')));

        return response()
            ->view('frontpage.modules.pemilu-vote', compact(
                'election',
                'candidates',
                'tahun',
                'prefillNim',
                'prefillToken'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function info(): View
    {
        $election = $this->electionService->getActiveElection();
        $tahun = $election?->year ?? date('Y');
        $phase = $election ? $this->electionService->getPhase($election) : 'notstarted';

        $announcementState = null;
        $announcementStart = null;
        $announcementEnd = null;
        $winner = null;
        $candidates = collect();
        $totalBallots = 0;

        if ($election && $phase === 'ended') {
            $announcementState = $this->electionService->getAnnouncementState($election);
            $announcementStart = $election->effectiveAnnouncementStart();
            $announcementEnd = $election->effectiveAnnouncementEnd();

            if ($announcementState === 'active') {
                $winner = $this->electionService->getWinner($election);

                if ($election->show_results_publicly) {
                    $candidates = $election->candidates()
                        ->withCount('ballots')
                        ->orderBy('nomor_urut')
                        ->get();
                    $totalBallots = $candidates->sum('ballots_count');
                }
            }
        }

        return view('frontpage.modules.pemilu-info', compact(
            'election',
            'tahun',
            'phase',
            'announcementState',
            'announcementStart',
            'announcementEnd',
            'winner',
            'candidates',
            'totalBallots'
        ));
    }

    public function submitVote(SubmitVoteRequest $request): RedirectResponse
    {
        $election = $this->electionService->getActiveElection();
        if (! $election) {
            return redirect()->route('frontpage.pemilu.info', ['status' => 'notstarted']);
        }

        $validated = $request->validated();
        $nimThrottleKey = 'pemilu-vote:'.$election->id.':'.$request->ip().':'.trim((string) $validated['nim']);

        if (RateLimiter::tooManyAttempts($nimThrottleKey, 5)) {
            $seconds = RateLimiter::availableIn($nimThrottleKey);

            return redirect()->back()->with([
                'type' => 'error',
                'message' => "Terlalu banyak percobaan token untuk NIM ini. Silakan coba lagi dalam {$seconds} detik.",
            ])->withInput();
        }

        $errorMessage = $this->electionService->submitVote(
            election: $election,
            nim: $validated['nim'],
            token: $validated['token'],
            candidateId: (int) $validated['candidate_id'],
        );

        if ($errorMessage !== null) {
            RateLimiter::hit($nimThrottleKey, 300);

            return redirect()->back()->with([
                'type' => 'error',
                'message' => $errorMessage,
            ])->withInput();
        }

        RateLimiter::clear($nimThrottleKey);

        return redirect()->route('frontpage.pemilu.info', ['status' => 'success']);
    }
}
