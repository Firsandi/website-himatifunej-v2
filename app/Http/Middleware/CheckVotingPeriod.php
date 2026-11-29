<?php

namespace App\Http\Middleware;

use App\Services\ElectionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckVotingPeriod
{
    public function __construct(
        private readonly ElectionService $electionService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $election = $this->electionService->getActiveElection();

        if (! $election) {
            return redirect()->route('frontpage.pemilu.info', ['status' => 'notstarted']);
        }

        $phase = $this->electionService->getPhase($election);

        if ($phase === 'notstarted') {
            return redirect()->route('frontpage.pemilu.info', ['status' => 'notstarted']);
        }

        if ($phase === 'ended') {
            return redirect()->route('frontpage.pemilu.info', ['status' => 'ended']);
        }

        if ($phase === 'campaign') {
            if ($request->routeIs('frontpage.pemilu')) {
                return $next($request);
            }

            return redirect()->route('frontpage.pemilu.info', ['status' => 'campaign']);
        }

        return $next($request);
    }
}
