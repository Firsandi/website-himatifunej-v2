<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Proker;
use App\Models\PublicationSchedule;
use App\Models\PublicationTicket;
use App\Models\PublicationTicketReaction;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicationTicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user->canAccessPublicationTickets(),
            403,
            'Hanya Admin, BPH, Medsos, Medfo, BPH Proker, dan CO Humas/PDD yang dapat mengakses Approval Publikasi.'
        );

        $search = trim((string) $request->query('q', ''));
        $prokerId = $request->query('proker_id');
        $statusFilter = (string) $request->query('status', '');
        $scope = (string) $request->query('scope', 'all');

        $canSeeAll = $user->isAdmin() || $user->isBphUmum() || $user->isPemtek() || $user->isMedsos() || $user->isMedfo();
        $myProkerIds = $this->accessibleProkerIds($user);

        $baseQuery = PublicationTicket::query()
            ->with([
                'proker:id,name,slug',
                'creator:id,name',
                'logs.user:id,name',
                'logs.parent.user:id,name',
                'reactions.user:id,name',
            ])
            ->when(! $canSeeAll, fn ($q) => $q->whereIn('proker_id', $myProkerIds))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('content_type', 'like', "%{$search}%")
                        ->orWhereHas('proker', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($prokerId, fn ($q) => $q->where('proker_id', (int) $prokerId))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest('updated_at');

        $allTickets = $baseQuery->get();

        $actionRequiredCount = $allTickets->filter(fn (PublicationTicket $t): bool => $t->needsActionFrom($user))->count();
        $inReviewCount = $allTickets->whereIn('status', [
            PublicationTicketStatus::ReviewMedsos,
            PublicationTicketStatus::ReviewMedfo,
            PublicationTicketStatus::ReviewKetupel,
            PublicationTicketStatus::ReviewBph,
        ])->count();
        $readyCount = $allTickets->where('status', PublicationTicketStatus::ReadyToPublish)->count();
        $publishedCount = $allTickets->where('status', PublicationTicketStatus::Published)->count();

        $tickets = $scope === 'action'
            ? $allTickets->filter(fn (PublicationTicket $t): bool => $t->needsActionFrom($user))->values()
            : $allTickets;

        $prokers = Proker::query()
            ->active()
            ->when(! $canSeeAll, fn ($q) => $q->whereIn('id', $myProkerIds))
            ->orderBy('name')
            ->get(['id', 'name']);

        $creatableProkers = ($user->isAdmin() || $user->isBphUmum())
            ? $prokers
            : $prokers->filter(fn (Proker $p): bool => PublicationTicket::userCanCreateForProker($user, $p))->values();

        $prefillSchedule = null;
        if ($request->filled('from_schedule')) {
            $candidate = PublicationSchedule::query()->with('proker:id,name')->find((int) $request->query('from_schedule'));
            if ($candidate && $candidate->proker && PublicationTicket::userCanCreateForProker($user, $candidate->proker)) {
                $prefillSchedule = $candidate;
            }
        }

        return view('dashboard.publications.index', compact(
            'tickets',
            'prokers',
            'creatableProkers',
            'prefillSchedule',
            'search',
            'prokerId',
            'statusFilter',
            'scope',
            'actionRequiredCount',
            'inReviewCount',
            'readyCount',
            'publishedCount'
        ));
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'proker_id' => ['required', 'exists:prokers,id'],
            'title' => ['required', 'string', 'max:255'],
            'content_type' => ['required', Rule::in(PublicationTicket::CONTENT_TYPES)],
            'target_publish_at' => ['nullable', 'date'],
            'script_content' => ['nullable', 'string', 'max:5000'],
            'script_url' => ['nullable', 'url:http,https', 'max:2048'],
            'submit_now' => ['nullable', 'boolean'],
            'schedule_id' => ['nullable', 'integer', 'exists:publication_schedules,id'],
        ], [
            'script_url.url' => 'Tautan skrip harus diawali dengan http:// atau https://.',
        ]);

        $proker = Proker::query()->findOrFail((int) $validated['proker_id']);
        abort_unless(
            PublicationTicket::userCanCreateForProker($user, $proker),
            403,
            'Hanya Admin, BPH Umum, BPH Proker, atau Koordinator Humas proker terkait yang dapat membuat tiket publikasi.'
        );

        $submitNow = $request->boolean('submit_now');
        if ($submitNow && empty(trim((string) ($validated['script_content'] ?? ''))) && empty(trim((string) ($validated['script_url'] ?? '')))) {
            return redirect()->back()->withErrors([
                'publication' => 'Isi teks skrip/caption atau tautan Google Docs sebelum mengajukan ke Medsos.',
            ])->withInput();
        }

        $status = $submitNow
            ? PublicationTicketStatus::ReviewMedsos
            : PublicationTicketStatus::DraftScript;

        $cleanTitle = trim($validated['title']);
        $lockKey = 'pub-ticket-store:'.$user->id.':'.$proker->id.':'.md5(mb_strtolower($cleanTitle).'|'.$validated['content_type']);

        $isDuplicate = false;
        $linkedScheduleCount = 0;

        $ticket = Cache::lock($lockKey, 10)->block(5, function () use (
            $proker,
            $user,
            $cleanTitle,
            $validated,
            $status,
            $submitNow,
            &$isDuplicate,
            &$linkedScheduleCount
        ): PublicationTicket {
            return DB::transaction(function () use (
                $proker,
                $user,
                $cleanTitle,
                $validated,
                $status,
                $submitNow,
                &$isDuplicate,
                &$linkedScheduleCount
            ): PublicationTicket {
                // Idempotency guard: prevent duplicate ticket creation on rapid double-click (15s window)
                $existing = PublicationTicket::query()
                    ->where('proker_id', $proker->id)
                    ->where('created_by', $user->id)
                    ->where('title', $cleanTitle)
                    ->where('content_type', $validated['content_type'])
                    ->where('created_at', '>=', now()->subSeconds(15))
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $isDuplicate = true;

                    return $existing;
                }

                $created = PublicationTicket::query()->create([
                    'proker_id' => $proker->id,
                    'created_by' => $user->id,
                    'title' => $cleanTitle,
                    'content_type' => $validated['content_type'],
                    'target_publish_at' => $validated['target_publish_at'] ?? null,
                    'status' => $status,
                    'script_content' => trim((string) ($validated['script_content'] ?? '')) ?: null,
                    'script_url' => trim((string) ($validated['script_url'] ?? '')) ?: null,
                    'stage_entered_at' => now(),
                ]);

                $created->logs()->create([
                    'user_id' => $user->id,
                    'action' => $submitNow ? 'submitted_script' : 'created',
                    'from_status' => null,
                    'to_status' => $status->value,
                    'note' => $submitNow ? 'Tiket dibuat & langsung diajukan ke Review Medsos.' : 'Draft skrip dibuat.',
                ]);

                if (! empty($validated['schedule_id'])) {
                    $schedule = PublicationSchedule::query()->whereKey((int) $validated['schedule_id'])->lockForUpdate()->first();
                    if ($schedule && (int) $schedule->proker_id === (int) $proker->id) {
                        $schedule->update(['ticket_id' => $created->id]);
                        $linkedScheduleCount = 1;

                        $normalizedNotes = mb_strtolower(trim((string) $schedule->notes));
                        if ($normalizedNotes !== '') {
                            $linkedScheduleCount += PublicationSchedule::query()
                                ->where('proker_id', $proker->id)
                                ->where('id', '!=', $schedule->id)
                                ->whereNull('ticket_id')
                                ->whereRaw('LOWER(TRIM(notes)) = ?', [$normalizedNotes])
                                ->update(['ticket_id' => $created->id]);
                        }
                    }
                }

                return $created;
            });
        });

        if ($isDuplicate) {
            return redirect()->route('dashboard.publications.index', ['proker_id' => $proker->id])->with([
                'type' => 'info',
                'message' => "Tiket \"{$ticket->title}\" sudah tercatat sebelumnya (permintaan ganda diabaikan).",
            ]);
        }

        if ($submitNow) {
            $notifications->notifyTicketStageChanged($ticket->load('proker', 'creator'), $user);
        }

        $baseMsg = $submitNow
            ? "Tiket \"{$ticket->title}\" diajukan ke antrean Review Medsos."
            : "Draft tiket \"{$ticket->title}\" berhasil disimpan.";

        if ($linkedScheduleCount > 1) {
            $baseMsg .= " Otomatis ditautkan ke {$linkedScheduleCount} jadwal upload serumpun.";
        }

        return redirect()->route('dashboard.publications.index', ['proker_id' => $proker->id])->with([
            'type' => 'success',
            'message' => $baseMsg,
        ]);
    }

    public function submitScript(Request $request, PublicationTicket $ticket, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        abort_unless($ticket->userCanSubmitScript($user), 403, 'Anda tidak memiliki izin mengajukan skrip pada tiket ini.');

        $validated = $request->validate([
            'script_content' => ['nullable', 'string', 'max:5000'],
            'script_url' => ['nullable', 'url:http,https', 'max:2048'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $scriptText = trim((string) ($validated['script_content'] ?? ''));
        $scriptUrl = trim((string) ($validated['script_url'] ?? ''));

        if ($scriptText === '' && $scriptUrl === '') {
            return redirect()->back()->withErrors([
                'publication' => 'Isi teks skrip/caption atau tautan Google Docs sebelum mengajukan ke Medsos.',
            ]);
        }

        $from = $ticket->status->value;
        $ticket->update([
            'script_content' => $scriptText !== '' ? $scriptText : null,
            'script_url' => $scriptUrl !== '' ? $scriptUrl : null,
            'status' => PublicationTicketStatus::ReviewMedsos,
        ]);

        $ticket->logs()->create([
            'user_id' => $user->id,
            'action' => 'submitted_script',
            'from_status' => $from,
            'to_status' => PublicationTicketStatus::ReviewMedsos->value,
            'note' => trim((string) ($validated['note'] ?? '')) ?: 'Skrip diajukan ke Review Medsos.',
        ]);

        $notifications->notifyTicketStageChanged($ticket->load('proker', 'creator'), $user, trim((string) ($validated['note'] ?? '')) ?: null);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Skrip \"{$ticket->title}\" berhasil diajukan ke Medsos.",
        ]);
    }

    public function submitDesign(Request $request, PublicationTicket $ticket, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        abort_unless($ticket->userCanSubmitDesign($user), 403, 'Anda tidak memiliki izin mengunggah tautan desain pada tiket ini.');

        $validated = $request->validate([
            'design_url' => ['required', 'url:http,https', 'max:2048'],
            'design_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'design_url.required' => 'Tautan desain/video (Google Drive, Canva, atau Figma) wajib diisi.',
            'design_url.url' => 'Tautan desain harus diawali dengan http:// atau https://.',
        ]);

        $from = $ticket->status->value;
        $ticket->update([
            'design_url' => trim($validated['design_url']),
            'design_note' => trim((string) ($validated['design_note'] ?? '')) ?: null,
            'status' => PublicationTicketStatus::ReviewMedfo,
        ]);

        $ticket->logs()->create([
            'user_id' => $user->id,
            'action' => 'submitted_design',
            'from_status' => $from,
            'to_status' => PublicationTicketStatus::ReviewMedfo->value,
            'note' => trim((string) ($validated['design_note'] ?? '')) ?: 'Desain dikirim ke Review Medfo.',
        ]);

        $notifications->notifyTicketStageChanged($ticket->load('proker', 'creator'), $user, trim((string) ($validated['design_note'] ?? '')) ?: null);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Desain \"{$ticket->title}\" berhasil dikirim ke antrean Review Medfo.",
        ]);
    }

    public function review(Request $request, PublicationTicket $ticket, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        abort_unless($ticket->userCanReviewCurrentStage($user), 403, 'Anda tidak memiliki wewenang review pada tahap ini.');

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'revise'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $decision = $validated['decision'];
        $note = trim((string) ($validated['note'] ?? ''));

        if ($decision === 'revise' && $note === '') {
            return redirect()->back()->withErrors([
                'publication' => 'Catatan revisi wajib diisi agar panitia tahu bagian yang perlu diperbaiki.',
            ]);
        }

        $result = DB::transaction(function () use ($ticket, $user, $decision, $note): array {
            $locked = PublicationTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            abort_unless($locked->userCanReviewCurrentStage($user), 403, 'Anda tidak memiliki wewenang review pada tahap ini.');

            $fromStatus = $locked->status;

            [$nextStatus, $action, $defaultMsg] = match ($fromStatus) {
                PublicationTicketStatus::ReviewMedsos => $decision === 'approve'
                    ? [PublicationTicketStatus::DesignPdd, 'approved_medsos', 'Skrip di-ACC Medsos, diteruskan ke PDD Proker.']
                    : [PublicationTicketStatus::RevisionScript, 'revised_medsos', 'Medsos meminta revisi skrip.'],
                PublicationTicketStatus::ReviewMedfo => $decision === 'approve'
                    ? [PublicationTicketStatus::ReviewKetupel, 'approved_medfo', 'Desain di-ACC Medfo, siap diajukan Ketua Pelaksana ke BPH Umum.']
                    : [PublicationTicketStatus::RevisionDesign, 'revised_medfo', 'Medfo meminta revisi desain.'],
                PublicationTicketStatus::ReviewBph => $decision === 'approve'
                    ? [PublicationTicketStatus::ReadyToPublish, 'approved_bph', 'ACC final BPH Inti — Konten siap dipublikasikan!']
                    : [PublicationTicketStatus::RevisionDesign, 'revised_bph', 'BPH Inti meminta revisi desain.'],
                default => abort(422, 'Tiket tidak berada pada tahap review.'),
            };

            $locked->update(['status' => $nextStatus]);

            if ($nextStatus === PublicationTicketStatus::RevisionDesign) {
                $locked->reactions()->delete();
            }

            $locked->logs()->create([
                'user_id' => $user->id,
                'action' => $action,
                'from_status' => $fromStatus->value,
                'to_status' => $nextStatus->value,
                'note' => $note !== '' ? $note : $defaultMsg,
            ]);

            return ['ticket' => $locked, 'message' => $defaultMsg];
        });

        $notifications->notifyTicketStageChanged($result['ticket']->load('proker', 'creator'), $user, $note !== '' ? $note : null);

        return redirect()->back()->with([
            'type' => $decision === 'approve' ? 'success' : 'warning',
            'message' => $result['message'],
        ]);
    }

    public function submitToBph(Request $request, PublicationTicket $ticket, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        abort_unless($ticket->userCanSubmitToBph($user), 403, 'Hanya Ketua Pelaksana / BPH Proker yang dapat mengajukan konten ini ke BPH Umum.');

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $note = trim((string) ($validated['note'] ?? ''));

        $locked = DB::transaction(function () use ($ticket, $user, $note): ?PublicationTicket {
            $locked = PublicationTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            if ($locked->status === PublicationTicketStatus::ReviewBph) {
                return null;
            }
            abort_unless($locked->userCanSubmitToBph($user), 403, 'Hanya Ketua Pelaksana / BPH Proker yang dapat mengajukan konten ini ke BPH Umum.');

            $from = $locked->status->value;
            $locked->update([
                'status' => PublicationTicketStatus::ReviewBph,
            ]);

            $locked->logs()->create([
                'user_id' => $user->id,
                'action' => 'submitted_to_bph',
                'from_status' => $from,
                'to_status' => PublicationTicketStatus::ReviewBph->value,
                'note' => $note !== '' ? $note : 'Diajukan oleh Ketua Pelaksana untuk dikonsulkan ke BPH Umum & ACC BPH Inti.',
            ]);

            return $locked;
        });

        if ($locked !== null) {
            $notifications->notifyTicketStageChanged($locked->load('proker', 'creator'), $user, $note !== '' ? $note : null);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Konten \"{$ticket->title}\" berhasil diajukan ke BPH (Feedback BPH Umum & ACC BPH Inti).",
        ]);
    }

    public function rollbackApproval(Request $request, PublicationTicket $ticket, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        abort_unless($ticket->userCanRollbackApproval($user), 403, 'Hanya BPH Inti yang dapat menarik kembali (rollback) ACC final.');

        $validated = $request->validate([
            'target' => ['required', Rule::in([
                PublicationTicketStatus::ReviewBph->value,
                PublicationTicketStatus::RevisionDesign->value,
            ])],
            'note' => ['required', 'string', 'max:1000'],
        ], [
            'note.required' => 'Alasan rollback wajib diisi agar tim mengetahui bagian yang perlu dicek ulang.',
        ]);

        $targetStatus = PublicationTicketStatus::from($validated['target']);
        $note = trim($validated['note']);

        $locked = DB::transaction(function () use ($ticket, $user, $targetStatus, $note): PublicationTicket {
            $locked = PublicationTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            abort_unless($locked->userCanRollbackApproval($user), 403, 'Hanya BPH Inti yang dapat menarik kembali (rollback) ACC final.');

            $from = $locked->status->value;
            $locked->update(['status' => $targetStatus]);
            $locked->reactions()->delete();

            $locked->logs()->create([
                'user_id' => $user->id,
                'action' => 'rollback_bph',
                'from_status' => $from,
                'to_status' => $targetStatus->value,
                'note' => $note,
            ]);

            return $locked;
        });

        $notifications->notifyTicketStageChanged($locked->load('proker', 'creator'), $user, $note);

        $targetMsg = $targetStatus === PublicationTicketStatus::RevisionDesign
            ? "ACC \"{$ticket->title}\" di-rollback dan dikembalikan ke Revisi Desain PDD."
            : "ACC \"{$ticket->title}\" di-rollback kembali ke tahap Review BPH.";

        return redirect()->back()->with([
            'type' => 'warning',
            'message' => $targetMsg,
        ]);
    }

    public function toggleReaction(Request $request, PublicationTicket $ticket): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $ticket->userCanReactAman($user),
            403,
            'Hanya BPH Umum atau BPH Inti yang dapat memberikan tanda Aman pada tahap Review BPH / Siap Tayang.'
        );

        $existing = PublicationTicketReaction::query()
            ->where('publication_ticket_id', $ticket->id)
            ->where('user_id', $user->id)
            ->where('reaction', PublicationTicketReaction::REACTION_AMAN)
            ->first();

        if ($existing) {
            $existing->delete();
            $reacted = false;
        } else {
            PublicationTicketReaction::query()->create([
                'publication_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'reaction' => PublicationTicketReaction::REACTION_AMAN,
            ]);
            $reacted = true;
        }

        if ($request->expectsJson()) {
            $names = $ticket->reactions()
                ->where('reaction', PublicationTicketReaction::REACTION_AMAN)
                ->with('user:id,name')
                ->get()
                ->map(fn (PublicationTicketReaction $r): string => $r->user?->name ?? 'BPH')
                ->values()
                ->all();

            return response()->json([
                'reacted' => $reacted,
                'count' => count($names),
                'users' => $names,
            ]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $reacted
                ? "Anda menandai \"{$ticket->title}\" sudah Aman."
                : "Tanda Aman pada \"{$ticket->title}\" dibatalkan.",
        ]);
    }

    public function publish(Request $request, PublicationTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless($ticket->userCanMarkPublished($user), 403, 'Anda tidak memiliki izin menandai konten sudah tayang.');

        $validated = $request->validate([
            'published_url' => ['nullable', 'url:http,https', 'max:2048'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($ticket, $user, $validated): void {
            $locked = PublicationTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            abort_unless($locked->userCanMarkPublished($user), 403, 'Anda tidak memiliki izin menandai konten sudah tayang.');
            if ($locked->status === PublicationTicketStatus::Published) {
                return;
            }

            $from = $locked->status->value;
            $locked->update([
                'status' => PublicationTicketStatus::Published,
                'published_url' => trim((string) ($validated['published_url'] ?? '')) ?: null,
                'published_at' => now(),
            ]);

            $locked->logs()->create([
                'user_id' => $user->id,
                'action' => 'published',
                'from_status' => $from,
                'to_status' => PublicationTicketStatus::Published->value,
                'note' => trim((string) ($validated['note'] ?? '')) ?: 'Konten telah dipublikasikan.',
            ]);

            // Two-way sync: update any linked Timeline Share schedule to published
            PublicationSchedule::query()
                ->where('ticket_id', $locked->id)
                ->update(['status' => 'published']);
        });

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Konten \"{$ticket->title}\" ditandai sudah tayang!",
        ]);
    }

    public function comment(Request $request, PublicationTicket $ticket, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->canAccessPublicationTickets(),
            403,
            'Anda tidak memiliki akses ke diskusi Approval Publikasi.'
        );

        $canSeeAll = $user->isAdmin() || $user->isBphUmum() || $user->isPemtek() || $user->isMedsos() || $user->isMedfo();
        if (! $canSeeAll && ! in_array((int) $ticket->proker_id, $this->accessibleProkerIds($user), true)) {
            abort(403, 'Anda hanya dapat berdiskusi pada tiket publikasi proker yang Anda ikuti.');
        }

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1500'],
            'parent_id' => ['nullable', 'integer', 'exists:publication_ticket_logs,id'],
        ]);

        $parent = null;
        if (! empty($validated['parent_id'])) {
            $parent = $ticket->logs()->with('user:id,name')->where('id', (int) $validated['parent_id'])->first();
            if (! $parent) {
                return redirect()->back()->withErrors([
                    'note' => 'Komentar yang ingin dibalas tidak ditemukan pada tiket ini.',
                ]);
            }
        }

        $log = $ticket->logs()->create([
            'user_id' => $user->id,
            'parent_id' => $parent?->id,
            'action' => 'comment',
            'from_status' => $ticket->status->value,
            'to_status' => $ticket->status->value,
            'note' => trim($validated['note']),
        ]);

        $notifications->notifyTicketCommented(
            $ticket->load('proker', 'creator'),
            $log,
            $user,
            $parent
        );

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $parent ? 'Balasan diskusi berhasil dikirim.' : 'Komentar diskusi berhasil dikirim.',
            'open_discussion' => $ticket->id,
        ]);
    }

    public function destroy(Request $request, PublicationTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        $canDelete = $user->isAdmin()
            || $user->isBphUmum()
            || $user->isBphProker($ticket->proker)
            || ((int) $ticket->created_by === (int) $user->id && $ticket->status === PublicationTicketStatus::DraftScript);

        abort_unless($canDelete, 403, 'Anda tidak dapat menghapus tiket publikasi ini.');

        $ticket->delete();

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Tiket publikasi berhasil dihapus.',
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function accessibleProkerIds(User $user): array
    {
        return $user->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($user)
            ->where(function ($query): void {
                $query->where('level', ProkerMemberLevel::BphProker)
                    ->orWhere(function ($coQuery): void {
                        $coQuery->where('level', ProkerMemberLevel::Co)
                            ->whereHas('prokerDivision', function ($divQuery): void {
                                $divQuery->where(function ($sub): void {
                                    foreach (['humas', 'hubungan', 'pdd', 'publikasi', 'dekorasi', 'dokumentasi', 'media'] as $keyword) {
                                        $sub->orWhereRaw('LOWER(slug) LIKE ?', ["%{$keyword}%"])
                                            ->orWhereRaw('LOWER(name) LIKE ?', ["%{$keyword}%"]);
                                    }
                                });
                            });
                    });
            })
            ->pluck('proker_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
