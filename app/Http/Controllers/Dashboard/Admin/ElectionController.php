<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\EmailStatus;
use App\Http\Controllers\Controller;
use App\Models\Election;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function index(): View
    {
        $elections = Election::query()
            ->withCount(['candidates', 'voters', 'ballots'])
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
            'theme' => ['nullable', 'string', 'max:255'],
            'campaign_start_at' => ['required', 'date'],
            'voting_start_at' => ['required', 'date', 'after_or_equal:campaign_start_at'],
            'voting_end_at' => ['required', 'date', 'after:voting_start_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $election = DB::transaction(function () use ($validated, $request): Election {
            $isActive = $request->boolean('is_active');
            if ($isActive) {
                Election::query()->update(['is_active' => false]);
            }

            return Election::query()->create([
                'year' => (int) $validated['year'],
                'theme' => $validated['theme'] ?? null,
                'campaign_start_at' => $validated['campaign_start_at'],
                'voting_start_at' => $validated['voting_start_at'],
                'voting_end_at' => $validated['voting_end_at'],
                'is_active' => $isActive,
            ]);
        });

        return redirect()->route('dashboard.admin.elections.show', $election)->with([
            'type' => 'success',
            'message' => 'Periode Pemilu berhasil dibuat.',
        ]);
    }

    public function show(Election $election): View
    {
        $candidates = $election->candidates()
            ->withCount('ballots')
            ->orderBy('nomor_urut')
            ->get();

        $totalBallots = $candidates->sum('ballots_count');
        $voterStats = [
            'total' => $election->voters()->count(),
            'voted' => $election->voters()->where('has_voted', true)->count(),
            'pending_email' => $election->voters()->where('email_status', EmailStatus::Pending)->count(),
            'sent_email' => $election->voters()->where('email_status', EmailStatus::Sent)->count(),
            'failed_email' => $election->voters()->where('email_status', EmailStatus::Failed)->count(),
        ];

        return view('dashboard.admin.elections.show', compact('election', 'candidates', 'totalBallots', 'voterStats'));
    }

    public function edit(Election $election): View
    {
        return view('dashboard.admin.elections.form', compact('election'));
    }

    public function update(Request $request, Election $election): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100', 'unique:elections,year,'.$election->id],
            'theme' => ['nullable', 'string', 'max:255'],
            'campaign_start_at' => ['required', 'date'],
            'voting_start_at' => ['required', 'date', 'after_or_equal:campaign_start_at'],
            'voting_end_at' => ['required', 'date', 'after:voting_start_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request, $election): void {
            $isActive = $request->boolean('is_active');
            if ($isActive) {
                Election::query()->where('id', '!=', $election->id)->update(['is_active' => false]);
            }

            $election->update([
                'year' => (int) $validated['year'],
                'theme' => $validated['theme'] ?? null,
                'campaign_start_at' => $validated['campaign_start_at'],
                'voting_start_at' => $validated['voting_start_at'],
                'voting_end_at' => $validated['voting_end_at'],
                'is_active' => $isActive,
            ]);
        });

        return redirect()->route('dashboard.admin.elections.show', $election)->with([
            'type' => 'success',
            'message' => 'Data Pemilu berhasil diperbarui.',
        ]);
    }

    public function activate(Election $election): RedirectResponse
    {
        DB::transaction(function () use ($election): void {
            Election::query()->where('id', '!=', $election->id)->update(['is_active' => false]);
            $election->update(['is_active' => true]);
        });

        return redirect()->route('dashboard.admin.elections.index')->with([
            'type' => 'success',
            'message' => "Pemilu {$election->year} diaktifkan.",
        ]);
    }

    public function destroy(Election $election): RedirectResponse
    {
        $election->delete();

        return redirect()->route('dashboard.admin.elections.index')->with([
            'type' => 'success',
            'message' => 'Data Pemilu berhasil dihapus.',
        ]);
    }
}
