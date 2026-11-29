<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
use App\Models\NimRecord;
use Illuminate\Support\Facades\DB;

class ElectionService
{
    /**
     * Format NIM Teknologi Informasi UNEJ: 2 digit angkatan + 24 (Fasilkom) + 101020 (TI) + 2 digit nomor urut.
     */
    public const TI_NIM_PATTERN = '/^\d{2}24101020\d{2}$/';

    public function isTiNim(string $nim): bool
    {
        return preg_match(self::TI_NIM_PATTERN, trim($nim)) === 1;
    }

    /**
     * Validate that a NIM belongs to an active Teknologi Informasi student in nim_records.
     * Returns null when eligible, or an Indonesian error message otherwise.
     */
    public function validateEligibleTiVoter(string $nim): ?string
    {
        $nim = trim($nim);

        if (! $this->isTiNim($nim)) {
            return "NIM {$nim} bukan format NIM Teknologi Informasi (12 digit dengan kode prodi 101020, contoh: 242410102056).";
        }

        $record = NimRecord::query()->where('nim', $nim)->first();
        if (! $record) {
            return "NIM {$nim} belum terdaftar di data NIM Checker mahasiswa TI.";
        }

        if ($record->status !== StudentStatus::Aktif) {
            $statusLabel = $record->status?->value ?? 'Tidak Aktif';

            return "NIM {$nim} berstatus {$statusLabel} (hanya mahasiswa TI berstatus Aktif yang berhak menerima token Pemilu).";
        }

        return null;
    }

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
     * Determine winner announcement state after voting ends: waiting | active | expired.
     */
    public function getAnnouncementState(Election $election): string
    {
        $start = $election->effectiveAnnouncementStart();
        $end = $election->effectiveAnnouncementEnd();

        if (! $start || ! $end) {
            return 'expired';
        }

        $now = now();
        if ($now->lt($start)) {
            return 'waiting';
        }

        if ($now->lte($end)) {
            return 'active';
        }

        return 'expired';
    }

    /**
     * Return the winning candidate when there is a strict single leader with > 0 votes.
     */
    public function getWinner(Election $election): ?ElectionCandidate
    {
        $ranked = $election->candidates()
            ->withCount('ballots')
            ->orderByDesc('ballots_count')
            ->orderBy('nomor_urut')
            ->get();

        $top = $ranked->first();
        if (! $top || $top->ballots_count <= 0) {
            return null;
        }

        $second = $ranked->get(1);
        if ($second && $second->ballots_count === $top->ballots_count) {
            return null;
        }

        return $top;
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
