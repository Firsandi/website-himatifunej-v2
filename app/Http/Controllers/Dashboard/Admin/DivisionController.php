<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Proker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            'parent_id' => ['nullable', 'exists:divisions,id', Rule::notIn([$division->id])],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['parent_id']) && $this->wouldCreateCycle($division, (int) $validated['parent_id'])) {
            return redirect()->back()->withInput()->withErrors([
                'parent_id' => 'Relasi divisi induk tidak boleh membentuk siklus.',
            ]);
        }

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
        if ($this->isCoreSystemDivision($division)) {
            return redirect()->route('dashboard.admin.divisions.index')->with([
                'type' => 'error',
                'message' => 'Divisi inti sistem tidak dapat dihapus.',
            ]);
        }

        $inUse = $division->periodAssignments()->exists()
            || $division->children()->exists()
            || Proker::query()->where('division_id', $division->id)->exists();

        if ($inUse) {
            return redirect()->route('dashboard.admin.divisions.index')->with([
                'type' => 'error',
                'message' => 'Divisi tidak dapat dihapus karena masih memiliki subdivisi, pengurus, atau program kerja terkait.',
            ]);
        }

        $division->delete();

        return redirect()->route('dashboard.admin.divisions.index')->with([
            'type' => 'success',
            'message' => 'Divisi berhasil dihapus.',
        ]);
    }

    private function wouldCreateCycle(Division $division, int $candidateParentId): bool
    {
        $visited = [(int) $division->id];
        $currentId = $candidateParentId;

        while ($currentId > 0) {
            if (in_array($currentId, $visited, true)) {
                return true;
            }
            $visited[] = $currentId;
            $parentId = Division::query()->whereKey($currentId)->value('parent_id');
            $currentId = $parentId ? (int) $parentId : 0;
        }

        return false;
    }

    private function isCoreSystemDivision(Division $division): bool
    {
        if ($division->isBphDivision()) {
            return true;
        }

        $slug = strtolower((string) $division->slug);
        $short = strtoupper((string) $division->short_name);

        return in_array($slug, ['pengembangan-teknologi', 'media-teknologi', 'media-informasi', 'media-sosial'], true)
            || in_array($short, ['PEMTEK', 'MEDIATEK', 'MEDFO', 'MEDSOS'], true);
    }
}
