<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\DivisionPosition;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\User;
use App\Services\SimpleXlsxExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        User::deactivateExpiredPengurus();

        $search = trim((string) $request->query('q', ''));
        $periodId = $request->query('period_id');
        $divisionId = $request->filled('division_id') ? (int) $request->query('division_id') : null;
        $rawRole = (string) $request->query('role', 'pengurus');
        $roleFilter = in_array($rawRole, ['pengurus', 'external', 'all'], true) ? $rawRole : 'pengurus';
        $rawStatus = (string) $request->query('status', 'all');
        $statusFilter = in_array($rawStatus, ['all', 'active', 'inactive'], true) ? $rawStatus : 'all';
        $rawView = (string) $request->query('view', 'table');
        $viewMode = in_array($rawView, ['table', 'org'], true) ? $rawView : 'table';

        $periods = Period::query()->orderByDesc('slug')->get();
        $divisions = Division::query()
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')])
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();

        $divisionFilterIds = $this->resolveDivisionFilterIds($divisionId, $divisions);

        $pengurusBase = User::query()
            ->where('role', UserRole::Pengurus)
            ->when($periodId, fn ($q) => $q->whereHas('periodAssignments', fn ($p) => $p->where('period_id', (int) $periodId)));

        $externalBase = User::query()->where('role', UserRole::External);

        $stats = [
            'pengurus_total' => (clone $pengurusBase)->count(),
            'pengurus_active' => (clone $pengurusBase)->where('is_active', true)->count(),
            'pengurus_inactive' => (clone $pengurusBase)->where('is_active', false)->count(),
            'external_total' => (clone $externalBase)->count(),
            'external_active' => (clone $externalBase)->where('is_active', true)->count(),
            'external_inactive' => (clone $externalBase)->where('is_active', false)->count(),
        ];
        $stats['filtered_active'] = match ($roleFilter) {
            'external' => $stats['external_active'],
            'all' => $stats['pengurus_active'] + $stats['external_active'],
            default => $stats['pengurus_active'],
        };
        $stats['filtered_inactive'] = match ($roleFilter) {
            'external' => $stats['external_inactive'],
            'all' => $stats['pengurus_inactive'] + $stats['external_inactive'],
            default => $stats['pengurus_inactive'],
        };
        $stats['filtered_total'] = $stats['filtered_active'] + $stats['filtered_inactive'];

        $pengurusCount = $stats['pengurus_total'];
        $externalCount = $stats['external_total'];

        $users = User::query()
            ->where('role', '!=', UserRole::Admin)
            ->when($roleFilter === 'pengurus', fn ($q) => $q->where('role', UserRole::Pengurus))
            ->when($roleFilter === 'external', fn ($q) => $q->where('role', UserRole::External))
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->with(['periodAssignments.period', 'periodAssignments.division'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($periodId, fn ($q) => $q->whereHas('periodAssignments', fn ($p) => $p->where('period_id', (int) $periodId)))
            ->when($divisionFilterIds !== [], function ($q) use ($divisionFilterIds, $periodId): void {
                $q->whereHas('periodAssignments', function ($p) use ($divisionFilterIds, $periodId): void {
                    $p->whereIn('division_id', $divisionFilterIds)
                        ->when($periodId, fn ($pq) => $pq->where('period_id', (int) $periodId));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $orgPeriod = $periodId
            ? $periods->firstWhere('id', (int) $periodId)
            : ($periods->firstWhere('is_active', true) ?? $periods->first());

        $orgChart = $viewMode === 'org'
            ? $this->buildOrgChart($orgPeriod, $divisions, $statusFilter)
            : null;

        return view('dashboard.admin.users.index', compact(
            'users',
            'periods',
            'divisions',
            'search',
            'periodId',
            'divisionId',
            'roleFilter',
            'statusFilter',
            'viewMode',
            'stats',
            'pengurusCount',
            'externalCount',
            'orgPeriod',
            'orgChart',
        ));
    }

    public function create(): View
    {
        $activePeriod = Period::query()->where('is_active', true)->first()
            ?? Period::query()->orderByDesc('slug')->first();

        return view('dashboard.admin.users.form', [
            'user' => new User(['is_active' => true, 'role' => UserRole::Pengurus]),
            'activePeriod' => $activePeriod,
            'currentAssignment' => null,
            'divisions' => Division::query()->with('parent:id,name')->orderBy('sort_order')->get(),
            'positions' => DivisionPosition::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->input('role') === UserRole::Admin->value) {
            abort(403, 'Akun Admin darurat tidak dapat dibuat melalui antarmuka web.');
        }

        $inputNim = User::normalizeValidNim($request->input('nim')) ?? '';
        $inputEmail = mb_strtolower(trim((string) $request->input('email', '')));
        $externalCandidate = null;

        if ($inputEmail !== '' || $inputNim !== '') {
            $matches = User::query()
                ->where(function ($q) use ($inputEmail, $inputNim): void {
                    $hasClause = false;
                    if ($inputEmail !== '') {
                        $q->whereRaw('LOWER(email) = ?', [$inputEmail]);
                        $hasClause = true;
                    }
                    if ($inputNim !== '') {
                        $method = $hasClause ? 'orWhere' : 'where';
                        $q->{$method}('nim', $inputNim);
                    }
                })
                ->get();

            if ($matches->count() === 1 && $matches->first()->isExternal()) {
                $externalCandidate = $matches->first();
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:32', Rule::unique('users', 'nim')->ignore($externalCandidate?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($externalCandidate?->id)],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()],
            'phone' => ['nullable', 'string', 'max:32'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'linkedin' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'profile_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'extensions:mp4,webm,mov', 'max:15360'],
            'period_id' => ['nullable', 'exists:periods,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:64'],
        ]);

        $actorCanCritical = (bool) $request->user()?->canManageCriticalSystem();
        $resolvedDivision = null;
        $resolvedPosition = null;

        if (! empty($validated['period_id']) && ! empty($validated['division_id'])) {
            $resolvedDivision = Division::query()->find((int) $validated['division_id']);
            $allowed = $resolvedDivision ? $resolvedDivision->allowedPositions() : DivisionPosition::cases();
            $requestedPosition = DivisionPosition::tryFrom((string) ($validated['position'] ?? ''));
            $resolvedPosition = ($requestedPosition && in_array($requestedPosition, $allowed, true))
                ? $requestedPosition
                : $allowed[0];

            if (! $actorCanCritical && $resolvedPosition !== DivisionPosition::Anggota) {
                abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat menetapkan jabatan pimpinan.');
            }

            if (! $actorCanCritical && $this->isPrivilegedDivision($resolvedDivision)) {
                abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat menempatkan anggota ke divisi dengan hak akses khusus.');
            }
        }

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('users/photos', 'public')
            : null;

        $videoPath = $request->hasFile('profile_video')
            ? $request->file('profile_video')->store('users/videos', 'public')
            : null;

        DB::transaction(function () use ($validated, $request, $photoPath, $videoPath, $resolvedDivision, $resolvedPosition, $externalCandidate): void {
            if ($externalCandidate) {
                $externalCandidate->forceFill([
                    'name' => $validated['name'],
                    'nim' => $validated['nim'] ?: null,
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => UserRole::Pengurus,
                    'phone' => $validated['phone'] ?? $externalCandidate->phone,
                    'instagram' => $validated['instagram'] ?? $externalCandidate->instagram,
                    'linkedin' => $validated['linkedin'] ?? $externalCandidate->linkedin,
                    'photo' => $photoPath ?? $externalCandidate->photo,
                    'profile_video' => $videoPath ?? $externalCandidate->profile_video,
                    'is_active' => $request->boolean('is_active', true),
                    'must_change_password' => true,
                    'onboarded_at' => null,
                    'password_set_at' => null,
                    'remember_token' => Str::random(60),
                ])->save();
                $this->purgeUserDatabaseSessions($externalCandidate);
                $user = $externalCandidate;
            } else {
                $user = User::query()->create([
                    'name' => $validated['name'],
                    'nim' => User::normalizeValidNim($validated['nim'] ?? null),
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => UserRole::Pengurus,
                    'phone' => $validated['phone'] ?? null,
                    'instagram' => $validated['instagram'] ?? null,
                    'linkedin' => $validated['linkedin'] ?? null,
                    'photo' => $photoPath,
                    'profile_video' => $videoPath,
                    'is_active' => $request->boolean('is_active', true),
                    'must_change_password' => true,
                ]);
            }

            if (! empty($validated['period_id']) && $resolvedDivision && $resolvedPosition) {
                PeriodUser::query()->updateOrCreate(
                    ['period_id' => (int) $validated['period_id'], 'user_id' => $user->id],
                    [
                        'division_id' => $resolvedDivision->id,
                        'position' => $resolvedPosition,
                        'sort_order' => $resolvedPosition->priority(),
                        'photo' => $photoPath,
                        'profile_video' => $videoPath,
                    ]
                );
            }
        });

        return redirect()->route('dashboard.admin.users.index')->with([
            'type' => 'success',
            'message' => $externalCandidate
                ? 'Akun panitia eksternal berhasil dikonversi menjadi pengurus (wajib onboarding pada login berikutnya).'
                : 'Data anggota berhasil ditambahkan.',
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        abort_if($user->isAdmin(), 403, 'Akun Admin darurat tidak dapat diubah melalui antarmuka web.');
        if (
            ! $request->user()?->canManageCriticalSystem()
            && (int) $request->user()?->id !== (int) $user->id
            && ($user->canManageCriticalSystem() || $user->canManageSystem() || $user->canManagePublication() || $user->isBphUmum())
        ) {
            abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat mengubah akun pimpinan atau pemegang hak akses khusus.');
        }

        $user->load('periodAssignments.period', 'periodAssignments.division');
        $activePeriod = Period::query()->where('is_active', true)->first()
            ?? Period::query()->orderByDesc('slug')->first();
        $currentAssignment = $activePeriod
            ? $user->periodAssignments->firstWhere('period_id', $activePeriod->id)
            : null;

        $periods = Period::query()->orderByDesc('is_active')->orderByDesc('slug')->get();
        $periodAssignments = $user->periodAssignments
            ->sortByDesc(fn (PeriodUser $pa): array => [
                $pa->period?->is_active ? 1 : 0,
                (string) ($pa->period?->slug ?? ''),
            ])
            ->values();

        return view('dashboard.admin.users.form', [
            'user' => $user,
            'activePeriod' => $activePeriod,
            'currentAssignment' => $currentAssignment,
            'periods' => $periods,
            'periodAssignments' => $periodAssignments,
            'divisions' => Division::query()->with('parent:id,name')->orderBy('sort_order')->get(),
            'positions' => DivisionPosition::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Akun Admin darurat tidak dapat diubah melalui antarmuka web.');
        if ($request->input('role') === UserRole::Admin->value) {
            abort(403, 'Akun pengurus tidak dapat dipromosikan menjadi Admin melalui antarmuka web.');
        }

        $actorCanCritical = (bool) $request->user()?->canManageCriticalSystem();
        if (
            ! $actorCanCritical
            && (int) $request->user()?->id !== (int) $user->id
            && ($user->canManageCriticalSystem() || $user->canManageSystem() || $user->canManagePublication() || $user->isBphUmum())
        ) {
            abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat mengubah akun pimpinan atau pemegang hak akses khusus.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:32', 'unique:users,nim,'.$user->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', Password::min(8)->mixedCase()->numbers()],
            'phone' => ['nullable', 'string', 'max:32'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'linkedin' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'profile_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'extensions:mp4,webm,mov', 'max:15360'],
            'period_id' => ['nullable', 'exists:periods,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:64'],
        ]);

        if (
            ! $actorCanCritical
            && (int) $request->user()?->id !== (int) $user->id
            && ! empty($validated['password'])
            && ($user->canManageSystem() || $user->canManagePublication() || $user->isBphUmum())
        ) {
            abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat mengubah password akun dengan hak akses khusus.');
        }

        $division = null;
        $position = null;
        $existingAssignment = null;

        if (! $user->isExternal() && ! empty($validated['period_id']) && ! empty($validated['division_id'])) {
            $division = Division::query()->find((int) $validated['division_id']);
            $allowed = $division ? $division->allowedPositions() : DivisionPosition::cases();
            $requestedPosition = DivisionPosition::tryFrom((string) ($validated['position'] ?? ''));
            $position = ($requestedPosition && in_array($requestedPosition, $allowed, true))
                ? $requestedPosition
                : $allowed[0];

            $existingAssignment = PeriodUser::query()
                ->where('period_id', (int) $validated['period_id'])
                ->where('user_id', $user->id)
                ->first();

            if (! $actorCanCritical && (
                $position !== DivisionPosition::Anggota
                || ($existingAssignment && $existingAssignment->position !== DivisionPosition::Anggota)
            )) {
                abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat mengubah jabatan pimpinan.');
            }

            if (
                ! $actorCanCritical
                && $this->isPrivilegedDivision($division)
                && (int) ($existingAssignment?->division_id ?? 0) !== (int) ($division?->id ?? 0)
            ) {
                abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat memindahkan anggota ke divisi dengan hak akses khusus.');
            }
        }

        $oldUserPhoto = $user->photo;
        $photoPath = $user->photo;
        $uploadedNewPhoto = false;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('users/photos', 'public');
            $uploadedNewPhoto = true;
        }

        $oldUserVideo = $user->profile_video;
        $videoPath = $user->profile_video;
        $removedVideo = false;
        $uploadedNewVideo = false;
        if ($request->boolean('remove_profile_video') && $videoPath) {
            $videoPath = null;
            $removedVideo = true;
        }
        if ($request->hasFile('profile_video')) {
            $videoPath = $request->file('profile_video')->store('users/videos', 'public');
            $uploadedNewVideo = true;
        }

        $resolvedActive = $actorCanCritical
            ? ((int) $request->user()?->id === (int) $user->id ? true : $request->boolean('is_active'))
            : (bool) $user->is_active;

        $data = [
            'name' => $validated['name'],
            'nim' => User::normalizeValidNim($validated['nim'] ?? null),
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'instagram' => $validated['instagram'] ?? null,
            'linkedin' => $validated['linkedin'] ?? null,
            'photo' => $photoPath,
            'profile_video' => $videoPath,
            'is_active' => $resolvedActive,
        ];

        $passwordChanged = ! empty($validated['password']);
        if ($passwordChanged) {
            $data['password'] = Hash::make($validated['password']);
            $data['remember_token'] = Str::random(60);
        }

        if (! $user->isExternal() && ! empty($validated['period_id'])) {
            if (! empty($validated['division_id'])) {
                $user->update($data);

                $assignmentData = [
                    'division_id' => $division?->id,
                    'position' => $position,
                    'sort_order' => $position->priority(),
                ];
                if ($uploadedNewPhoto) {
                    $assignmentData['photo'] = $photoPath;
                } elseif (! $existingAssignment && $photoPath) {
                    $assignmentData['photo'] = $photoPath;
                }
                if ($uploadedNewVideo) {
                    $assignmentData['profile_video'] = $videoPath;
                } elseif ($removedVideo) {
                    $assignmentData['profile_video'] = null;
                } elseif (! $existingAssignment && $videoPath) {
                    $assignmentData['profile_video'] = $videoPath;
                }

                $oldAssignmentPhoto = $existingAssignment?->photo;
                $oldAssignmentVideo = $existingAssignment?->profile_video;

                $savedAssignment = PeriodUser::query()->updateOrCreate(
                    ['period_id' => (int) $validated['period_id'], 'user_id' => $user->id],
                    $assignmentData
                );

                if ($uploadedNewPhoto && $oldAssignmentPhoto && $oldAssignmentPhoto !== $photoPath) {
                    $this->deletePublicMediaIfUnused($oldAssignmentPhoto, ignorePeriodUserId: $savedAssignment->id);
                }
                if (($uploadedNewVideo || $removedVideo) && $oldAssignmentVideo && $oldAssignmentVideo !== $videoPath) {
                    $this->deletePublicMediaIfUnused($oldAssignmentVideo, ignorePeriodUserId: $savedAssignment->id);
                }
            } else {
                $user->update($data);

                if ($actorCanCritical) {
                    $removed = PeriodUser::query()
                        ->where('period_id', (int) $validated['period_id'])
                        ->where('user_id', $user->id)
                        ->first();
                    if ($removed) {
                        $oldPaPhoto = $removed->photo;
                        $oldPaVideo = $removed->profile_video;
                        $removed->delete();
                        $this->deletePublicMediaIfUnused($oldPaPhoto);
                        $this->deletePublicMediaIfUnused($oldPaVideo);
                    }
                }
            }
        } else {
            $user->update($data);
        }

        if ($passwordChanged) {
            $this->purgeUserDatabaseSessions($user, (int) $request->user()?->id === (int) $user->id ? $request->session()->getId() : null);
        }

        // Safely clean up old user-level media only if no historical period still references it
        if ($uploadedNewPhoto && $oldUserPhoto && $oldUserPhoto !== $photoPath) {
            $this->deletePublicMediaIfUnused($oldUserPhoto);
        }
        if (($uploadedNewVideo || $removedVideo) && $oldUserVideo && $oldUserVideo !== $videoPath) {
            $this->deletePublicMediaIfUnused($oldUserVideo);
        }

        return redirect()->route('dashboard.admin.users.edit', $user)->with([
            'type' => 'success',
            'message' => 'Data anggota berhasil diperbarui.',
        ]);
    }

    public function storePeriodAssignment(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->canManageCriticalSystem(), 403);
        abort_if($user->isAdmin(), 403, 'Akun Admin darurat tidak dapat diubah melalui antarmuka web.');
        abort_if($user->isExternal(), 422, 'Akun panitia eksternal tidak memiliki penugasan periode pengurus.');

        $validated = $request->validate([
            'period_id' => ['required', 'integer', 'exists:periods,id'],
            'division_id' => ['required', 'integer', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:64'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'profile_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'extensions:mp4,webm,mov', 'max:15360'],
            'remove_profile_video' => ['nullable', 'boolean'],
        ]);

        $period = Period::query()->findOrFail((int) $validated['period_id']);
        $division = Division::query()->findOrFail((int) $validated['division_id']);
        $allowed = $division->allowedPositions();
        $requestedPosition = DivisionPosition::tryFrom((string) ($validated['position'] ?? ''));
        $position = ($requestedPosition && in_array($requestedPosition, $allowed, true))
            ? $requestedPosition
            : $allowed[0];

        $existing = PeriodUser::query()
            ->where('period_id', $period->id)
            ->where('user_id', $user->id)
            ->first();

        $oldPhoto = $existing?->photo;
        $photoPath = $oldPhoto;
        if ($request->boolean('remove_photo')) {
            $photoPath = null;
        }
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('users/photos/periods', 'public');
        }

        $oldVideo = $existing?->profile_video;
        $videoPath = $oldVideo;
        if ($request->boolean('remove_profile_video')) {
            $videoPath = null;
        }
        if ($request->hasFile('profile_video')) {
            $videoPath = $request->file('profile_video')->store('users/videos/periods', 'public');
        }

        PeriodUser::query()->updateOrCreate(
            ['period_id' => $period->id, 'user_id' => $user->id],
            [
                'division_id' => $division->id,
                'position' => $position,
                'sort_order' => $position->priority(),
                'photo' => $photoPath,
                'profile_video' => $videoPath,
            ]
        );

        // Keep user's default fallback photo/video in sync if editing the active period
        if ($period->is_active) {
            $userUpdates = [];
            if ($request->hasFile('photo') || $request->boolean('remove_photo')) {
                $userUpdates['photo'] = $photoPath;
            }
            if ($request->hasFile('profile_video') || $request->boolean('remove_profile_video')) {
                $userUpdates['profile_video'] = $videoPath;
            }
            if ($userUpdates !== []) {
                $user->update($userUpdates);
            }
        }

        if ($oldPhoto && $oldPhoto !== $photoPath) {
            $this->deletePublicMediaIfUnused($oldPhoto);
        }
        if ($oldVideo && $oldVideo !== $videoPath) {
            $this->deletePublicMediaIfUnused($oldVideo);
        }

        return redirect()->route('dashboard.admin.users.edit', $user)->with([
            'type' => 'success',
            'message' => "Penugasan {$user->name} pada periode {$period->name} berhasil disimpan ({$division->name} - {$position->value}).",
        ]);
    }

    public function destroyPeriodAssignment(User $user, PeriodUser $periodUser): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Akun Admin darurat tidak dapat diubah melalui antarmuka web.');
        abort_if((int) $periodUser->user_id !== (int) $user->id, 404);

        $periodName = $periodUser->period?->name ?? 'periode terkait';
        $oldPhoto = $periodUser->photo;
        $oldVideo = $periodUser->profile_video;
        $periodUser->delete();

        $this->deletePublicMediaIfUnused($oldPhoto);
        $this->deletePublicMediaIfUnused($oldVideo);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "{$user->name} berhasil dihapus dari penugasan {$periodName}.",
        ]);
    }

    private function deletePublicMediaIfUnused(?string $path, ?int $ignorePeriodUserId = null): void
    {
        if (! filled($path)) {
            return;
        }

        $usedInUsers = User::query()
            ->where(function ($q) use ($path): void {
                $q->where('photo', $path)->orWhere('profile_video', $path);
            })
            ->exists();

        if ($usedInUsers) {
            return;
        }

        $usedInPeriods = PeriodUser::query()
            ->when($ignorePeriodUserId, fn ($q) => $q->where('id', '!=', $ignorePeriodUserId))
            ->where(function ($q) use ($path): void {
                $q->where('photo', $path)->orWhere('profile_video', $path);
            })
            ->exists();

        if (! $usedInPeriods) {
            Storage::disk('public')->delete($path);
        }
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Status akun Admin darurat tidak dapat diubah melalui antarmuka web.');
        if ((int) $request->user()?->id === (int) $user->id) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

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

    public function bulkImport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
            'default_division_id' => ['nullable', 'exists:divisions,id'],
            'raw_lines' => ['nullable', 'string', 'max:50000'],
            'csv_file' => ['nullable', 'file', 'extensions:csv,txt', 'max:2048'],
        ]);

        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $rawText = (string) ($validated['raw_lines'] ?? '');
        if ($request->hasFile('csv_file')) {
            $rawText = (string) file_get_contents($request->file('csv_file')->getRealPath());
        }
        $rawText = preg_replace('/^\xEF\xBB\xBF/', '', $rawText) ?? $rawText;

        $lines = preg_split('/\r\n|\r|\n/', trim($rawText)) ?: [];
        if ($lines === [] || (count($lines) === 1 && trim($lines[0]) === '')) {
            return redirect()->back()->withErrors([
                'bulk_import' => 'Tempel daftar anggota atau unggah file CSV terlebih dahulu.',
            ]);
        }

        $period = Period::query()->findOrFail((int) $validated['period_id']);
        $divisions = Division::query()->get();
        $defaultDivisionId = isset($validated['default_division_id']) ? (int) $validated['default_division_id'] : null;

        $created = 0;
        $updated = 0;
        $converted = 0;
        $skipped = 0;

        DB::transaction(function () use ($lines, $period, $divisions, $defaultDivisionId, &$created, &$updated, &$converted, &$skipped): void {
            $headerMap = null;

            foreach ($lines as $idx => $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $delimiter = str_contains($line, "\t") ? "\t" : (str_contains($line, ';') ? ';' : ',');
                $cols = array_map(fn ($v): string => trim((string) $v, " \t\"'"), str_getcsv($line, $delimiter));

                // Detect header row (supports "Nama, NIM, ..." and legacy exported "ID, Nama, NIM, Email, ...")
                if ($idx === 0) {
                    $lowerCols = array_map(fn (string $c): string => mb_strtolower(trim($c)), $cols);
                    $hasHeaderKeyword = collect($lowerCols)->contains(
                        fn (string $c): bool => in_array($c, ['nama', 'name', 'nim', 'email'], true)
                    );

                    if ($hasHeaderKeyword) {
                        $headerMap = [
                            'name' => null,
                            'nim' => null,
                            'email' => null,
                            'division' => null,
                            'position' => null,
                        ];
                        foreach ($lowerCols as $ci => $colLabel) {
                            if ($headerMap['name'] === null && (str_contains($colLabel, 'nama') || str_contains($colLabel, 'name'))) {
                                $headerMap['name'] = $ci;
                            } elseif ($headerMap['nim'] === null && str_contains($colLabel, 'nim')) {
                                $headerMap['nim'] = $ci;
                            } elseif ($headerMap['email'] === null && str_contains($colLabel, 'email')) {
                                $headerMap['email'] = $ci;
                            } elseif ($headerMap['division'] === null && (str_contains($colLabel, 'divisi') || str_contains($colLabel, 'division'))) {
                                $headerMap['division'] = $ci;
                            } elseif ($headerMap['position'] === null && (str_contains($colLabel, 'jabatan') || str_contains($colLabel, 'posisi') || str_contains($colLabel, 'position'))) {
                                $headerMap['position'] = $ci;
                            }
                        }

                        continue;
                    }
                }

                if ($headerMap !== null) {
                    $name = $headerMap['name'] !== null ? ($cols[$headerMap['name']] ?? '') : '';
                    $nim = $headerMap['nim'] !== null ? (preg_replace('/\s+/', '', $cols[$headerMap['nim']] ?? '') ?? '') : '';
                    $rawEmail = $headerMap['email'] !== null ? ($cols[$headerMap['email']] ?? '') : '';
                    $divRaw = $headerMap['division'] !== null ? ($cols[$headerMap['division']] ?? '') : '';
                    $posRaw = $headerMap['position'] !== null ? ($cols[$headerMap['position']] ?? '') : '';

                    if ($rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
                        $email = mb_strtolower($rawEmail);
                    } elseif ($nim !== '' && ctype_digit($nim)) {
                        $email = mb_strtolower($nim.'@mail.unej.ac.id');
                    } else {
                        $email = '';
                    }
                } else {
                    $name = $cols[0] ?? '';
                    $nim = preg_replace('/\s+/', '', $cols[1] ?? '') ?? '';
                    $col2 = $cols[2] ?? '';

                    // Support both "Nama, NIM, Email, Divisi, Jabatan" and "Nama, NIM, Divisi, Jabatan"
                    if ($col2 !== '' && filter_var($col2, FILTER_VALIDATE_EMAIL)) {
                        $email = mb_strtolower($col2);
                        $divRaw = $cols[3] ?? '';
                        $posRaw = $cols[4] ?? '';
                    } elseif ($col2 === '' && $nim !== '' && ctype_digit($nim)) {
                        $email = mb_strtolower($nim.'@mail.unej.ac.id');
                        $divRaw = $cols[3] ?? '';
                        $posRaw = $cols[4] ?? '';
                    } elseif ($nim !== '' && ctype_digit($nim)) {
                        $email = mb_strtolower($nim.'@mail.unej.ac.id');
                        $divRaw = $col2;
                        $posRaw = $cols[3] ?? '';
                    } else {
                        $email = '';
                        $divRaw = $cols[3] ?? '';
                        $posRaw = $cols[4] ?? '';
                    }
                }

                if ($name === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped++;

                    continue;
                }

                $validNim = User::normalizeValidNim($nim) ?? '';
                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->when($validNim !== '', fn ($q) => $q->orWhere('nim', $validNim))
                    ->first();

                if ($user) {
                    if ($user->isAdmin()) {
                        $skipped++;

                        continue;
                    }

                    if ($user->isExternal()) {
                        $conversionUpdates = [
                            'role' => UserRole::Pengurus,
                            'name' => $name,
                            'nim' => $validNim !== '' ? $validNim : $user->nim,
                            'is_active' => true,
                            'must_change_password' => true,
                            'onboarded_at' => null,
                            'remember_token' => Str::random(60),
                        ];
                        if ($user->password_set_at === null) {
                            $conversionUpdates['password'] = Hash::make(Str::random(20));
                        }
                        $user->forceFill($conversionUpdates)->save();
                        $this->purgeUserDatabaseSessions($user);
                        $converted++;
                    } else {
                        $user->update([
                            'name' => $name,
                            'nim' => $validNim !== '' ? $validNim : $user->nim,
                            'is_active' => true,
                        ]);
                        $updated++;
                    }
                } else {
                    $initialPassword = Str::random(20);
                    $user = User::query()->create([
                        'role' => UserRole::Pengurus,
                        'name' => $name,
                        'nim' => $validNim !== '' ? $validNim : null,
                        'email' => $email,
                        'password' => Hash::make($initialPassword),
                        'is_active' => true,
                        'must_change_password' => true,
                    ]);
                    $created++;
                }

                $divisionId = $defaultDivisionId;
                if ($divRaw !== '') {
                    $needle = mb_strtolower($divRaw);
                    $matched = $divisions->first(function (Division $d) use ($needle): bool {
                        return mb_strtolower($d->name) === $needle
                            || mb_strtolower((string) $d->short_name) === $needle
                            || mb_strtolower((string) $d->slug) === $needle
                            || str_contains(mb_strtolower($d->name), $needle);
                    });
                    if ($matched) {
                        $divisionId = $matched->id;
                    }
                }

                $position = DivisionPosition::Anggota;
                if ($posRaw !== '') {
                    $posNeedle = mb_strtolower($posRaw);
                    foreach (DivisionPosition::cases() as $case) {
                        if (mb_strtolower($case->value) === $posNeedle || str_contains(mb_strtolower($case->value), $posNeedle)) {
                            $position = $case;
                            break;
                        }
                    }
                }

                PeriodUser::query()->updateOrCreate(
                    ['period_id' => $period->id, 'user_id' => $user->id],
                    [
                        'division_id' => $divisionId,
                        'position' => $position,
                    ]
                );
            }
        });

        return redirect()
            ->route('dashboard.admin.users.index', ['period_id' => $period->id])
            ->with([
                'type' => 'success',
                'message' => "Import massal selesai: {$created} akun baru dibuat (pengurus masuk via Google Email Kampus / Reset Password untuk mengatur password pribadi), {$converted} akun eksternal dikonversi menjadi pengurus (wajib onboarding), {$updated} diperbarui, {$skipped} dilewati.",
            ]);
    }

    public function exportCsv(Request $request, SimpleXlsxExportService $xlsx): StreamedResponse
    {
        $rawRole = (string) $request->query('role', 'pengurus');
        $roleFilter = in_array($rawRole, ['pengurus', 'external', 'all'], true) ? $rawRole : 'pengurus';
        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));
        $periodId = $request->query('period_id');
        $divisionId = $request->filled('division_id') ? (int) $request->query('division_id') : null;

        $divisionFilterIds = $divisionId
            ? $this->resolveDivisionFilterIds(
                $divisionId,
                Division::query()->with('children:id,parent_id')->whereNull('parent_id')->get()
            )
            : [];

        $selectedPeriod = $periodId ? Period::query()->find((int) $periodId) : null;

        $users = User::query()
            ->where('role', '!=', UserRole::Admin)
            ->when($roleFilter === 'pengurus', fn ($q) => $q->where('role', UserRole::Pengurus))
            ->when($roleFilter === 'external', fn ($q) => $q->where('role', UserRole::External))
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->with([
                'periodAssignments.period',
                'periodAssignments.division',
                'prokerAssignments.proker:id,name',
                'prokerAssignments.prokerDivision:id,name',
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($periodId && $roleFilter !== 'external', fn ($q) => $q->whereHas('periodAssignments', fn ($p) => $p->where('period_id', (int) $periodId)))
            ->when($divisionFilterIds !== [] && $roleFilter !== 'external', function ($q) use ($divisionFilterIds, $periodId): void {
                $q->whereHas('periodAssignments', function ($p) use ($divisionFilterIds, $periodId): void {
                    $p->whereIn('division_id', $divisionFilterIds)
                        ->when($periodId, fn ($pq) => $pq->where('period_id', (int) $periodId));
                });
            })
            ->orderBy('name')
            ->get();

        $periodSuffix = $selectedPeriod && $roleFilter !== 'external'
            ? '-'.Str::slug($selectedPeriod->slug ?: $selectedPeriod->name)
            : '';
        $filename = match ($roleFilter) {
            'external' => 'panitia-eksternal-himatif.xlsx',
            'all' => "keanggotaan-semua-himatif{$periodSuffix}.xlsx",
            default => "pengurus-himatif{$periodSuffix}.xlsx",
        };

        $reportTitle = match ($roleFilter) {
            'external' => 'DATA PANITIA EKSTERNAL HIMATIF UNEJ',
            'all' => 'DATA KEANGGOTAAN & KEPANITIAAN HIMATIF UNEJ',
            default => 'DATA PENGURUS HIMATIF UNEJ',
        };

        if ($roleFilter === 'external') {
            $headers = ['No', 'Nama Lengkap', 'NIM', 'Email Kampus', 'Peran', 'Proker Diikuti', 'Divisi / Sie', 'Status Akun'];
            $rows = [];
            foreach ($users as $index => $user) {
                $prokerNames = $user->prokerAssignments
                    ->map(fn ($pa): ?string => $pa->proker?->name)
                    ->filter()
                    ->unique()
                    ->implode(' | ');
                $sieNames = $user->prokerAssignments
                    ->map(fn ($pa): ?string => $pa->prokerDivision?->name)
                    ->filter()
                    ->unique()
                    ->implode(' | ');

                $rows[] = [
                    ['value' => $index + 1, 'type' => 'int'],
                    $user->name,
                    $user->nim ?: '-',
                    $user->email,
                    'Panitia Eksternal',
                    $prokerNames !== '' ? $prokerNames : '-',
                    $sieNames !== '' ? $sieNames : '-',
                    $user->is_active ? 'Aktif' : 'Nonaktif',
                ];
            }
        } else {
            $headers = ['No', 'Nama Lengkap', 'NIM', 'Email Kampus', 'Divisi / Proker', 'Jabatan', 'Peran', 'Status Akun', 'Periode'];
            $rows = [];
            foreach ($users as $index => $user) {
                if ($user->role === UserRole::External) {
                    $prokerNames = $user->prokerAssignments
                        ->map(fn ($pa): ?string => $pa->proker?->name)
                        ->filter()
                        ->unique()
                        ->implode(' | ');
                    $sieNames = $user->prokerAssignments
                        ->map(fn ($pa): ?string => $pa->prokerDivision?->name)
                        ->filter()
                        ->unique()
                        ->implode(' | ');

                    $rows[] = [
                        ['value' => $index + 1, 'type' => 'int'],
                        $user->name,
                        $user->nim ?: '-',
                        $user->email,
                        $prokerNames !== '' ? $prokerNames : 'Panitia Eksternal',
                        $sieNames !== '' ? $sieNames : 'Anggota',
                        'Panitia Eksternal',
                        $user->is_active ? 'Aktif' : 'Nonaktif',
                        '-',
                    ];

                    continue;
                }

                $assignment = $periodId
                    ? $user->periodAssignments->firstWhere('period_id', (int) $periodId)
                    : ($user->periodAssignments->first(fn (PeriodUser $pa): bool => (bool) $pa->period?->is_active)
                        ?? $user->periodAssignments->sortByDesc('period_id')->first());

                $rows[] = [
                    ['value' => $index + 1, 'type' => 'int'],
                    $user->name,
                    $user->nim ?: '-',
                    $user->email,
                    $assignment?->division?->name ?? '-',
                    $assignment?->position?->value ?? '-',
                    'Pengurus',
                    $user->is_active ? 'Aktif' : 'Nonaktif',
                    $assignment?->period?->name ?? '-',
                ];
            }
        }

        $totalRow = array_fill(0, count($headers), '');
        $totalRow[1] = 'TOTAL DATA: '.count($rows).' Akun';

        return $xlsx->download(
            filename: $filename,
            sheetTitle: 'Data Anggota',
            reportHeading: $reportTitle,
            metaLines: [
                'Diekspor pada: '.now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                'Filter: '.($selectedPeriod?->name ?? 'Semua Periode').' | Status: '.($statusFilter === 'all' ? 'Semua' : ucfirst($statusFilter)),
            ],
            headers: $headers,
            rows: $rows,
            totalRow: $totalRow,
        );
    }

    /**
     * Resolve parent division filter into itself + all child subdivisions.
     *
     * @param  Collection<int, Division>  $parentDivisions
     * @return array<int, int>
     */
    private function resolveDivisionFilterIds(?int $divisionId, $parentDivisions): array
    {
        if (! $divisionId) {
            return [];
        }

        $parent = $parentDivisions->firstWhere('id', $divisionId);
        if ($parent) {
            return array_values(array_unique([
                $parent->id,
                ...$parent->children->pluck('id')->map(fn ($id): int => (int) $id)->all(),
            ]));
        }

        return [$divisionId];
    }

    /**
     * Build hierarchical top-down organizational structure chart data for a selected period.
     *
     * @param  Collection<int, Division>  $parentDivisions
     * @return array<string, mixed>
     */
    private function buildOrgChart(?Period $orgPeriod, $parentDivisions, string $statusFilter): array
    {
        if (! $orgPeriod) {
            return [
                'ketuaUmum' => collect(),
                'sekretarisBendahara' => collect(),
                'divisions' => [],
                'otherMembers' => collect(),
                'summary' => ['total' => 0, 'active' => 0, 'inactive' => 0],
            ];
        }

        $assignments = PeriodUser::query()
            ->with(['user', 'division'])
            ->where('period_id', $orgPeriod->id)
            ->whereHas('user', function ($q) use ($statusFilter): void {
                $q->where('role', UserRole::Pengurus)
                    ->when($statusFilter === 'active', fn ($uq) => $uq->where('is_active', true))
                    ->when($statusFilter === 'inactive', fn ($uq) => $uq->where('is_active', false));
            })
            ->get()
            ->sortBy(fn (PeriodUser $a): array => [
                $a->position?->priority() ?? 99,
                strtolower((string) $a->user?->name),
            ])
            ->values();

        $placedIds = [];

        $ketuaUmum = $assignments
            ->filter(fn (PeriodUser $a): bool => $a->position === DivisionPosition::KetuaUmum)
            ->values();
        foreach ($ketuaUmum as $item) {
            $placedIds[$item->id] = true;
        }

        $sekretarisBendahara = $assignments
            ->filter(fn (PeriodUser $a): bool => in_array($a->position, [
                DivisionPosition::Sekretaris,
                DivisionPosition::Bendahara,
            ], true))
            ->values();
        foreach ($sekretarisBendahara as $item) {
            $placedIds[$item->id] = true;
        }

        $divisionNodes = [];
        foreach ($parentDivisions as $parentDivision) {
            if ($parentDivision->isBphDivision()) {
                continue;
            }

            $parentAssignments = $assignments
                ->filter(fn (PeriodUser $a): bool => (int) $a->division_id === (int) $parentDivision->id && ! isset($placedIds[$a->id]))
                ->values();

            $kadiv = $parentAssignments
                ->filter(fn (PeriodUser $a): bool => $a->position === DivisionPosition::KepalaDivisi)
                ->values();
            $directMembers = $parentAssignments
                ->filter(fn (PeriodUser $a): bool => $a->position !== DivisionPosition::KepalaDivisi && $a->position !== DivisionPosition::Demisioner)
                ->values();

            foreach ($kadiv->merge($directMembers) as $item) {
                $placedIds[$item->id] = true;
            }

            $subNodes = [];
            $totalCount = $kadiv->count() + $directMembers->count();
            $activeCount = $kadiv->merge($directMembers)->filter(fn (PeriodUser $a): bool => (bool) $a->user?->is_active)->count();

            foreach ($parentDivision->children as $childDivision) {
                $childAssignments = $assignments
                    ->filter(fn (PeriodUser $a): bool => (int) $a->division_id === (int) $childDivision->id && ! isset($placedIds[$a->id]))
                    ->values();

                $kasubdiv = $childAssignments
                    ->filter(fn (PeriodUser $a): bool => $a->position === DivisionPosition::KepalaSubdivisi)
                    ->values();
                $members = $childAssignments
                    ->filter(fn (PeriodUser $a): bool => $a->position !== DivisionPosition::KepalaSubdivisi && $a->position !== DivisionPosition::Demisioner)
                    ->values();

                foreach ($kasubdiv->merge($members) as $item) {
                    $placedIds[$item->id] = true;
                }

                $subAll = $kasubdiv->merge($members);
                $subTotal = $subAll->count();
                $subActive = $subAll->filter(fn (PeriodUser $a): bool => (bool) $a->user?->is_active)->count();

                $totalCount += $subTotal;
                $activeCount += $subActive;

                $subNodes[] = [
                    'division' => $childDivision,
                    'kasubdiv' => $kasubdiv,
                    'members' => $members,
                    'total_count' => $subTotal,
                    'active_count' => $subActive,
                    'inactive_count' => $subTotal - $subActive,
                ];
            }

            $divisionNodes[] = [
                'division' => $parentDivision,
                'kadiv' => $kadiv,
                'directMembers' => $directMembers,
                'subdivisions' => $subNodes,
                'total_count' => $totalCount,
                'active_count' => $activeCount,
                'inactive_count' => $totalCount - $activeCount,
            ];
        }

        $otherMembers = $assignments
            ->filter(fn (PeriodUser $a): bool => ! isset($placedIds[$a->id]))
            ->values();

        $totalSummary = $assignments->count();
        $activeSummary = $assignments->filter(fn (PeriodUser $a): bool => (bool) $a->user?->is_active)->count();

        return [
            'ketuaUmum' => $ketuaUmum,
            'sekretarisBendahara' => $sekretarisBendahara,
            'divisions' => $divisionNodes,
            'otherMembers' => $otherMembers,
            'summary' => [
                'total' => $totalSummary,
                'active' => $activeSummary,
                'inactive' => $totalSummary - $activeSummary,
            ],
        ];
    }

    private function isPrivilegedDivision(?Division $division): bool
    {
        if (! $division) {
            return false;
        }

        if ($division->isBphDivision()) {
            return true;
        }

        $slug = strtolower((string) $division->slug);
        $short = strtoupper((string) $division->short_name);
        $name = strtolower((string) $division->name);

        return in_array($slug, ['pengembangan-teknologi', 'media-teknologi', 'media-informasi', 'media-sosial'], true)
            || in_array($short, ['PEMTEK', 'MEDIATEK', 'MEDFO', 'MEDSOS'], true)
            || str_contains($name, 'pengembangan teknologi');
    }

    private function purgeUserDatabaseSessions(User $user, ?string $keepSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::table($table)
            ->where('user_id', $user->id)
            ->when($keepSessionId !== null, fn ($q) => $q->where('id', '!=', $keepSessionId))
            ->delete();
    }

    private function sanitizeSpreadsheetCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
