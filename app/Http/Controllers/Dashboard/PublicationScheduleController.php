<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Proker;
use App\Models\PublicationSchedule;
use App\Models\PublicationTicket;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicationScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user->canAccessPublicationTickets(),
            403,
            'Hanya Admin, BPH, Medsos, Medfo, BPH Proker, dan CO Humas/PDD yang dapat mengakses Timeline Share.'
        );

        $search = trim((string) $request->query('q', ''));
        $channel = in_array($request->query('channel'), ['instagram', 'whatsapp'], true)
            ? (string) $request->query('channel')
            : '';
        $month = (string) $request->query('month', '');
        $prokerId = $request->query('proker_id');
        $statusFilter = in_array($request->query('status'), ['pending', 'approved', 'revision', 'published'], true)
            ? (string) $request->query('status')
            : '';

        $schedules = PublicationSchedule::query()
            ->with([
                'proker:id,name,slug',
                'creator:id,name',
                'approver:id,name',
                'ticket:id,proker_id,title,status,content_type,script_content,script_url,design_url,design_note,published_url',
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('notes', 'like', "%{$search}%")
                        ->orWhere('content_type', 'like', "%{$search}%")
                        ->orWhereHas('proker', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('ticket', fn ($t) => $t->where('title', 'like', "%{$search}%"));
                });
            })
            ->when($channel !== '', fn ($q) => $q->where('channel', $channel))
            ->when($prokerId, fn ($q) => $q->where('proker_id', (int) $prokerId))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month), function ($q) use ($month): void {
                [$year, $mon] = explode('-', $month);
                $q->whereYear('publish_date', (int) $year)->whereMonth('publish_date', (int) $mon);
            })
            ->orderBy('publish_date')
            ->orderBy('publish_time')
            ->orderByDesc('id')
            ->get();

        // Detect schedule clashes (same channel + publish_date + publish_time among active entries)
        $slotCounts = [];
        $activeSlots = PublicationSchedule::query()
            ->where('status', '!=', 'revision')
            ->whereNotNull('publish_time')
            ->get(['channel', 'publish_date', 'publish_time']);

        foreach ($activeSlots as $slot) {
            $key = $slot->channel.'|'.$slot->publish_date?->format('Y-m-d').'|'.trim((string) $slot->publish_time);
            $slotCounts[$key] = ($slotCounts[$key] ?? 0) + 1;
        }

        $conflictKeys = array_keys(array_filter($slotCounts, fn (int $count): bool => $count > 1));

        $prokers = Proker::query()->active()->orderBy('name')->get(['id', 'name']);

        // Medsos + Admin/PEMTEK review schedules; BPH Umum is read-only monitor
        $canReview = $this->canReviewSchedules($user);

        $creatableProkers = $canReview
            ? $prokers
            : $prokers->filter(fn (Proker $p): bool => $this->userCanSubmitScheduleForProker($user, $p))->values();

        $linkableTickets = PublicationTicket::query()
            ->when(! $canReview, fn ($q) => $q->whereIn('proker_id', $creatableProkers->pluck('id')))
            ->orderByDesc('id')
            ->get(['id', 'proker_id', 'title', 'status']);

        $isReadOnlyBph = $user->isBphUmum() && ! $canReview;

        $stats = [
            'pending' => $schedules->where('status', 'pending')->count(),
            'approved' => $schedules->where('status', 'approved')->count(),
            'instagram' => $schedules->where('channel', 'instagram')->count(),
            'whatsapp' => $schedules->where('channel', 'whatsapp')->count(),
        ];

        return view('dashboard.publications.timeline', compact(
            'schedules',
            'prokers',
            'creatableProkers',
            'canReview',
            'isReadOnlyBph',
            'linkableTickets',
            'search',
            'channel',
            'month',
            'prokerId',
            'statusFilter',
            'conflictKeys',
            'stats'
        ));
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        $proker = Proker::query()->findOrFail((int) $request->input('proker_id'));
        $canDirectApprove = $this->canReviewSchedules($user);

        abort_unless(
            $canDirectApprove || $this->userCanSubmitScheduleForProker($user, $proker),
            403,
            'Hanya CO Humas Proker, BPH Proker (cadangan), atau Tim Medsos yang dapat mengajukan jadwal upload.'
        );

        $validated = $this->validateSchedule($request, $proker->id, allowMultipleDates: true);
        $dates = $validated['dates'];

        $createdSchedules = DB::transaction(function () use ($dates, $proker, $validated, $user, $canDirectApprove): array {
            $items = [];
            foreach ($dates as $date) {
                $items[] = PublicationSchedule::query()->create([
                    'proker_id' => $proker->id,
                    'ticket_id' => $validated['ticket_id'] ?? null,
                    'created_by' => $user->id,
                    'approved_by' => $canDirectApprove ? $user->id : null,
                    'approved_at' => $canDirectApprove ? now() : null,
                    'channel' => $validated['channel'],
                    'publish_date' => $date,
                    'publish_time' => filled($validated['publish_time'] ?? null) ? trim((string) $validated['publish_time']) : null,
                    'content_type' => $validated['content_type'],
                    'target_divisions' => $validated['channel'] === 'whatsapp' ? array_values($validated['target_divisions'] ?? []) : null,
                    'notes' => trim($validated['notes']),
                    'status' => $canDirectApprove ? 'approved' : 'pending',
                ]);
            }

            return $items;
        });

        if (! $canDirectApprove && isset($createdSchedules[0])) {
            $notifications->notifyScheduleSubmitted($createdSchedules[0], $user);
        }

        $count = count($createdSchedules);

        return back()->with([
            'type' => 'success',
            'message' => $count > 1
                ? ($canDirectApprove
                    ? "{$count} jadwal Timeline Share berhasil ditambahkan dan langsung di-ACC."
                    : "{$count} jadwal Timeline Share berhasil diajukan dan menunggu ACC Medsos.")
                : ($canDirectApprove
                    ? 'Jadwal Timeline Share berhasil ditambahkan dan langsung di-ACC.'
                    : 'Jadwal Timeline Share berhasil diajukan dan menunggu ACC Medsos.'),
        ]);
    }

    public function update(Request $request, PublicationSchedule $schedule, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        $canReview = $this->canReviewSchedules($user);
        $canEditAsProker = in_array($schedule->status, ['pending', 'revision'], true)
            && ((int) $schedule->created_by === (int) $user->id || $this->userCanSubmitScheduleForProker($user, $schedule->proker));

        abort_unless(
            $canReview || $canEditAsProker,
            403,
            'Anda tidak memiliki izin mengedit jadwal Timeline Share ini.'
        );

        $validated = $this->validateSchedule($request, $schedule->proker_id);
        $wasRevision = $schedule->status === 'revision';

        $updates = [
            'ticket_id' => $validated['ticket_id'] ?? null,
            'channel' => $validated['channel'],
            'publish_date' => $validated['publish_date'],
            'publish_time' => filled($validated['publish_time'] ?? null) ? trim((string) $validated['publish_time']) : null,
            'content_type' => $validated['content_type'],
            'target_divisions' => $validated['channel'] === 'whatsapp' ? array_values($validated['target_divisions'] ?? []) : null,
            'notes' => trim($validated['notes']),
        ];

        $resubmitted = false;
        if (! $canReview && $wasRevision) {
            $updates['status'] = 'pending';
            $updates['review_note'] = null;
            $resubmitted = true;
        }

        $previousTicketId = $schedule->ticket_id;
        $schedule->update($updates);

        $linkedSiblings = 0;
        $newTicketId = $validated['ticket_id'] ?? null;
        if (! empty($newTicketId) && (int) $newTicketId !== (int) $previousTicketId) {
            $normalizedNotes = mb_strtolower(trim((string) $schedule->notes));
            if ($normalizedNotes !== '') {
                $linkedSiblings = PublicationSchedule::query()
                    ->where('proker_id', $schedule->proker_id)
                    ->where('id', '!=', $schedule->id)
                    ->whereNull('ticket_id')
                    ->whereRaw('LOWER(TRIM(notes)) = ?', [$normalizedNotes])
                    ->update(['ticket_id' => (int) $newTicketId]);
            }
        }

        if ($resubmitted) {
            $notifications->notifyScheduleSubmitted($schedule->fresh(), $user);
        }

        $msg = $resubmitted
            ? 'Revisi jadwal telah diajukan ulang ke Tim Medsos.'
            : 'Jadwal upload berhasil diperbarui.';
        if ($linkedSiblings > 0) {
            $msg .= " {$linkedSiblings} jadwal serumpun ikut ditautkan ke tiket yang sama.";
        }

        return back()->with([
            'type' => 'success',
            'message' => $msg,
        ]);
    }

    public function review(Request $request, PublicationSchedule $schedule, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $this->canReviewSchedules($user),
            403,
            'Hanya Tim Medsos (atau Admin/PEMTEK) yang dapat mereview jadwal Timeline Share. BPH Umum bersifat pantau saja.'
        );

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,revision,published'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $decision = $validated['decision'];
        $note = filled($validated['review_note'] ?? null) ? trim((string) $validated['review_note']) : null;

        if ($decision === 'revision' && ! $note) {
            return back()->withErrors([
                'review_note' => 'Catatan revisi wajib diisi saat meminta revisi jadwal.',
            ]);
        }

        $schedule->update([
            'status' => $decision,
            'review_note' => $note,
            'approved_by' => in_array($decision, ['approved', 'published'], true) ? $user->id : $schedule->approved_by,
            'approved_at' => in_array($decision, ['approved', 'published'], true) ? ($schedule->approved_at ?? now()) : $schedule->approved_at,
        ]);

        // Two-way sync: marking a linked ReadyToPublish schedule as published also publishes the ticket
        if ($decision === 'published' && $schedule->ticket_id) {
            $ticket = $schedule->ticket;
            if ($ticket && $ticket->status === PublicationTicketStatus::ReadyToPublish) {
                $from = $ticket->status->value;
                $ticket->update([
                    'status' => PublicationTicketStatus::Published,
                    'published_at' => now(),
                ]);
                $ticket->logs()->create([
                    'user_id' => $user->id,
                    'action' => 'published',
                    'from_status' => $from,
                    'to_status' => PublicationTicketStatus::Published->value,
                    'note' => 'Otomatis ditandai tayang dari Timeline Share.',
                ]);
            }
        }

        $notifications->notifyScheduleReviewed($schedule, $user, $decision, $note);

        return back()->with([
            'type' => 'success',
            'message' => 'Status Timeline Share berhasil diperbarui menjadi '.$schedule->statusLabel().'.',
        ]);
    }

    public function destroy(Request $request, PublicationSchedule $schedule): RedirectResponse
    {
        $user = $request->user();
        $isManager = $this->canReviewSchedules($user);
        $isOwnerPending = (int) $schedule->created_by === (int) $user->id && in_array($schedule->status, ['pending', 'revision'], true);

        abort_unless($isManager || $isOwnerPending, 403, 'Anda tidak berhak menghapus jadwal ini.');

        $schedule->delete();

        return back()->with([
            'type' => 'success',
            'message' => 'Jadwal Timeline Share berhasil dihapus.',
        ]);
    }

    public function canReviewSchedules(User $user): bool
    {
        return $user->isMedsos() || $user->canManageSystem();
    }

    public function userCanSubmitScheduleForProker(User $user, Proker $proker): bool
    {
        if ($user->isBphProker($proker)) {
            return true;
        }

        return $user->prokerAssignments()
            ->where('proker_id', $proker->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($user)
            ->where('level', ProkerMemberLevel::Co)
            ->whereHas('prokerDivision', function ($divQuery): void {
                $divQuery->where(function ($sub): void {
                    $sub->whereRaw('LOWER(slug) LIKE ?', ['%humas%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%humas%'])
                        ->orWhereRaw('LOWER(slug) LIKE ?', ['%hubungan%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%hubungan%']);
                });
            })
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request, int $prokerId, bool $allowMultipleDates = false): array
    {
        $channel = (string) $request->input('channel', 'instagram');
        $allowedTypes = $channel === 'whatsapp'
            ? PublicationSchedule::WA_CONTENT_TYPES
            : PublicationSchedule::IG_CONTENT_TYPES;

        $rules = [
            'channel' => ['required', 'in:instagram,whatsapp'],
            'publish_time' => ['nullable', 'string', 'max:10'],
            'content_type' => ['required', Rule::in($allowedTypes)],
            'target_divisions' => ['required_if:channel,whatsapp', 'nullable', 'array'],
            'target_divisions.*' => [Rule::in(PublicationSchedule::WA_DIVISIONS)],
            'notes' => ['required', 'string', 'max:255'],
            'ticket_id' => ['nullable', 'integer', 'exists:publication_tickets,id'],
        ];

        if ($allowMultipleDates) {
            $rules['publish_date'] = ['nullable', 'date', 'required_without:publish_dates'];
            $rules['publish_dates'] = ['nullable', 'array', 'max:31', 'required_without:publish_date'];
            $rules['publish_dates.*'] = ['required', 'date'];
        } else {
            $rules['publish_date'] = ['required', 'date'];
        }

        $validated = $request->validate($rules);

        if ($allowMultipleDates) {
            $rawDates = [];
            if (! empty($validated['publish_dates']) && is_array($validated['publish_dates'])) {
                $rawDates = array_merge($rawDates, $validated['publish_dates']);
            }
            if (! empty($validated['publish_date'])) {
                $rawDates[] = $validated['publish_date'];
            }

            $dates = collect($rawDates)
                ->map(fn ($d): string => trim((string) $d))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($dates === []) {
                throw ValidationException::withMessages([
                    'publish_date' => 'Pilih minimal 1 tanggal upload.',
                ]);
            }

            $validated['dates'] = $dates;
            $validated['publish_date'] = $dates[0];
        }

        if (! empty($validated['ticket_id'])) {
            $ticket = PublicationTicket::query()->find((int) $validated['ticket_id']);
            if (! $ticket || (int) $ticket->proker_id !== $prokerId) {
                throw ValidationException::withMessages([
                    'ticket_id' => 'Tiket yang ditautkan harus berasal dari proker yang sama.',
                ]);
            }
        }

        return $validated;
    }
}
