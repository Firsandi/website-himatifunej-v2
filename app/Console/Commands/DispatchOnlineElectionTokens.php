<?php

namespace App\Console\Commands;

use App\Enums\EmailStatus;
use App\Models\Election;
use App\Services\ElectionService;
use Illuminate\Console\Command;

class DispatchOnlineElectionTokens extends Command
{
    protected $signature = 'elections:dispatch-online-tokens';

    protected $description = 'Kirim token email otomatis ke pemilih Online 1 jam sebelum pemungutan suara dimulai.';

    public function handle(ElectionService $electionService): int
    {
        $now = now();

        $elections = Election::query()
            ->where('is_active', true)
            ->where('auto_send_online_tokens', true)
            ->whereNull('auto_tokens_dispatched_at')
            ->whereNotNull('voting_start_at')
            ->whereNotNull('voting_end_at')
            ->where('voting_end_at', '>', $now)
            ->get();

        $processed = 0;

        foreach ($elections as $election) {
            $dispatchAt = $election->voting_start_at->copy()->subHour();
            if ($now->lt($dispatchAt)) {
                continue;
            }

            // Atomic claim prevents duplicate blasts if two scheduler runs overlap.
            $claimed = Election::query()
                ->whereKey($election->id)
                ->whereNull('auto_tokens_dispatched_at')
                ->update(['auto_tokens_dispatched_at' => $now]);

            if ($claimed === 0) {
                continue;
            }

            $result = $electionService->sendOnlineBatchByStatus($election, EmailStatus::Pending);
            $processed++;

            $this->info("Pemilu {$election->year}: {$result['sent']} terkirim, {$result['failed']} gagal, {$result['blocked']} diblokir.");
        }

        if ($processed === 0) {
            $this->line('Tidak ada periode Pemilu yang perlu pengiriman token otomatis saat ini.');
        }

        return self::SUCCESS;
    }
}
