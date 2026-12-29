<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        Period::ensureCurrentYearExists();
        User::deactivateExpiredPengurus();

        $periods = Period::query()
            ->withCount(['assignments', 'prokers'])
            ->withExists('plottingWindow')
            ->orderByDesc('is_active')
            ->orderByDesc('slug')
            ->paginate(15);

        $currentYear = (int) now()->year;
        $nextYear = Period::nextPreparableYear();
        $hasNextYearPeriod = Period::hasNextYearPeriod();

        return view('dashboard.admin.periods.index', compact(
            'periods',
            'currentYear',
            'nextYear',
            'hasNextYearPeriod',
        ));
    }

    public function store(): RedirectResponse
    {
        Period::ensureCurrentYearExists();

        $nextYear = Period::nextPreparableYear();
        $nextLabel = "{$nextYear} / ".($nextYear + 1);

        if (Period::hasNextYearPeriod()) {
            return redirect()->route('dashboard.admin.periods.index')->with([
                'type' => 'info',
                'message' => "Periode {$nextLabel} sudah disiapkan.",
            ]);
        }

        $period = Period::ensureForYear($nextYear, activateIfNone: false);

        return redirect()->route('dashboard.admin.periods.index')->with([
            'type' => 'success',
            'message' => "Periode {$period->name} berhasil disiapkan sebagai arsip.",
        ]);
    }

    public function edit(Period $period): View
    {
        return view('dashboard.admin.periods.form', compact('period'));
    }

    public function update(Request $request, Period $period): RedirectResponse
    {
        $validated = $request->validate([
            'cabinet_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request, $period): void {
            $canActivate = (bool) $request->user()?->canManageCriticalSystem();
            $activate = $canActivate && $request->boolean('is_active');
            $isActive = $period->is_active || $activate;

            if ($activate && ! $period->is_active) {
                Period::query()->where('id', '!=', $period->id)->update(['is_active' => false]);
            }

            $period->update([
                'cabinet_name' => $validated['cabinet_name'] ?? null,
                'is_active' => $isActive,
            ]);

            if ($activate && $isActive) {
                User::deactivateExpiredPengurus($period);
            }
        });

        return redirect()->route('dashboard.admin.periods.index')->with([
            'type' => 'success',
            'message' => 'Nama kabinet periode berhasil diperbarui.',
        ]);
    }

    public function activate(Period $period): RedirectResponse
    {
        $deactivatedCount = 0;

        DB::transaction(function () use ($period, &$deactivatedCount): void {
            Period::query()->update(['is_active' => false]);
            $period->update(['is_active' => true]);
            $deactivatedCount = User::deactivateExpiredPengurus($period);
        });

        ActivityLogger::record(
            'period.activate',
            "Mengaktifkan periode {$period->name} ({$deactivatedCount} pengurus >3 periode dinonaktifkan).",
            $period,
            ['deactivated_count' => $deactivatedCount]
        );

        $suffix = $deactivatedCount > 0
            ? " {$deactivatedCount} pengurus yang sudah melewati batas 3 periode otomatis dinonaktifkan."
            : '';

        return redirect()->route('dashboard.admin.periods.index')->with([
            'type' => 'success',
            'message' => "Periode {$period->name} dijadikan periode aktif.{$suffix}",
        ]);
    }

    public function destroy(Request $request, Period $period): RedirectResponse
    {
        if (! $period->canBeDeleted($request->user())) {
            return redirect()->route('dashboard.admin.periods.index')->with([
                'type' => 'error',
                'message' => 'Hanya Super Admin / PEMTEK yang dapat menghapus periode aktif, periode tahun berjalan, atau periode yang sudah memiliki data.',
            ]);
        }

        $wasActive = $period->is_active;
        $periodName = $period->name;

        DB::transaction(function () use ($period, $wasActive): void {
            $period->delete();

            if ($wasActive) {
                $fallback = Period::query()->orderByDesc('slug')->first();
                if ($fallback) {
                    $fallback->update(['is_active' => true]);
                }
            }
        });

        ActivityLogger::record('period.delete', "Menghapus periode {$periodName}.", $period);

        return redirect()->route('dashboard.admin.periods.index')->with([
            'type' => 'success',
            'message' => 'Periode berhasil dihapus.',
        ]);
    }
}
