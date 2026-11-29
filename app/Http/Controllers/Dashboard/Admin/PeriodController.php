<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        $periods = Period::query()
            ->withCount('assignments')
            ->orderByDesc('is_active')
            ->orderByDesc('slug')
            ->paginate(15);

        return view('dashboard.admin.periods.index', compact('periods'));
    }

    public function create(): View
    {
        return view('dashboard.admin.periods.form', ['period' => new Period]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:32', 'unique:periods,slug'],
            'cabinet_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $isActive = $request->boolean('is_active');
            if ($isActive) {
                Period::query()->update(['is_active' => false]);
            }

            Period::query()->create([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'cabinet_name' => $validated['cabinet_name'] ?? null,
                'is_active' => $isActive,
            ]);
        });

        return redirect()->route('dashboard.admin.periods.index')->with([
            'type' => 'success',
            'message' => 'Periode kepengurusan berhasil ditambahkan.',
        ]);
    }

    public function edit(Period $period): View
    {
        return view('dashboard.admin.periods.form', compact('period'));
    }

    public function update(Request $request, Period $period): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:32', 'unique:periods,slug,'.$period->id],
            'cabinet_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request, $period): void {
            $isActive = $request->boolean('is_active');
            if ($isActive) {
                Period::query()->where('id', '!=', $period->id)->update(['is_active' => false]);
            }

            $period->update([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'cabinet_name' => $validated['cabinet_name'] ?? null,
                'is_active' => $isActive,
            ]);
        });

        return redirect()->route('dashboard.admin.periods.index')->with([
            'type' => 'success',
            'message' => 'Periode kepengurusan berhasil diperbarui.',
        ]);
    }

    public function activate(Period $period): RedirectResponse
    {
        DB::transaction(function () use ($period): void {
            Period::query()->update(['is_active' => false]);
            $period->update(['is_active' => true]);
        });

        return redirect()->route('dashboard.admin.periods.index')->with([
            'type' => 'success',
            'message' => "Periode {$period->name} dijadikan periode aktif.",
        ]);
    }

    public function destroy(Period $period): RedirectResponse
    {
        $period->delete();

        return redirect()->route('dashboard.admin.periods.index')->with([
            'type' => 'success',
            'message' => 'Periode berhasil dihapus.',
        ]);
    }
}
