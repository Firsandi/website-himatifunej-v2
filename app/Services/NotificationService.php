<?php

namespace App\Services;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use App\Enums\UserRole;
use App\Models\CustomForm;
use App\Models\IthingsOrder;
use App\Models\Meeting;
use App\Models\Period;
use App\Models\PlottingWindow;
use App\Models\PortalNotification;
use App\Models\ProkerJobdesk;
use App\Models\PublicationSchedule;
use App\Models\PublicationTicket;
use App\Models\PublicationTicketLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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
        $notification = PortalNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
        ]);

        if ($user->pushSubscriptions()->exists()) {
            try {
                app(WebPushService::class)->sendToUser($user, $title, $body, $actionUrl, $type);
            } catch (Throwable $e) {
                Log::warning('Web Push dispatch skipped due to error.', [
                    'user_id' => $user->id,
                    'notification_id' => $notification->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $notification;
    }

    /**
     * Notify CO Divisi (or BPH Proker fallback) when a member submits a jobdesk deliverable.
     */
    public function notifyJobdeskSubmitted(ProkerJobdesk $jobdesk, User $submitter): int
    {
        $jobdesk->loadMissing(['proker:id,name', 'prokerDivision:id,name']);

        $recipients = User::query()
            ->where('is_active', true)
            ->where('id', '!=', $submitter->id)
            ->whereHas('prokerAssignments', function ($query) use ($jobdesk): void {
                $query->where('proker_id', $jobdesk->proker_id)
                    ->where('proker_division_id', $jobdesk->proker_division_id)
                    ->where('level', ProkerMemberLevel::Co)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan);
            })
            ->get();

        if ($recipients->isEmpty()) {
            $recipients = User::query()
                ->where('is_active', true)
                ->where('id', '!=', $submitter->id)
                ->whereHas('prokerAssignments', function ($query) use ($jobdesk): void {
                    $query->where('proker_id', $jobdesk->proker_id)
                        ->where('level', ProkerMemberLevel::BphProker)
                        ->where('status', ProkerAssignmentStatus::Ditetapkan);
                })
                ->get();
        }

        if ($recipients->isEmpty()) {
            return 0;
        }

        $prokerName = $jobdesk->proker?->name ?? 'Proker';
        $divName = $jobdesk->prokerDivision?->name ?? 'Divisi';
        $url = route('dashboard.pengurus.prokers.edit', [
            'proker' => $jobdesk->proker_id,
            'tab' => 'jobdesk',
            'division' => $jobdesk->proker_division_id,
        ]);

        foreach ($recipients as $recipient) {
            $this->notifyUser(
                user: $recipient,
                type: 'jobdesk_submitted',
                title: "Tugas Dikumpulkan: {$jobdesk->title}",
                body: "{$submitter->name} mengumpulkan tugas {$divName} ({$prokerName}). Silakan review atau ACC.",
                actionUrl: $url,
                relatedType: 'proker_jobdesk',
                relatedId: $jobdesk->id,
            );
        }

        return $recipients->count();
    }

    /**
     * Notify the jobdesk submitter when CO Divisi / BPH approves or requests revision.
     */
    public function notifyJobdeskReviewed(ProkerJobdesk $jobdesk, User $reviewer, string $decision, ?string $note = null): int
    {
        $jobdesk->loadMissing(['proker:id,name', 'prokerDivision:id,name', 'submitter']);
        $submitter = $jobdesk->submitter;

        if (! $submitter || ! $submitter->is_active || (int) $submitter->id === (int) $reviewer->id) {
            return 0;
        }

        $prokerName = $jobdesk->proker?->name ?? 'Proker';
        $isApprove = $decision === 'approve';
        $title = $isApprove
            ? "Tugas Di-ACC Selesai: {$jobdesk->title}"
            : "Revisi Tugas Diperlukan: {$jobdesk->title}";
        $body = $isApprove
            ? "{$reviewer->name} menyetujui tugas Anda pada {$prokerName}."
            : trim("{$reviewer->name} meminta revisi pada {$prokerName}.".($note ? " Catatan: {$note}" : ''));

        $url = $submitter->isExternal()
            ? route('dashboard.external.prokers.show', $jobdesk->proker_id)
            : route('dashboard.pengurus.prokers.edit', [
                'proker' => $jobdesk->proker_id,
                'tab' => 'jobdesk',
                'division' => $jobdesk->proker_division_id,
            ]);

        $this->notifyUser(
            user: $submitter,
            type: $isApprove ? 'jobdesk_approved' : 'jobdesk_revision',
            title: $title,
            body: $body,
            actionUrl: $url,
            relatedType: 'proker_jobdesk',
            relatedId: $jobdesk->id,
        );

        return 1;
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
     * Notify ticket stakeholders when someone posts a comment or reply in the review discussion thread.
     */
    public function notifyTicketCommented(
        PublicationTicket $ticket,
        PublicationTicketLog $log,
        User $actor,
        ?PublicationTicketLog $parent = null
    ): int {
        $recipients = $this->resolveResponsibleUsers($ticket);

        if ($ticket->creator && $ticket->creator->is_active) {
            $recipients = $recipients->push($ticket->creator);
        }

        if ($parent?->user && $parent->user->is_active) {
            $recipients = $recipients->push($parent->user);
        }

        $recipients = $recipients
            ->unique('id')
            ->reject(fn (User $u): bool => (int) $u->id === (int) $actor->id)
            ->values();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $prokerName = $ticket->proker?->name ?? 'Proker';
        $snippet = Str::limit(trim((string) $log->note), 120);
        $title = $parent
            ? "{$actor->name} membalas diskusi: {$ticket->title}"
            : "{$actor->name} berkomentar di: {$ticket->title}";
        $body = "Proker {$prokerName}: \"{$snippet}\"";
        $url = route('dashboard.publications.index', ['proker_id' => $ticket->proker_id]);

        foreach ($recipients as $recipient) {
            $this->notifyUser(
                user: $recipient,
                type: 'publication_comment',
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
     * Notify participants immediately when a meeting is scheduled.
     */
    public function notifyMeetingScheduled(Meeting $meeting, ?User $actor = null): int
    {
        $participants = $meeting->resolveParticipants()
            ->reject(fn (User $u): bool => $actor !== null && (int) $u->id === (int) $actor->id)
            ->values();

        $when = $meeting->scheduled_at->translatedFormat('d M Y H:i').' WIB';
        $where = $meeting->location ?: ($meeting->meeting_url ? 'Online Meeting' : 'Menyusul');
        $url = route('dashboard.meetings.index');

        foreach ($participants as $user) {
            $this->notifyUser(
                user: $user,
                type: 'meeting_scheduled',
                title: "Jadwal Rapat Baru: {$meeting->title}",
                body: "{$meeting->scopeLabel()} — {$when} ({$where}).",
                actionUrl: $url,
                relatedType: 'meeting',
                relatedId: $meeting->id,
            );
        }

        return $participants->count();
    }

    /**
     * Send meeting H-24h or H-1h reminders.
     */
    public function sendMeetingReminders(): int
    {
        $sent = 0;
        $now = now();
        $meetings = Meeting::query()
            ->with(['division', 'proker'])
            ->where('scheduled_at', '>', $now)
            ->where('scheduled_at', '<=', $now->copy()->addHours(25))
            ->get();

        $url = route('dashboard.meetings.index');

        foreach ($meetings as $meeting) {
            $minutesUntil = (int) $now->diffInMinutes($meeting->scheduled_at, false);
            $when = $meeting->scheduled_at->translatedFormat('d M Y H:i').' WIB';

            if ($minutesUntil <= 75 && $meeting->reminded_1h_at === null) {
                foreach ($meeting->resolveParticipants() as $user) {
                    $this->notifyUser(
                        user: $user,
                        type: 'meeting_reminder',
                        title: "Rapat 1 Jam Lagi: {$meeting->title}",
                        body: "Dimulai pukul {$meeting->scheduled_at->format('H:i')} WIB".($meeting->location ? " di {$meeting->location}." : '.'),
                        actionUrl: $meeting->meeting_url ?: $url,
                        relatedType: 'meeting',
                        relatedId: $meeting->id,
                    );
                    $sent++;
                }
                $meeting->forceFill(['reminded_1h_at' => $now])->save();
            } elseif ($minutesUntil <= 1440 && $minutesUntil > 75 && $meeting->reminded_24h_at === null) {
                foreach ($meeting->resolveParticipants() as $user) {
                    $this->notifyUser(
                        user: $user,
                        type: 'meeting_reminder',
                        title: "Pengingat Rapat Besok: {$meeting->title}",
                        body: "{$meeting->scopeLabel()} — {$when}.",
                        actionUrl: $url,
                        relatedType: 'meeting',
                        relatedId: $meeting->id,
                    );
                    $sent++;
                }
                $meeting->forceFill(['reminded_24h_at' => $now])->save();
            }
        }

        return $sent;
    }

    /**
     * Send daily jobdesk deadline reminders (H-3, H-1, or overdue >2 days escalation to CO/Ketupel).
     */
    public function sendJobdeskDeadlineReminders(): int
    {
        $sent = 0;
        $today = now()->startOfDay();
        $horizon = $today->copy()->addDays(3)->endOfDay();

        $jobdesks = ProkerJobdesk::query()
            ->with(['proker', 'prokerDivision'])
            ->where('status', '!=', JobdeskStatus::Done->value)
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<=', $horizon)
            ->get();

        foreach ($jobdesks as $job) {
            if (! $job->proker || ! $job->proker->status) {
                continue;
            }

            $alreadyToday = PortalNotification::query()
                ->where('related_type', 'proker_jobdesk')
                ->where('related_id', $job->id)
                ->where('created_at', '>=', $today)
                ->exists();

            if ($alreadyToday) {
                continue;
            }

            $daysDiff = (int) $today->diffInDays($job->deadline_at->copy()->startOfDay(), false);
            $isOverdueEscalation = $daysDiff <= -2;

            $recipients = $isOverdueEscalation
                ? $job->proker->prokerUsers()
                    ->with('user')
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->where(function ($q) use ($job): void {
                        $q->where('level', ProkerMemberLevel::BphProker)
                            ->orWhere(function ($sub) use ($job): void {
                                $sub->where('level', ProkerMemberLevel::Co)
                                    ->where('proker_division_id', $job->proker_division_id);
                            });
                    })
                    ->get()
                    ->map(fn ($pu): ?User => $pu->user)
                    ->filter(fn (?User $u): bool => $u !== null && $u->is_active)
                    ->unique('id')
                : $job->proker->prokerUsers()
                    ->with('user')
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->where('proker_division_id', $job->proker_division_id)
                    ->get()
                    ->map(fn ($pu): ?User => $pu->user)
                    ->filter(fn (?User $u): bool => $u !== null && $u->is_active)
                    ->unique('id');

            $title = $isOverdueEscalation
                ? "Jobdesk Terlambat: {$job->title}"
                : ($daysDiff <= 1 ? "Deadline Besok / Hari Ini: {$job->title}" : "Pengingat H-{$daysDiff}: {$job->title}");

            $body = "Proker {$job->proker->name} (".($job->prokerDivision?->shortName() ?? 'Panitia').") — tenggat {$job->deadline_at->format('d M Y')}.";
            $pengurusUrl = route('dashboard.pengurus.prokers.edit', ['proker' => $job->proker_id, 'tab' => 'jobdesk']);
            $externalUrl = route('dashboard.external.prokers.show', $job->proker_id);

            foreach ($recipients as $user) {
                $this->notifyUser(
                    user: $user,
                    type: $isOverdueEscalation ? 'jobdesk_overdue' : 'jobdesk_reminder',
                    title: $title,
                    body: $body,
                    actionUrl: $user->isExternal() ? $externalUrl : $pengurusUrl,
                    relatedType: 'proker_jobdesk',
                    relatedId: $job->id,
                );
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Send Hari-H reminders for approved Timeline Share schedules (Instagram & WhatsApp Story).
     */
    public function sendPublicationScheduleDayReminders(): int
    {
        $sent = 0;
        $today = now()->startOfDay();

        $schedules = PublicationSchedule::query()
            ->with(['proker', 'creator', 'ticket:id,title'])
            ->where('status', 'approved')
            ->whereDate('publish_date', $today->toDateString())
            ->get();

        $activePeriod = Period::query()->where('is_active', true)->first();

        foreach ($schedules as $schedule) {
            $alreadyReminded = PortalNotification::query()
                ->where('related_type', 'publication_schedule_day')
                ->where('related_id', $schedule->id)
                ->where('created_at', '>=', $today)
                ->exists();

            if ($alreadyReminded) {
                continue;
            }

            $recipients = collect();

            // 1. Tim Medsos
            $medsosUsers = User::query()
                ->where('is_active', true)
                ->where('role', UserRole::Pengurus)
                ->whereHas('periodAssignments', function ($query) use ($activePeriod): void {
                    $query->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
                        ->whereHas('division', function ($divQ): void {
                            $divQ->whereRaw('LOWER(slug) LIKE ?', ['%medsos%'])
                                ->orWhereRaw('LOWER(name) LIKE ?', ['%media sosial%']);
                        });
                })
                ->get();
            $recipients = $recipients->merge($medsosUsers);

            // 2. Creator jadwal (CO Humas / BPH Proker)
            if ($schedule->creator && $schedule->creator->is_active) {
                $recipients->push($schedule->creator);
            }

            // 3. Jika kanal WhatsApp Story dengan target_divisions, ingatkan seluruh pengurus di divisi target
            if ($schedule->channel === 'whatsapp' && is_array($schedule->target_divisions) && $schedule->target_divisions !== []) {
                $targets = array_map(fn ($d): string => strtoupper(trim((string) $d)), $schedule->target_divisions);

                $divisionUsers = User::query()
                    ->where('is_active', true)
                    ->where('role', UserRole::Pengurus)
                    ->whereHas('periodAssignments', function ($query) use ($activePeriod, $targets): void {
                        $query->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id))
                            ->whereHas('division', function ($divQ) use ($targets): void {
                                $divQ->whereIn(DB::raw('UPPER(COALESCE(short_name, ""))'), $targets)
                                    ->orWhereHas('parent', fn ($pQ) => $pQ->whereIn(DB::raw('UPPER(COALESCE(short_name, ""))'), $targets));
                            });
                    })
                    ->get();

                $recipients = $recipients->merge($divisionUsers);
            }

            $uniqueRecipients = $recipients->unique('id');
            if ($uniqueRecipients->isEmpty()) {
                continue;
            }

            $prokerName = $schedule->proker?->name ?? 'Proker';
            $timeText = filled($schedule->publish_time) ? " pukul {$schedule->publish_time} WIB" : ' hari ini';
            $channelTitle = $schedule->channel === 'whatsapp' ? 'Share WA Story' : 'Upload Instagram';
            $title = "Hari-H {$channelTitle}: {$prokerName}";
            $body = "{$schedule->content_type}{$timeText} — {$schedule->notes}";
            $url = route('dashboard.publications.timeline.index');

            foreach ($uniqueRecipients as $user) {
                $this->notifyUser(
                    user: $user,
                    type: 'publication_schedule_day',
                    title: $title,
                    body: $body,
                    actionUrl: $url,
                    relatedType: 'publication_schedule_day',
                    relatedId: $schedule->id,
                );
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Send H-2 / H-1 plotting closing reminder for eligible pengurus below min_prokers.
     */
    public function sendPlottingClosingReminders(): int
    {
        $activePeriod = Period::query()->where('is_active', true)->first();
        if (! $activePeriod) {
            return 0;
        }

        $window = PlottingWindow::query()->where('period_id', $activePeriod->id)->first();
        if (! $window || ! $window->isCurrentlyOpen() || ! $window->ends_at) {
            return 0;
        }

        $hoursLeft = (int) now()->diffInHours($window->ends_at, false);
        if ($hoursLeft < 0 || $hoursLeft > 48) {
            return 0;
        }

        $today = now()->startOfDay();
        $eligibleUsers = app(PlottingEligibilityService::class)->eligibleUsers($activePeriod);
        $sent = 0;

        foreach ($eligibleUsers as $user) {
            $alreadyToday = PortalNotification::query()
                ->where('user_id', $user->id)
                ->where('type', 'plotting_reminder')
                ->where('created_at', '>=', $today)
                ->exists();

            if ($alreadyToday) {
                continue;
            }

            $taken = $user->prokerAssignments()
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan->value, ProkerAssignmentStatus::Ditetapkan->value])
                ->whereHas('proker', fn ($q) => $q->where('period_id', $activePeriod->id)->where('counts_toward_plotting_limit', true))
                ->count();

            if ($taken >= $window->min_prokers) {
                continue;
            }

            $this->notifyUser(
                user: $user,
                type: 'plotting_reminder',
                title: 'Plotting Proker Segera Ditutup!',
                body: "Anda baru memilih {$taken}/{$window->min_prokers} proker minimal. Batas akhir: {$window->ends_at->translatedFormat('d M Y H:i')} WIB.",
                actionUrl: route('dashboard.pengurus.plotting.index'),
                relatedType: 'plotting_window',
                relatedId: $window->id,
            );
            $sent++;
        }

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
     * Notify all active iThings managers (Admin, PEMTEK, BPH Umum, active iThings committee)
     * when a new order is placed on the marketplace.
     */
    public function notifyIthingsOrderCreated(IthingsOrder $order): int
    {
        $recipients = $this->resolveIthingsManagers();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $url = route('dashboard.admin.ithings-orders.show', $order);
        $title = "Pesanan iThings Baru: {$order->order_code}";
        $body = "{$order->buyer_name} ({$order->buyerTypeLabel()}) memesan {$order->deliveryMethodLabel()} sebesar {$order->formatted_subtotal}.";

        foreach ($recipients as $recipient) {
            $this->notifyUser(
                user: $recipient,
                type: 'ithings_order_created',
                title: $title,
                body: $body,
                actionUrl: $url,
                relatedType: 'ithings_order',
                relatedId: $order->id,
            );
        }

        return $recipients->count();
    }

    /**
     * Notify active iThings managers when a buyer uploads a manual payment proof.
     * If the initial order notification is still unread for a recipient, update it in place
     * so the admin does not receive two redundant notifications for the same order.
     */
    public function notifyIthingsPaymentProofUploaded(IthingsOrder $order): int
    {
        $recipients = $this->resolveIthingsManagers();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $url = route('dashboard.admin.ithings-orders.show', $order);
        $title = "Bukti Bayar Diunggah: {$order->order_code}";
        $body = "{$order->buyer_name} mengunggah bukti pembayaran untuk pesanan {$order->order_code}. Silakan verifikasi.";
        $sentCount = 0;

        foreach ($recipients as $recipient) {
            $unreadOrderNotif = PortalNotification::query()
                ->where('user_id', $recipient->id)
                ->where('type', 'ithings_order_created')
                ->where('related_type', 'ithings_order')
                ->where('related_id', $order->id)
                ->whereNull('read_at')
                ->latest('id')
                ->first();

            if ($unreadOrderNotif) {
                $unreadOrderNotif->update([
                    'title' => "Pesanan & Bukti Bayar: {$order->order_code}",
                    'body' => "{$order->buyer_name} ({$order->buyerTypeLabel()}) memesan {$order->deliveryMethodLabel()} sebesar {$order->formatted_total_amount} dan sudah mengunggah bukti bayar.",
                ]);

                continue;
            }

            $this->notifyUser(
                user: $recipient,
                type: 'ithings_payment_proof_uploaded',
                title: $title,
                body: $body,
                actionUrl: $url,
                relatedType: 'ithings_order',
                relatedId: $order->id,
            );
            $sentCount++;
        }

        return $sentCount;
    }

    /**
     * Notify active Medsos members when a proker submits a new Timeline Share schedule.
     */
    public function notifyScheduleSubmitted(PublicationSchedule $schedule, User $actor): int
    {
        $schedule->loadMissing('proker:id,name');

        $recipients = User::query()
            ->where('is_active', true)
            ->where('id', '!=', $actor->id)
            ->whereIn('role', [UserRole::Admin, UserRole::Pengurus])
            ->get()
            ->filter(fn (User $u): bool => $u->isMedsos())
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $url = route('dashboard.publications.timeline.index', [
            'channel' => $schedule->channel,
            'month' => $schedule->publish_date?->format('Y-m'),
        ]);
        $prokerName = $schedule->proker?->name ?? 'Proker';
        $dateText = $schedule->publish_date?->format('d M Y') ?? '-';
        $title = "Timeline Share Baru: {$prokerName} ({$schedule->channelLabel()})";
        $body = "{$actor->name} mengajukan jadwal {$schedule->content_type} untuk {$dateText} ({$schedule->notes}).";

        foreach ($recipients as $recipient) {
            $this->notifyUser(
                user: $recipient,
                type: 'publication_action',
                title: $title,
                body: $body,
                actionUrl: $url,
                relatedType: 'publication_schedule',
                relatedId: $schedule->id,
            );
        }

        return $recipients->count();
    }

    /**
     * Notify schedule creator when Medsos/BPH reviews a Timeline Share entry.
     */
    public function notifyScheduleReviewed(PublicationSchedule $schedule, User $reviewer, string $decision, ?string $note = null): int
    {
        $creator = $schedule->creator;
        if (! $creator || ! $creator->is_active || $creator->id === $reviewer->id) {
            return 0;
        }

        $schedule->loadMissing('proker:id,name');
        $prokerName = $schedule->proker?->name ?? 'Proker';
        $url = route('dashboard.publications.timeline.index', [
            'channel' => $schedule->channel,
            'month' => $schedule->publish_date?->format('Y-m'),
        ]);

        $title = match ($decision) {
            'approved' => "Timeline Di-ACC: {$prokerName}",
            'published' => "Timeline Tayang: {$prokerName}",
            default => "Revisi Timeline: {$prokerName}",
        };
        $body = trim("{$reviewer->name} memperbarui status jadwal {$schedule->channelLabel()} ({$schedule->notes}).".($note ? " Catatan: {$note}" : ''));

        $this->notifyUser(
            user: $creator,
            type: $decision === 'revision' ? 'publication_revision' : 'publication_action',
            title: $title,
            body: $body,
            actionUrl: $url,
            relatedType: 'publication_schedule',
            relatedId: $schedule->id,
        );

        return 1;
    }

    /**
     * Notify Kasubdiv PEMTEK, Kadiv MEDIATEK & Admin when a user requests linking a form to a public Proker page.
     */
    public function notifyFormProkerLinkSubmitted(CustomForm $form, User $actor): int
    {
        $form->loadMissing('proker:id,name,slug');

        $recipients = User::query()
            ->with('periodAssignments.division')
            ->where('is_active', true)
            ->where('id', '!=', $actor->id)
            ->whereIn('role', [UserRole::Admin, UserRole::Pengurus])
            ->get()
            ->filter(fn (User $u): bool => $u->canManageCriticalSystem())
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $prokerName = $form->proker?->name ?? 'Proker';
        $url = route('dashboard.admin.forms.index', ['q' => $form->slug]);
        $title = "Pengajuan ACC Form Proker: {$prokerName}";
        $body = "{$actor->name} mengajukan penayangan formulir \"{$form->title}\" ke halaman publik {$prokerName}.";

        foreach ($recipients as $recipient) {
            $this->notifyUser(
                user: $recipient,
                type: 'form_proker_link_submitted',
                title: $title,
                body: $body,
                actionUrl: $url,
                relatedType: 'custom_form',
                relatedId: $form->id,
            );
        }

        return $recipients->count();
    }

    /**
     * Notify form creator when PEMTEK approves or requests revision on a Proker link request.
     */
    public function notifyFormProkerLinkReviewed(CustomForm $form, User $reviewer, string $decision, ?string $note = null): int
    {
        $form->loadMissing(['proker:id,name,slug', 'creator']);
        $creator = $form->creator;

        if (! $creator || ! $creator->is_active || (int) $creator->id === (int) $reviewer->id) {
            return 0;
        }

        $prokerName = $form->proker?->name ?? 'Proker';
        $url = route('dashboard.admin.forms.index', ['q' => $form->slug]);

        if ($decision === 'approved') {
            $title = "Form Disetujui PEMTEK: {$form->title}";
            $body = "Formulir untuk {$prokerName} telah disetujui {$reviewer->name} dan sudah tayang di halaman Proker. Buka daftar Formulir untuk langsung menyalin link.";
        } else {
            $title = "Perlu Revisi Form Proker: {$form->title}";
            $body = "{$reviewer->name} meminta revisi untuk penautan {$prokerName}: ".trim((string) $note);
        }

        $this->notifyUser(
            user: $creator,
            type: $decision === 'approved' ? 'form_proker_link_approved' : 'form_proker_link_rejected',
            title: $title,
            body: $body,
            actionUrl: $url,
            relatedType: 'custom_form',
            relatedId: $form->id,
        );

        return 1;
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveIthingsManagers(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Admin, UserRole::Pengurus])
            ->get()
            ->filter(fn (User $user): bool => $user->canManageIthings())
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
