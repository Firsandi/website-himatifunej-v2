<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Meeting;
use App\Models\Proker;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MeetingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = (string) $request->query('tab', 'upcoming');

        $allMeetings = Meeting::query()
            ->with(['division:id,name', 'proker:id,name,status', 'creator:id,name'])
            ->when(
                $tab === 'past',
                fn ($q) => $q->where('scheduled_at', '<', now()->subHours(2))->orderByDesc('scheduled_at'),
                fn ($q) => $q->upcoming()
            )
            ->get()
            ->filter(fn (Meeting $m): bool => $m->isVisibleTo($user))
            ->values();

        $canCreateOrgMeeting = $user->isAdmin() || $user->isBphUmum() || $user->isPemtek();
        $myBphProkerIds = $user->managedBphProkerIds();
        $canCreateAnyMeeting = $canCreateOrgMeeting || $myBphProkerIds !== [];

        $divisions = Division::query()->orderBy('sort_order')->get(['id', 'name']);
        $prokers = Proker::query()
            ->active()
            ->when(! $canCreateOrgMeeting, fn ($q) => $q->whereIn('id', $myBphProkerIds))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('dashboard.meetings.index', compact(
            'allMeetings',
            'tab',
            'canCreateOrgMeeting',
            'canCreateAnyMeeting',
            'divisions',
            'prokers'
        ));
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        $canCreateOrg = $user->isAdmin() || $user->isBphUmum() || $user->isPemtek();
        $myBphProkerIds = $user->managedBphProkerIds();

        $allowedScopes = $canCreateOrg
            ? array_keys(Meeting::SCOPES)
            : ($myBphProkerIds !== [] ? ['proker'] : []);

        abort_if($allowedScopes === [], 403, 'Anda tidak memiliki izin menjadwalkan rapat.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'scope' => ['required', Rule::in($allowedScopes)],
            'division_id' => ['nullable', 'required_if:scope,division', 'exists:divisions,id'],
            'proker_id' => ['nullable', 'required_if:scope,proker', 'exists:prokers,id'],
            'scheduled_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:scheduled_at'],
            'location_type' => ['required', Rule::in(array_keys(Meeting::LOCATION_TYPES))],
            'location' => ['nullable', 'string', 'max:255'],
            'meeting_url' => ['nullable', 'url:http,https', 'max:2048'],
            'agenda' => ['nullable', 'string', 'max:3000'],
            'notulensi_url' => ['nullable', 'url:http,https', 'max:2048'],
        ]);

        if ($validated['scope'] === 'proker' && ! $canCreateOrg) {
            abort_unless(in_array((int) $validated['proker_id'], $myBphProkerIds, true), 403, 'Anda hanya dapat membuat rapat untuk proker yang Anda pimpin.');
        }

        $cleanTitle = trim($validated['title']);
        $divisionId = $validated['scope'] === 'division' ? (int) $validated['division_id'] : null;
        $prokerId = $validated['scope'] === 'proker' ? (int) $validated['proker_id'] : null;
        $lockKey = 'meeting-store:'.sha1(implode('|', [
            (string) $user->id,
            mb_strtolower($cleanTitle),
            $validated['scope'],
            (string) ($divisionId ?? ''),
            (string) ($prokerId ?? ''),
            (string) $validated['scheduled_at'],
        ]));

        $scheduledAt = Carbon::parse((string) $validated['scheduled_at']);
        $isDuplicate = false;
        $meeting = Cache::lock($lockKey, 5)->block(5, function () use ($validated, $cleanTitle, $divisionId, $prokerId, $scheduledAt, $user, &$isDuplicate): Meeting {
            return DB::transaction(function () use ($validated, $cleanTitle, $divisionId, $prokerId, $scheduledAt, $user, &$isDuplicate): Meeting {
                $existing = Meeting::query()
                    ->where('created_by', $user->id)
                    ->where('title', $cleanTitle)
                    ->where('scope', $validated['scope'])
                    ->where('division_id', $divisionId)
                    ->where('proker_id', $prokerId)
                    ->where('scheduled_at', $scheduledAt)
                    ->where('created_at', '>=', now()->subSeconds(30))
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $isDuplicate = true;

                    return $existing;
                }

                return Meeting::query()->create([
                    'title' => $cleanTitle,
                    'scope' => $validated['scope'],
                    'division_id' => $divisionId,
                    'proker_id' => $prokerId,
                    'created_by' => $user->id,
                    'scheduled_at' => $validated['scheduled_at'],
                    'ends_at' => $validated['ends_at'] ?? null,
                    'location_type' => $validated['location_type'],
                    'location' => trim((string) ($validated['location'] ?? '')) ?: null,
                    'meeting_url' => trim((string) ($validated['meeting_url'] ?? '')) ?: null,
                    'agenda' => trim((string) ($validated['agenda'] ?? '')) ?: null,
                    'notulensi_url' => trim((string) ($validated['notulensi_url'] ?? '')) ?: null,
                ]);
            });
        });

        $notified = $isDuplicate
            ? 0
            : $notifications->notifyMeetingScheduled($meeting->load(['division', 'proker']), $user);

        return redirect()->route('dashboard.meetings.index')->with([
            'type' => 'success',
            'message' => $isDuplicate
                ? "Rapat \"{$meeting->title}\" sudah dijadwalkan."
                : "Rapat \"{$meeting->title}\" berhasil dijadwalkan ({$notified} peserta mendapat notifikasi).",
        ]);
    }

    public function updateNotulensi(Request $request, Meeting $meeting): RedirectResponse
    {
        abort_unless($meeting->canBeManagedBy($request->user()), 403, 'Anda tidak memiliki izin memperbarui notulensi rapat ini.');

        $validated = $request->validate([
            'notulensi_url' => ['nullable', 'url:http,https', 'max:2048'],
        ]);

        $meeting->update([
            'notulensi_url' => trim((string) ($validated['notulensi_url'] ?? '')) ?: null,
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Tautan notulensi rapat berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Meeting $meeting): RedirectResponse
    {
        abort_unless($meeting->canBeManagedBy($request->user()), 403, 'Anda tidak memiliki izin menghapus jadwal rapat ini.');

        $meeting->delete();

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Jadwal rapat berhasil dihapus.',
        ]);
    }
}
