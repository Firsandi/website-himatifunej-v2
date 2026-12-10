<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\DivisionPosition;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        User::deactivateExpiredPengurus();

        $search = trim((string) $request->query('q', ''));
        $periodId = $request->query('period_id');
        $periods = Period::query()->orderByDesc('slug')->get();

        $users = User::query()
            ->with(['periodAssignments.period', 'periodAssignments.division'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($periodId, fn ($q) => $q->whereHas('periodAssignments', fn ($p) => $p->where('period_id', (int) $periodId)))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.admin.users.index', compact('users', 'periods', 'search', 'periodId'));
    }

    public function create(): View
    {
        return view('dashboard.admin.users.form', [
            'user' => new User(['is_active' => true, 'role' => UserRole::Pengurus]),
            'periods' => Period::query()->orderByDesc('slug')->get(),
            'divisions' => Division::query()->orderBy('sort_order')->get(),
            'positions' => DivisionPosition::cases(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:32', 'unique:users,nim'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,pengurus'],
            'phone' => ['nullable', 'string', 'max:32'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'linkedin' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'profile_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:15360'],
            'period_id' => ['nullable', 'exists:periods,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:64'],
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('users/photos', 'public')
            : null;

        $videoPath = $request->hasFile('profile_video')
            ? $request->file('profile_video')->store('users/videos', 'public')
            : null;

        $user = User::query()->create([
            'name' => $validated['name'],
            'nim' => $validated['nim'] ?: null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => UserRole::from($validated['role']),
            'phone' => $validated['phone'] ?? null,
            'instagram' => $validated['instagram'] ?? null,
            'linkedin' => $validated['linkedin'] ?? null,
            'photo' => $photoPath,
            'profile_video' => $videoPath,
            'is_active' => $request->boolean('is_active', true),
        ]);

        if (! empty($validated['period_id'])) {
            $position = DivisionPosition::tryFrom((string) ($validated['position'] ?? '')) ?? DivisionPosition::Anggota;
            PeriodUser::query()->updateOrCreate(
                ['period_id' => (int) $validated['period_id'], 'user_id' => $user->id],
                [
                    'division_id' => $validated['division_id'] ?? null,
                    'position' => $position,
                    'sort_order' => $position->priority(),
                ]
            );
        }

        return redirect()->route('dashboard.admin.users.index')->with([
            'type' => 'success',
            'message' => 'Data anggota berhasil ditambahkan.',
        ]);
    }

    public function edit(User $user): View
    {
        $user->load('periodAssignments.period', 'periodAssignments.division');

        return view('dashboard.admin.users.form', [
            'user' => $user,
            'periods' => Period::query()->orderByDesc('slug')->get(),
            'divisions' => Division::query()->orderBy('sort_order')->get(),
            'positions' => DivisionPosition::cases(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:32', 'unique:users,nim,'.$user->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:admin,pengurus'],
            'phone' => ['nullable', 'string', 'max:32'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'linkedin' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'profile_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:15360'],
            'period_id' => ['nullable', 'exists:periods,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:64'],
        ]);

        $photoPath = $user->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('users/photos', 'public');
        }

        $videoPath = $user->profile_video;
        if ($request->boolean('remove_profile_video') && $videoPath) {
            Storage::disk('public')->delete($videoPath);
            $videoPath = null;
        }
        if ($request->hasFile('profile_video')) {
            if ($videoPath) {
                Storage::disk('public')->delete($videoPath);
            }
            $videoPath = $request->file('profile_video')->store('users/videos', 'public');
        }

        $data = [
            'name' => $validated['name'],
            'nim' => $validated['nim'] ?: null,
            'email' => $validated['email'],
            'role' => UserRole::from($validated['role']),
            'phone' => $validated['phone'] ?? null,
            'instagram' => $validated['instagram'] ?? null,
            'linkedin' => $validated['linkedin'] ?? null,
            'photo' => $photoPath,
            'profile_video' => $videoPath,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        if (! empty($validated['period_id'])) {
            $position = DivisionPosition::tryFrom((string) ($validated['position'] ?? '')) ?? DivisionPosition::Anggota;
            PeriodUser::query()->updateOrCreate(
                ['period_id' => (int) $validated['period_id'], 'user_id' => $user->id],
                [
                    'division_id' => $validated['division_id'] ?? null,
                    'position' => $position,
                    'sort_order' => $position->priority(),
                ]
            );
        }

        return redirect()->route('dashboard.admin.users.edit', $user)->with([
            'type' => 'success',
            'message' => 'Data anggota berhasil diperbarui.',
        ]);
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Status akun berhasil diperbarui.',
        ]);
    }

    public function transferForm(Request $request): View
    {
        $periods = Period::query()->orderByDesc('slug')->get();

        $targetPeriod = $request->filled('target_period_id')
            ? $periods->firstWhere('id', (int) $request->query('target_period_id'))
            : ($periods->firstWhere('is_active', true) ?? $periods->first());

        $sourcePeriod = $request->filled('source_period_id')
            ? $periods->firstWhere('id', (int) $request->query('source_period_id'))
            : $periods->first(fn (Period $p): bool => $targetPeriod && $p->id !== $targetPeriod->id);

        $alreadyInTargetIds = $targetPeriod
            ? PeriodUser::query()->where('period_id', $targetPeriod->id)->pluck('user_id')->all()
            : [];

        $sourceAssignments = $sourcePeriod
            ? PeriodUser::query()
                ->with(['user', 'division'])
                ->where('period_id', $sourcePeriod->id)
                ->whereHas('user', fn ($q) => $q->where('role', UserRole::Pengurus))
                ->get()
                ->sortBy(fn (PeriodUser $a): string => strtolower((string) $a->user?->name))
                ->values()
                ->map(function (PeriodUser $assignment) use ($targetPeriod, $alreadyInTargetIds): array {
                    $user = $assignment->user;
                    $isExpired = $targetPeriod ? $user->hasExceededMaxPeriods($targetPeriod) : false;
                    $alreadyTransferred = in_array($assignment->user_id, $alreadyInTargetIds, true);
                    $isDemisioner = $assignment->position === DivisionPosition::Demisioner;

                    return [
                        'assignment' => $assignment,
                        'user' => $user,
                        'is_expired' => $isExpired,
                        'already_transferred' => $alreadyTransferred,
                        'is_demisioner' => $isDemisioner,
                        'eligible' => ! $isExpired && ! $alreadyTransferred && ! $isDemisioner,
                    ];
                })
            : collect();

        $divisions = Division::query()->orderBy('sort_order')->get();
        $positions = DivisionPosition::cases();

        return view('dashboard.admin.users.transfer', compact(
            'periods',
            'sourcePeriod',
            'targetPeriod',
            'sourceAssignments',
            'divisions',
            'positions',
        ));
    }

    public function transferStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_period_id' => ['required', 'exists:periods,id'],
            'target_period_id' => ['required', 'exists:periods,id', 'different:source_period_id'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'divisions' => ['nullable', 'array'],
            'divisions.*' => ['nullable', 'exists:divisions,id'],
            'positions' => ['nullable', 'array'],
            'positions.*' => ['nullable', 'string', 'max:64'],
        ], [
            'target_period_id.different' => 'Periode tujuan harus berbeda dengan periode asal.',
        ]);

        $sourcePeriod = Period::query()->findOrFail($validated['source_period_id']);
        $targetPeriod = Period::query()->findOrFail($validated['target_period_id']);

        $selectedIds = array_map('intval', $validated['user_ids'] ?? []);

        $allSourceAssignments = PeriodUser::query()
            ->with('user')
            ->where('period_id', $sourcePeriod->id)
            ->whereHas('user', fn ($q) => $q->where('role', UserRole::Pengurus))
            ->get()
            ->keyBy('user_id');

        $alreadyInTargetIds = PeriodUser::query()
            ->where('period_id', $targetPeriod->id)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $transferred = 0;
        $deactivated = 0;
        $skippedExpired = 0;

        DB::transaction(function () use (
            $validated,
            $targetPeriod,
            $selectedIds,
            $allSourceAssignments,
            $alreadyInTargetIds,
            &$transferred,
            &$deactivated,
            &$skippedExpired,
        ): void {
            foreach ($allSourceAssignments as $userId => $source) {
                $user = $source->user;
                if (! $user) {
                    continue;
                }

                $isSelected = in_array((int) $userId, $selectedIds, true);
                $alreadyInTarget = in_array((int) $userId, $alreadyInTargetIds, true);

                if ($isSelected) {
                    if ($user->hasExceededMaxPeriods($targetPeriod)) {
                        $skippedExpired++;
                        if ($user->is_active) {
                            $user->update(['is_active' => false]);
                            $deactivated++;
                        }

                        continue;
                    }

                    $divisionId = $validated['divisions'][$user->id] ?? $source->division_id;
                    $rawPosition = $validated['positions'][$user->id] ?? $source->position?->value;
                    $position = DivisionPosition::tryFrom((string) $rawPosition) ?? DivisionPosition::Anggota;

                    PeriodUser::query()->updateOrCreate(
                        [
                            'period_id' => $targetPeriod->id,
                            'user_id' => $user->id,
                        ],
                        [
                            'division_id' => $divisionId ?: null,
                            'position' => $position,
                            'sort_order' => $position->priority(),
                        ]
                    );

                    if (! $user->is_active) {
                        $user->update(['is_active' => true]);
                    }

                    $transferred++;
                } elseif (! $alreadyInTarget && $user->is_active) {
                    // Pengurus dari periode asal yang tidak dicentang (tidak lanjut) otomatis dinonaktifkan
                    $user->update(['is_active' => false]);
                    $deactivated++;
                }
            }
        });

        $parts = ["{$transferred} pengurus berhasil ditransfer dari {$sourcePeriod->name} ke {$targetPeriod->name}."];
        if ($deactivated > 0) {
            $parts[] = "{$deactivated} pengurus yang tidak lanjut otomatis dinonaktifkan.";
        }
        if ($skippedExpired > 0) {
            $parts[] = "({$skippedExpired} pengurus dilewati karena melewati batas 3 periode.)";
        }

        return redirect()
            ->route('dashboard.admin.users.index', ['period_id' => $targetPeriod->id])
            ->with([
                'type' => 'success',
                'message' => implode(' ', $parts),
            ]);
    }

    public function exportCsv(): StreamedResponse
    {
        $users = User::query()->orderBy('name')->get();

        return response()->streamDownload(function () use ($users): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Nama', 'NIM', 'Email', 'Role', 'Status']);
            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->id,
                    $user->name,
                    $user->nim,
                    $user->email,
                    $user->role?->value,
                    $user->is_active ? 'Aktif' : 'Nonaktif',
                ]);
            }
            fclose($handle);
        }, 'keanggotaan-himatif.csv');
    }
}
