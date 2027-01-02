<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\EmailStatus;
use App\Enums\VotingMode;
use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Services\ActivityLogger;
use App\Services\ElectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function __construct(
        private readonly ElectionService $electionService
    ) {}

    public function index(Request $request): View
    {
        $canViewResults = (bool) $request->user()?->canViewPemiluResults();
        $counts = $canViewResults ? ['candidates', 'voters', 'ballots'] : ['candidates', 'voters'];

        $elections = Election::query()
            ->withCount($counts)
            ->orderByDesc('is_active')
            ->orderByDesc('year')
            ->paginate(10);

        return view('dashboard.admin.elections.index', compact('elections'));
    }

    public function create(): View
    {
        return view('dashboard.admin.elections.form', ['election' => new Election]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100', 'unique:elections,year'],
            'theme' => ['required', 'string', 'max:255'],
            'campaign_start_at' => ['required', 'date'],
            'voting_start_at' => ['required', 'date', 'after_or_equal:campaign_start_at'],
            'voting_end_at' => ['required', 'date', 'after:voting_start_at'],
            'announcement_at' => ['nullable', 'date', 'after_or_equal:voting_end_at'],
            'announcement_end_at' => ['nullable', 'date', 'after:announcement_at'],
            'is_active' => ['nullable', 'boolean'],
            'show_results_publicly' => ['nullable', 'boolean'],
            'auto_send_online_tokens' => ['nullable', 'boolean'],
            'kiosk_pin' => ['nullable', 'digits_between:6,12'],
        ]);

        $election = DB::transaction(function () use ($validated, $request): Election {
            $isActive = $request->boolean('is_active');
            if ($isActive) {
                Election::query()->update(['is_active' => false]);
            }

            return Election::query()->create([
                'year' => (int) $validated['year'],
                'theme' => trim($validated['theme']),
                'campaign_start_at' => $validated['campaign_start_at'],
                'voting_start_at' => $validated['voting_start_at'],
                'voting_end_at' => $validated['voting_end_at'],
                'announcement_at' => $validated['announcement_at'] ?? null,
                'announcement_end_at' => $validated['announcement_end_at'] ?? null,
                'is_active' => $isActive,
                'show_results_publicly' => $request->boolean('show_results_publicly'),
                'auto_send_online_tokens' => $request->boolean('auto_send_online_tokens', true),
                'kiosk_pin' => ! empty($validated['kiosk_pin']) ? $validated['kiosk_pin'] : (string) random_int(100000, 999999),
            ]);
        });

        return redirect()->route('dashboard.admin.elections.show', $election)->with([
            'type' => 'success',
            'message' => 'Periode Pemilu berhasil dibuat.',
        ]);
    }

    public function show(Request $request, Election $election): View
    {
        $canViewResults = (bool) $request->user()?->canViewPemiluResults();

        $candidates = $canViewResults
            ? $election->candidates()
                ->withCount('ballots')
                ->orderBy('nomor_urut')
                ->get()
            : collect();

        $totalBallots = $canViewResults ? $candidates->sum('ballots_count') : 0;
        $voterStats = [
            'total' => $election->voters()->count(),
            'online' => $election->voters()->where('voting_mode', VotingMode::Online)->count(),
            'offline' => $election->voters()->where('voting_mode', VotingMode::Offline)->count(),
            'voted' => $election->voters()->where('has_voted', true)->count(),
            'voted_online' => $election->voters()
                ->where('has_voted', true)
                ->where(fn ($q) => $q->whereNull('vote_channel')->orWhere('vote_channel', '!=', 'kiosk'))
                ->count(),
            'voted_kiosk' => $election->voters()->where('has_voted', true)->where('vote_channel', 'kiosk')->count(),
            'pending_email' => $election->voters()->where('voting_mode', VotingMode::Online)->where('email_status', EmailStatus::Pending)->count(),
            'sent_email' => $election->voters()->where('email_status', EmailStatus::Sent)->count(),
            'failed_email' => $election->voters()->where('voting_mode', VotingMode::Online)->where('email_status', EmailStatus::Failed)->count(),
        ];

        $phase = $this->electionService->getPhase($election);
        $announcementState = $phase === 'ended'
            ? $this->electionService->getAnnouncementState($election)
            : null;
        $participationPct = $voterStats['total'] > 0
            ? round(($voterStats['voted'] / $voterStats['total']) * 100, 1)
            : 0;

        return view('dashboard.admin.elections.show', compact(
            'election',
            'candidates',
            'totalBallots',
            'voterStats',
            'phase',
            'announcementState',
            'participationPct',
            'canViewResults'
        ));
    }

    public function edit(Election $election): View
    {
        return view('dashboard.admin.elections.form', compact('election'));
    }

    public function settings(Election $election): View
    {
        return view('dashboard.admin.elections.settings', compact('election'));
    }

    public function update(Request $request, Election $election): RedirectResponse
    {
        $this->persistElectionUpdate($request, $election);

        return redirect()->route('dashboard.admin.elections.show', $election)->with([
            'type' => 'success',
            'message' => 'Data Pemilu berhasil diperbarui.',
        ]);
    }

    public function updateSettings(Request $request, Election $election): RedirectResponse
    {
        $this->persistElectionUpdate($request, $election);

        return redirect()->route('dashboard.admin.elections.settings.edit', $election)->with([
            'type' => 'success',
            'message' => 'Pengaturan Vote & Jadwal Pemilu berhasil disimpan.',
        ]);
    }

    private function persistElectionUpdate(Request $request, Election $election): void
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100', 'unique:elections,year,'.$election->id],
            'theme' => ['required', 'string', 'max:255'],
            'campaign_start_at' => ['required', 'date'],
            'voting_start_at' => ['required', 'date', 'after_or_equal:campaign_start_at'],
            'voting_end_at' => ['required', 'date', 'after:voting_start_at'],
            'announcement_at' => ['nullable', 'date', 'after_or_equal:voting_end_at'],
            'announcement_end_at' => ['nullable', 'date', 'after:announcement_at'],
            'is_active' => ['nullable', 'boolean'],
            'show_results_publicly' => ['nullable', 'boolean'],
            'auto_send_online_tokens' => ['nullable', 'boolean'],
            'kiosk_pin' => ['nullable', 'digits_between:6,12'],
        ]);

        $hasFullAccess = (bool) $request->user()?->canManagePemiluFull();

        DB::transaction(function () use ($validated, $request, $election, $hasFullAccess): void {
            $isActive = $hasFullAccess ? $request->boolean('is_active') : (bool) $election->is_active;
            $showResultsPublicly = $hasFullAccess
                ? $request->boolean('show_results_publicly')
                : (bool) $election->show_results_publicly;

            if ($hasFullAccess && $isActive) {
                Election::query()->where('id', '!=', $election->id)->update(['is_active' => false]);
            }

            $payload = [
                'is_active' => $isActive,
                'show_results_publicly' => $showResultsPublicly,
                'auto_send_online_tokens' => $request->boolean('auto_send_online_tokens'),
            ];

            if ($hasFullAccess) {
                $payload['year'] = (int) $validated['year'];
                $payload['theme'] = trim($validated['theme']);
                $payload['campaign_start_at'] = $validated['campaign_start_at'];
                $payload['voting_start_at'] = $validated['voting_start_at'];
                $payload['voting_end_at'] = $validated['voting_end_at'];
                $payload['announcement_at'] = $validated['announcement_at'] ?? null;
                $payload['announcement_end_at'] = $validated['announcement_end_at'] ?? null;
                $payload['kiosk_pin'] = ! empty($validated['kiosk_pin'])
                    ? $validated['kiosk_pin']
                    : ($election->kiosk_pin ?: (string) random_int(100000, 999999));
            }

            $election->update($payload);
        });
    }

    public function activate(Election $election): RedirectResponse
    {
        DB::transaction(function () use ($election): void {
            Election::query()->where('id', '!=', $election->id)->update(['is_active' => false]);
            $election->update(['is_active' => true]);
        });

        ActivityLogger::record('election.activate', "Mengaktifkan Pemilu tahun {$election->year}.", $election);

        return redirect()->route('dashboard.admin.elections.index')->with([
            'type' => 'success',
            'message' => "Pemilu {$election->year} diaktifkan.",
        ]);
    }

    public function toggleResults(Election $election): RedirectResponse
    {
        $election->update([
            'show_results_publicly' => ! $election->show_results_publicly,
        ]);

        ActivityLogger::record(
            'election.toggle_results',
            ($election->show_results_publicly ? 'Menampilkan' : 'Menyembunyikan')." rincian suara publik Pemilu {$election->year}.",
            $election,
            ['show_results_publicly' => (bool) $election->show_results_publicly]
        );

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $election->show_results_publicly
                ? 'Rincian perolehan suara akan ikut ditampilkan saat masa pengumuman pemenang.'
                : 'Rincian perolehan suara disembunyikan (hanya menampilkan pemenang saat pengumuman).',
        ]);
    }

    public function destroy(Election $election): RedirectResponse
    {
        $year = $election->year;
        $election->delete();

        ActivityLogger::record('election.delete', "Menghapus data Pemilu tahun {$year}.", $election);

        return redirect()->route('dashboard.admin.elections.index')->with([
            'type' => 'success',
            'message' => 'Data Pemilu berhasil dihapus.',
        ]);
    }
}
