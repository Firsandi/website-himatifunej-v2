<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\IthingsBatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IthingsBatchController extends Controller
{
    public function index(): View
    {
        $batches = IthingsBatch::query()
            ->withCount('orders')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        return view('dashboard.admin.ithings.batches', compact('batches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'close_date' => ['nullable', 'date'],
            'pickup_schedule' => ['nullable', 'string', 'max:255'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $activate = $request->boolean('is_active');

        DB::transaction(function () use ($validated, $activate): void {
            if ($activate) {
                IthingsBatch::query()->update(['is_active' => false]);
            }

            IthingsBatch::query()->create([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
                'close_date' => $validated['close_date'] ?? null,
                'pickup_schedule' => $validated['pickup_schedule'] ?? null,
                'pickup_location' => $validated['pickup_location'] ?? 'Sekretariat HIMATIF UNEJ',
                'notes' => $validated['notes'] ?? null,
                'is_active' => $activate,
            ]);
        });

        return back()->with([
            'type' => 'success',
            'message' => 'Batch PO iThings berhasil ditambahkan.',
        ]);
    }

    public function update(Request $request, IthingsBatch $ithingsBatch): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'close_date' => ['nullable', 'date'],
            'pickup_schedule' => ['nullable', 'string', 'max:255'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $ithingsBatch->update($validated);

        return back()->with([
            'type' => 'success',
            'message' => 'Batch PO iThings berhasil diperbarui.',
        ]);
    }

    public function activate(IthingsBatch $ithingsBatch): RedirectResponse
    {
        DB::transaction(function () use ($ithingsBatch): void {
            IthingsBatch::query()->update(['is_active' => false]);
            $ithingsBatch->update(['is_active' => true]);
        });

        return back()->with([
            'type' => 'success',
            'message' => "Batch \"{$ithingsBatch->name}\" sekarang menjadi batch aktif.",
        ]);
    }

    public function destroy(IthingsBatch $ithingsBatch): RedirectResponse
    {
        if ($ithingsBatch->orders()->exists()) {
            return back()->with([
                'type' => 'error',
                'message' => 'Batch PO tidak dapat dihapus karena masih memiliki pesanan terkait.',
            ]);
        }

        $name = $ithingsBatch->name;
        $ithingsBatch->delete();

        return back()->with([
            'type' => 'success',
            'message' => "Batch \"{$name}\" berhasil dihapus.",
        ]);
    }
}
