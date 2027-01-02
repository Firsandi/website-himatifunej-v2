<?php

namespace App\Services;

use App\Enums\EmailStatus;
use App\Enums\StudentStatus;
use App\Enums\VotingMode;
use App\Mail\PemiluTokenMail;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionKiosk;
use App\Models\ElectionVoter;
use App\Models\NimRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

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
    public function submitVote(
        Election $election,
        string $nim,
        string $token,
        int $candidateId,
        string $voteChannel = 'online',
    ): ?string {
        if ($this->getPhase($election) !== 'voting') {
            return 'Pemungutan suara sedang tidak aktif.';
        }

        $candidate = ElectionCandidate::query()
            ->where('election_id', $election->id)
            ->whereKey($candidateId)
            ->first();

        if (! $candidate) {
            return 'Kandidat yang Anda pilih tidak ditemukan, silahkan hubungi panitia bila ada kesalahan.';
        }

        return DB::transaction(function () use ($election, $nim, $token, $candidate, $voteChannel): ?string {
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

            if ($voteChannel === 'online' && $voter->voting_mode === VotingMode::Offline) {
                return 'NIM ini terdaftar untuk memilih secara langsung di TPS (Offline). Silakan datang ke bilik TPS atau hubungi panitia untuk mengubah mode memilih.';
            }

            if (! hash_equals($voter->token, $token)) {
                return 'Token tidak valid, silahkan hubungi panitia bila ada kesalahan.';
            }

            $coarsenedTime = now()->startOfHour();
            $voter->update([
                'has_voted' => true,
                'voted_at' => $coarsenedTime,
                'vote_channel' => $voteChannel,
            ]);

            ElectionBallot::query()->create([
                'election_id' => $election->id,
                'candidate_id' => $candidate->id,
                'created_at' => $coarsenedTime,
            ]);

            return null;
        });
    }

    /**
     * Record an anonymous ballot from an unlocked TPS kiosk booth.
     *
     * @return array{ok: bool, message: string}
     */
    public function submitKioskVote(ElectionKiosk $kiosk, int $candidateId): array
    {
        $election = $kiosk->relationLoaded('election') ? $kiosk->election : $kiosk->election()->first();
        if (! $election || $this->getPhase($election) !== 'voting') {
            return ['ok' => false, 'message' => 'Pemungutan suara sedang tidak aktif.'];
        }

        $candidate = ElectionCandidate::query()
            ->where('election_id', $kiosk->election_id)
            ->whereKey($candidateId)
            ->first();

        if (! $candidate) {
            return ['ok' => false, 'message' => 'Kandidat yang dipilih tidak valid.'];
        }

        return DB::transaction(function () use ($kiosk, $candidate): array {
            $lockedKiosk = ElectionKiosk::query()->whereKey($kiosk->id)->lockForUpdate()->first();
            if (! $lockedKiosk || ! $lockedKiosk->is_enabled || ! $lockedKiosk->active_voter_id) {
                return ['ok' => false, 'message' => 'Sesi bilik tidak aktif atau sudah berakhir. Silakan hubungi panitia di pintu.'];
            }

            if ($lockedKiosk->expires_at !== null && $lockedKiosk->expires_at->isPast()) {
                $lockedKiosk->update([
                    'active_voter_id' => null,
                    'unlocked_at' => null,
                    'expires_at' => null,
                ]);

                return ['ok' => false, 'message' => 'Waktu sesi bilik sudah habis. Silakan minta panitia mengaktifkan ulang bilik.'];
            }

            $voter = ElectionVoter::query()
                ->where('election_id', $lockedKiosk->election_id)
                ->whereKey($lockedKiosk->active_voter_id)
                ->lockForUpdate()
                ->first();

            if (! $voter) {
                $lockedKiosk->update([
                    'active_voter_id' => null,
                    'unlocked_at' => null,
                    'expires_at' => null,
                ]);

                return ['ok' => false, 'message' => 'Data pemilih tidak ditemukan.'];
            }

            if ($voter->has_voted) {
                $lockedKiosk->update([
                    'active_voter_id' => null,
                    'unlocked_at' => null,
                    'expires_at' => null,
                ]);

                return ['ok' => false, 'message' => 'NIM ini sudah tercatat menggunakan hak pilihnya.'];
            }

            $coarsenedTime = now()->startOfHour();
            $voter->update([
                'has_voted' => true,
                'voted_at' => $coarsenedTime,
                'vote_channel' => 'kiosk',
            ]);

            ElectionBallot::query()->create([
                'election_id' => $lockedKiosk->election_id,
                'candidate_id' => $candidate->id,
                'created_at' => $coarsenedTime,
            ]);

            $lockedKiosk->update([
                'active_voter_id' => null,
                'unlocked_at' => null,
                'expires_at' => null,
                'last_voted_at' => now(),
            ]);

            return ['ok' => true, 'message' => 'Suara Anda berhasil dicatat. Terima kasih telah berpartisipasi!'];
        });
    }

    /**
     * Register or update a voter's preferred voting mode from an integrated public form.
     */
    public function registerVoterModeFromForm(Election $election, string $nim, VotingMode $mode): ?string
    {
        $nim = trim($nim);

        return DB::transaction(function () use ($election, $nim, $mode): ?string {
            $voter = ElectionVoter::query()
                ->where('election_id', $election->id)
                ->where('nim', $nim)
                ->lockForUpdate()
                ->first();

            if ($voter) {
                if ($voter->has_voted) {
                    return "NIM {$nim} sudah menggunakan hak pilihnya sehingga metode memilih tidak dapat diubah.";
                }

                $currentModeLabel = $voter->voting_mode?->label() ?? 'terdaftar';

                return "NIM {$nim} sudah terdaftar pada DPT Pemilu dengan mode {$currentModeLabel}. Jika Anda ingin mengubah metode memilih, silakan hubungi panitia Pemilu.";
            }

            $election->voters()->create([
                'nim' => $nim,
                'token' => $this->generateUniqueToken($election),
                'voting_mode' => $mode,
                'has_voted' => false,
                'email_status' => EmailStatus::Pending,
            ]);

            return null;
        });
    }

    /**
     * Send token email to a batch of online-mode voters filtered by email status.
     *
     * @return array{sent: int, failed: int, blocked: int}
     */
    public function sendOnlineBatchByStatus(Election $election, EmailStatus $status): array
    {
        $sent = 0;
        $failed = 0;
        $blocked = 0;

        $targets = $election->voters()
            ->where('voting_mode', VotingMode::Online)
            ->where('has_voted', false)
            ->where('email_status', $status)
            ->orderBy('id')
            ->get();

        foreach ($targets as $voter) {
            if ($this->validateEligibleTiVoter($voter->nim) !== null) {
                $voter->update(['email_status' => EmailStatus::Failed]);
                $blocked++;

                continue;
            }

            try {
                Mail::to($voter->nim.'@mail.unej.ac.id')->send(new PemiluTokenMail($election, $voter));
                $voter->update(['email_status' => EmailStatus::Sent]);
                $sent++;
            } catch (Throwable) {
                $voter->update(['email_status' => EmailStatus::Failed]);
                $failed++;
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'blocked' => $blocked,
        ];
    }

    public function generateUniqueToken(Election $election): string
    {
        do {
            $token = Str::upper(Str::random(8));
        } while ($election->voters()->where('token', $token)->exists());

        return $token;
    }
}
