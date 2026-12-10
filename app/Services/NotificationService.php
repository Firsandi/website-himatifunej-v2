<?php

namespace App\Services;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use App\Enums\UserRole;
use App\Models\Period;
use App\Models\PortalNotification;
use App\Models\PublicationTicket;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService
{
    public const int LEVEL_6H = 1;

    public const int LEVEL_24H = 2;

    public const int LEVEL_48H_ESCALATION = 3;

    public function isQuietHours(?CarbonInterface $now = null): bool
    {
        $jakarta = ($now ?? now())->copy()->setTimezone('Asia/Jakarta');
        $hour = (int) $jakarta->format('G');

        return $hour >= 22 || $hour < 7;
    }

    /**
     * Send in-app notification to a user.
     */
    public function notifyUser(
        User $user,
        string $type,
        string $title,
        ?string $body = null,
        ?string $actionUrl = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
    ): PortalNotification {
        return PortalNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
        ]);
    }

    /**
     * Reset stage reminder tracking and notify the next responsible actors immediately.
     */
    public function notifyTicketStageChanged(PublicationTicket $ticket, ?User $actor = null, ?string $note = null): int
    {
        $ticket->forceFill([
            'stage_entered_at' => now(),
            'reminder_level' => 0,
            'last_reminded_at' => null,
        ])->save();

        if ($ticket->status === PublicationTicketStatus::Published) {
            return 0;
        }

        $recipients = $this->resolveResponsibleUsers($ticket)
            ->reject(fn (User $u): bool => $actor !== null && (int) $u->id === (int) $actor->id)
            ->values();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $prokerName = $ticket->proker?->name ?? 'Proker';
        $stageLabel = $ticket->status->label();
        $isRevision = in_array($ticket->status, [
            PublicationTicketStatus::RevisionScript,
            PublicationTicketStatus::RevisionDesign,
        ], true);

        $title = $isRevision
            ? "Revisi Diperlukan: {$ticket->title}"
            : "Giliran Anda ({$stageLabel}): {$ticket->title}";

        $body = trim(implode(' ', array_filter([
            "Proker {$prokerName}.",
            $note ? "Catatan: {$note}" : null,
        ])));

        $url = route('dashboard.publications.index', ['scope' => 'action', 'proker_id' => $ticket->proker_id]);

        foreach ($recipients as $recipient) {
            $this->notifyUser(
                user: $recipient,
                type: $isRevision ? 'publication_revision' : 'publication_action',
                title: $title,
                body: $body,
                actionUrl: $url,
                relatedType: 'publication_ticket',
                relatedId: $ticket->id,
            );
        }

        return $recipients->count();
    }

    /**
     * Send tiered reminder (6h / 24h) or 48h escalation to superiors for a stalled ticket.
     */
    public function sendTicketReminder(PublicationTicket $ticket, int $level, bool $sendEmail = true): int
    {
        $prokerName = $ticket->proker?->name ?? 'Proker';
        $waitingActor = $ticket->status->waitingActorLabel();
        $url = route('dashboard.publications.index', ['scope' => 'action', 'proker_id' => $ticket->proker_id]);

        if ($level >= self::LEVEL_48H_ESCALATION) {
            $recipients = $this->resolveEscalationUsers();
            $title = "Eskalasi 48 Jam: {$ticket->title}";
            $body = "Tiket publikasi {$prokerName} sudah >48 jam menunggu tindakan dari {$waitingActor} ({$ticket->status->label()}).";
            $type = 'publication_escalation';
        } elseif ($level === self::LEVEL_24H) {
            $recipients = $this->resolveResponsibleUsers($ticket);
            $title = "Reminder Mendesak (24 Jam): {$ticket->title}";
            $body = "Tiket {$prokerName} sudah 24 jam menunggu {$ticket->status->label()}. Segera proses ACC atau revisi.";
            $type = 'publication_reminder';
        } else {
            $recipients = $this->resolveResponsibleUsers($ticket);
            $title = "Reminder (6 Jam): {$ticket->title}";
            $body = "Tiket {$prokerName} masih menunggu {$ticket->status->label()}.";
            $type = 'publication_reminder';
        }

        $sent = 0;
        foreach ($recipients as $recipient) {
            $this->notifyUser(
                user: $recipient,
                type: $type,
                title: $title,
                body: $body,
                actionUrl: $url,
                relatedType: 'publication_ticket',
                relatedId: $ticket->id,
            );
            $sent++;

            if ($sendEmail && $level >= self::LEVEL_24H) {
                $targetEmail = $recipient->campusEmail() ?? $recipient->email;
                if (filled($targetEmail)) {
                    try {
                        Mail::send('emails.publication-reminder', [
                            'user' => $recipient,
                            'ticket' => $ticket,
                            'heading' => $title,
                            'bodyText' => $body,
                            'actionUrl' => $url,
                        ], function ($message) use ($targetEmail, $title): void {
                            $message->to($targetEmail)->subject("[HIMATIF] {$title}");
                        });
                    } catch (Throwable $e) {
                        Log::warning('Gagal mengirim email reminder publikasi: '.$e->getMessage());
                    }
                }
            }
        }

        $ticket->forceFill([
            'reminder_level' => $level,
            'last_reminded_at' => now(),
        ])->save();

        return $sent;
    }

    /**
     * Resolve active users responsible for acting on the ticket's current stage.
     *
     * @return Collection<int, User>
     */
    public function resolveResponsibleUsers(PublicationTicket $ticket): Collection
    {
        $activePeriod = Period::query()->where('is_active', true)->first();

        return match ($ticket->status) {
            PublicationTicketStatus::DraftScript, PublicationTicketStatus::RevisionScript => $this->resolveProkerCoUsers($ticket, ['humas', 'hubungan'])
                ->merge($ticket->creator ? collect([$ticket->creator]) : collect())
                ->unique('id')
                ->values(),

            PublicationTicketStatus::ReviewMedsos => $this->resolveDivisionUsers($activePeriod, ['media-sosial']),

            PublicationTicketStatus::DesignPdd, PublicationTicketStatus::RevisionDesign => $this->resolveProkerCoUsers($ticket, ['pdd', 'publikasi', 'dekorasi', 'dokumentasi', 'media'])
                ->whenEmpty(fn () => $this->resolveProkerBphUsers($ticket))
                ->unique('id')
                ->values(),

            PublicationTicketStatus::ReviewMedfo => $this->resolveDivisionUsers($activePeriod, ['media-informasi']),

            PublicationTicketStatus::ReviewKetupel => $this->resolveProkerBphUsers($ticket),

            PublicationTicketStatus::ReviewBph => $this->resolveBphUmumUsers($activePeriod),

            PublicationTicketStatus::ReadyToPublish => $this->resolveProkerCoUsers($ticket, ['pdd', 'publikasi'])
                ->merge($this->resolveProkerBphUsers($ticket))
                ->unique('id')
                ->values(),

            PublicationTicketStatus::Published => collect(),
        };
    }

    /**
     * Resolve superiors (BPH Inti & Kepala Divisi) for 48-hour escalation.
     *
     * @return Collection<int, User>
     */
    public function resolveEscalationUsers(): Collection
    {
        $activePeriod = Period::query()->where('is_active', true)->first();

        return User::query()
            ->where('is_active', true)
            ->where('role', UserRole::Pengurus)
            ->whereHas('periodAssignments', function ($query) use ($activePeriod): void {
                $query->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
                    ->whereIn('position', [
                        DivisionPosition::KetuaUmum->value,
                        DivisionPosition::Sekretaris->value,
                        DivisionPosition::Bendahara->value,
                        DivisionPosition::KepalaDivisi->value,
                    ]);
            })
            ->get();
    }

    /**
     * @param  array<int, string>  $slugs
     * @return Collection<int, User>
     */
    private function resolveDivisionUsers(?Period $activePeriod, array $slugs): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where('role', UserRole::Pengurus)
            ->whereHas('periodAssignments', function ($query) use ($activePeriod, $slugs): void {
                $query->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
                    ->whereHas('division', fn ($d) => $d->whereIn('slug', $slugs));
            })
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveBphUmumUsers(?Period $activePeriod): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where('role', UserRole::Pengurus)
            ->whereHas('periodAssignments', function ($query) use ($activePeriod): void {
                $query->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
                    ->whereIn('position', [
                        DivisionPosition::KetuaUmum->value,
                        DivisionPosition::Sekretaris->value,
                        DivisionPosition::Bendahara->value,
                        DivisionPosition::KepalaDivisi->value,
                        DivisionPosition::KepalaSubdivisi->value,
                    ]);
            })
            ->get();
    }

    /**
     * @param  array<int, string>  $keywords
     * @return Collection<int, User>
     */
    private function resolveProkerCoUsers(PublicationTicket $ticket, array $keywords): Collection
    {
        return $ticket->proker->prokerUsers()
            ->with(['user', 'prokerDivision'])
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->where('level', ProkerMemberLevel::Co)
            ->get()
            ->filter(function ($pu) use ($keywords): bool {
                if (! $pu->user || ! $pu->user->is_active || ! $pu->prokerDivision) {
                    return false;
                }
                $haystack = mb_strtolower($pu->prokerDivision->name.' '.$pu->prokerDivision->slug);
                foreach ($keywords as $kw) {
                    if (str_contains($haystack, $kw)) {
                        return true;
                    }
                }

                return false;
            })
            ->map(fn ($pu): User => $pu->user)
            ->unique('id')
            ->values();
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveProkerBphUsers(PublicationTicket $ticket): Collection
    {
        return $ticket->proker->prokerUsers()
            ->with('user')
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->where('level', ProkerMemberLevel::BphProker)
            ->get()
            ->map(fn ($pu): ?User => $pu->user)
            ->filter(fn (?User $u): bool => $u !== null && $u->is_active)
            ->unique('id')
            ->values();
    }
}
