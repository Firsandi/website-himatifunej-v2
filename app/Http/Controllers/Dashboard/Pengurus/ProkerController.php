<?php

namespace App\Http\Controllers\Dashboard\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProkerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $divisionIds = $user->periodAssignments()->pluck('division_id')->filter()->unique();

        $prokers = Proker::query()
            ->with(['division', 'period'])
            ->where(function ($query) use ($user, $divisionIds): void {
                $query->whereHas('prokerUsers', fn ($q) => $q->where('user_id', $user->id))
                    ->when($divisionIds->isNotEmpty(), fn ($q) => $q->orWhereIn('division_id', $divisionIds));
            })
            ->latest('id')
            ->paginate(12);

        return view('dashboard.pengurus.prokers.index', compact('prokers'));
    }

    public function edit(Proker $proker): View
    {
        Gate::authorize('update', $proker);
        $proker->load('prokerUsers.prokerDivision');
        $prokerDivisions = ProkerDivision::query()->orderBy('sort_order')->get();

        return view('dashboard.pengurus.prokers.edit', compact('proker', 'prokerDivisions'));
    }

    public function update(Request $request, Proker $proker): RedirectResponse
    {
        Gate::authorize('update', $proker);

        $validated = $request->validate([
            'description' => ['nullable', 'string'],
            'link_registration' => ['nullable', 'string', 'max:500', 'required_if:is_registration_open,1'],
            'link_instagram' => ['nullable', 'string', 'max:500'],
            'link_contact_person' => ['nullable', 'string', 'max:64'],
        ]);

        $proker->update([
            'description' => $validated['description'] ?? $proker->description,
            'is_registration_open' => $request->boolean('is_registration_open'),
            'link_registration' => $validated['link_registration'] ?? null,
            'link_instagram' => $validated['link_instagram'] ?? null,
            'link_contact_person' => $validated['link_contact_person'] ?? null,
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Program kerja berhasil diperbarui.',
        ]);
    }

    public function storeCommittee(Request $request, Proker $proker): RedirectResponse
    {
        Gate::authorize('update', $proker);

        $validated = $request->validate([
            'proker_division_id' => ['required', 'exists:proker_divisions,id'],
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:32'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $proker->prokerUsers()->create($validated);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Anggota panitia berhasil ditambahkan.',
        ]);
    }

    public function destroyCommittee(Proker $proker, ProkerUser $prokerUser): RedirectResponse
    {
        Gate::authorize('update', $proker);

        if ($prokerUser->proker_id === $proker->id) {
            $prokerUser->delete();
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Anggota panitia berhasil dihapus.',
        ]);
    }
}
