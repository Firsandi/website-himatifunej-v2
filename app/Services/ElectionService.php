<?php

namespace App\Services;

use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
use Illuminate\Support\Facades\DB;

class ElectionService
{
    public function getActiveElection(): ?Election
    {
        return Election::query()
            ->orderByDesc('is_active')
            ->orderByDesc('year')
            ->first();
    }

    /**
     * Determine current election phase: notstarted | campaign | voting | ended.
     */
    public function getPhase(Election $election): string
    {
        $now = now();

        if ($now->lt($election->campaign_start_at)) {
            return 'notstarted';
        }

        if ($now->lt($election->voting_start_at)) {
            return 'campaign';
        }

        if ($now->gt($election->voting_end_at)) {
            return 'ended';
        }

        return 'voting';
    }

    /**
     * Record an anonymous ballot while marking the voter as having voted.
     * Returns null on success or an Indonesian error message on failure.
     */
    public function submitVote(Election $election, string $nim, string $token, int $candidateId): ?string
    {
        $candidate = ElectionCandidate::query()
            ->where('election_id', $election->id)
            ->whereKey($candidateId)
            ->first();

        if (! $candidate) {
            return 'Kandidat yang Anda pilih tidak ditemukan, silahkan hubungi panitia bila ada kesalahan.';
        }

        return DB::transaction(function () use ($election, $nim, $token, $candidate): ?string {
            $voter = ElectionVoter::query()
                ->where('election_id', $election->id)
                ->where('nim', $nim)
                ->lockForUpdate()
                ->first();

            if (! $voter) {
                return 'NIM anda belum terdaftar, silahkan hubungi panitia bila ada kesalahan.';
            }

            if ($voter->has_voted) {
                return 'Suara sudah pernah dipakai, silahkan hubungi panitia bila ada kesalahan.';
            }

            if (! hash_equals($voter->token, $token)) {
                return 'Token tidak valid, silahkan hubungi panitia bila ada kesalahan.';
            }

            $voter->update([
                'has_voted' => true,
                'voted_at' => now(),
            ]);

            ElectionBallot::query()->create([
                'election_id' => $election->id,
                'candidate_id' => $candidate->id,
            ]);

            return null;
        });
    }
}
