<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(): View
    {
        $divisions = Division::query()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20);

        return view('dashboard.admin.divisions.index', compact('divisions'));
    }

    public function create(): View
    {
        $parents = Division::query()->whereNull('parent_id')->orderBy('sort_order')->get();

        return view('dashboard.admin.divisions.form', [
            'division' => new Division,
            'parents' => $parents,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:32'],
            'parent_id' => ['nullable', 'exists:divisions,id'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Division::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug(($validated['short_name'] ?? null) ?: $validated['name']).'-'.Str::lower(Str::random(4)),
            'short_name' => $validated['short_name'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('dashboard.admin.divisions.index')->with([
            'type' => 'success',
            'message' => 'Divisi berhasil ditambahkan.',
        ]);
    }

    public function edit(Division $division): View
    {
        $parents = Division::query()
            ->whereNull('parent_id')
            ->where('id', '!=', $division->id)
            ->orderBy('sort_order')
            ->get();

        return view('dashboard.admin.divisions.form', compact('division', 'parents'));
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:32'],
            'parent_id' => ['nullable', 'exists:divisions,id'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $division->update([
            'name' => $validated['name'],
            'short_name' => $validated['short_name'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('dashboard.admin.divisions.index')->with([
            'type' => 'success',
            'message' => 'Divisi berhasil diperbarui.',
        ]);
    }

    public function destroy(Division $division): RedirectResponse
    {
        $division->delete();

        return redirect()->route('dashboard.admin.divisions.index')->with([
            'type' => 'success',
            'message' => 'Divisi berhasil dihapus.',
        ]);
    }
}
