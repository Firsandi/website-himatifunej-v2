<?php

namespace App\Http\Controllers\Dashboard\Pengurus;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\ProkerArchiveController;
use App\Models\CustomForm;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use App\Services\ExternalCommitteeAccountService;
use App\Services\HtmlSanitizer;
use App\Services\PlottingEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProkerController extends Controller
{
    public function __construct(
        private readonly PlottingEligibilityService $eligibilityService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $divisionPairs = $user->periodAssignments()
            ->where('position', '!=', DivisionPosition::Demisioner->value)
            ->whereNotNull('division_id')
            ->get(['period_id', 'division_id']);
        $periods = Period::query()
            ->orderByDesc('is_active')
            ->orderByDesc('slug')
            ->get(['id', 'name', 'slug', 'is_active']);
        $activePeriod = $periods->firstWhere('is_active', true) ?? $periods->first();
        $periodFilter = (string) $request->query('period', 'active');

        $prokers = Proker::query()
            ->with([
                'division',
                'period',
                'forms' => fn ($q) => $q->withCount('submissions')->latest('id'),
                'jobdesks:id,proker_id,status',
                'prokerUsers' => fn ($q) => $q
                    ->where('user_id', $user->id)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->visibleToParticipant($user)
                    ->with('prokerDivision'),
            ])
            ->where(function ($query) use ($user, $divisionPairs): void {
                $query->whereHas('prokerUsers', fn ($q) => $q
                    ->where('user_id', $user->id)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->visibleToParticipant($user));

                foreach ($divisionPairs as $pair) {
                    $query->orWhere(function ($sub) use ($pair): void {
                        $sub->where('division_id', $pair->division_id)
                            ->where('period_id', $pair->period_id);
                    });
                }
            })
            ->when($periodFilter === 'active' && $activePeriod, function ($q) use ($activePeriod): void {
                $q->where(function ($sub) use ($activePeriod): void {
                    $sub->where('period_id', $activePeriod->id)
                        ->orWhereNull('period_id');
                });
            })
            ->when(ctype_digit($periodFilter), fn ($q) => $q->where('period_id', (int) $periodFilter))
            ->orderByDesc('status')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.pengurus.prokers.index', compact('prokers', 'periods', 'activePeriod', 'periodFilter'));
    }

    public function edit(Request $request, Proker $proker): View
    {
        Gate::authorize('view', $proker);

        $user = $request->user();
        $canAssignCommittee = Gate::allows('manageCommittee', $proker);

        $proker->load([
            'forms' => fn ($q) => $q->withCount('submissions')->latest('id'),
            'quotas.prokerDivision',
            'prokerUsers' => fn ($q) => $q
                ->when(
                    $canAssignCommittee,
                    fn ($query) => $query->whereIn('status', [
                        ProkerAssignmentStatus::Diajukan,
                        ProkerAssignmentStatus::Ditetapkan,
                    ]),
                    fn ($query) => $query->where('status', ProkerAssignmentStatus::Ditetapkan)
                )
                ->visibleToParticipant($user)
                ->with('prokerDivision')
                ->orderBy('status')
                ->orderBy('level'),
            'jobdesks' => fn ($q) => $q->with(['prokerDivision', 'submitter:id,name'])->orderBy('deadline_at')->orderBy('id'),
            'archives.creator:id,name',
        ]);

        $prokerDivisions = ProkerDivision::query()
            ->forProker($proker->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        $memberDivisions = $prokerDivisions->where('is_bph_proker', false)->values();

        $myMembership = $user->officialProkerMembership($proker);
        $canEditProker = Gate::allows('update', $proker);
        $canEditTimeline = Gate::allows('updateTimeline', $proker);
        $canManageAllJobdesks = $user->isAdmin() || $user->isBphUmum() || $user->isBphProker($proker);
        $canManageCoreArchives = $canManageAllJobdesks;
        $canManageAnyArchive = $canManageCoreArchives || $user->isCoInProker($proker);

        $period = $proker->period ?? Period::query()->where('is_active', true)->first();
        $eligibleUsers = $canAssignCommittee
            ? $this->eligibilityService->eligibleUsersForProker($proker, $period)
            : collect();
        $latestCohorts = $this->eligibilityService->latestTwoCohorts($period);
        $secondYearCohort = $this->eligibilityService->secondYearCohort($period);

        $manageableDivisions = $prokerDivisions
            ->filter(fn (ProkerDivision $div): bool => Gate::allows('manageJobdesk', [$proker, $div->id]))
            ->values();

        $activeRegistrationForm = $proker->activeRegistrationForm();
        $previousProkers = $proker->previousPeriodMatches(2);
        $transferableProkers = $canManageAllJobdesks
            ? Proker::query()
                ->with('period:id,name,slug')
                ->withCount('jobdesks')
                ->where('id', '!=', $proker->id)
                ->when(
                    ! $user->isAdmin() && ! $user->isBphUmum(),
                    fn ($q) => $q->whereIn('id', ProkerArchiveController::accessibleProkerIdsFor($user))
                )
                ->has('jobdesks')
                ->orderByDesc('period_id')
                ->orderBy('name')
                ->get(['id', 'period_id', 'name'])
            : collect();

        return view('dashboard.pengurus.prokers.edit', compact(
            'proker',
            'prokerDivisions',
            'memberDivisions',
            'myMembership',
            'canEditProker',
            'canEditTimeline',
            'canManageAllJobdesks',
            'canManageCoreArchives',
            'canManageAnyArchive',
            'canAssignCommittee',
            'eligibleUsers',
            'latestCohorts',
            'secondYearCohort',
            'manageableDivisions',
            'activeRegistrationForm',
            'previousProkers',
            'transferableProkers',
        ));
    }

    public function update(Request $request, Proker $proker): RedirectResponse
    {
        Gate::authorize('update', $proker);

        $validated = $request->validate([
            'description' => ['nullable', 'string'],
            'link_registration' => ['nullable', 'url:http,https', 'max:500', 'required_if:is_registration_open,1'],
            'link_instagram' => ['nullable', 'url:http,https', 'max:500'],
            'link_contact_person' => ['nullable', 'string', 'max:64'],
        ]);

        $proker->update([
            'description' => array_key_exists('description', $validated) && $validated['description'] !== null
                ? app(HtmlSanitizer::class)->sanitize($validated['description'])
                : $proker->description,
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

    public function updateTimeline(Request $request, Proker $proker): RedirectResponse
    {
        Gate::authorize('updateTimeline', $proker);

        $validated = $request->validate([
            'is_timeline_open' => ['nullable', 'boolean'],
            'timeline_titles' => ['nullable', 'array', 'max:20'],
            'timeline_titles.*' => ['nullable', 'string', 'max:120'],
            'timeline_starts' => ['nullable', 'array', 'max:20'],
            'timeline_starts.*' => ['nullable', 'date_format:Y-m-d'],
            'timeline_ends' => ['nullable', 'array', 'max:20'],
            'timeline_ends.*' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'timeline_titles.max' => 'Jumlah tahap timeline maksimal 20 baris.',
            'timeline_titles.*.max' => 'Nama tahap timeline maksimal 120 karakter.',
            'timeline_starts.max' => 'Jumlah tanggal mulai timeline maksimal 20 baris.',
            'timeline_starts.*.date_format' => 'Format tanggal mulai tidak valid (gunakan YYYY-MM-DD).',
            'timeline_ends.max' => 'Jumlah tanggal selesai timeline maksimal 20 baris.',
            'timeline_ends.*.date_format' => 'Format tanggal selesai tidak valid (gunakan YYYY-MM-DD).',
        ]);

        $titles = $validated['timeline_titles'] ?? [];
        $starts = $validated['timeline_starts'] ?? [];
        $ends = $validated['timeline_ends'] ?? [];

        $timeline = [];
        $errors = [];

        foreach ($titles as $idx => $rawTitle) {
            $title = trim((string) $rawTitle);
            $start = trim((string) ($starts[$idx] ?? ''));
            $end = trim((string) ($ends[$idx] ?? ''));

            if ($title === '' && $start === '' && $end === '') {
                continue;
            }

            if ($title === '') {
                $errors["timeline_titles.{$idx}"] = 'Nama tahap wajib diisi jika tanggal diisi.';

                continue;
            }

            if ($start !== '' && $end !== '' && $end < $start) {
                $errors["timeline_ends.{$idx}"] = "Tanggal selesai untuk tahap \"{$title}\" tidak boleh sebelum tanggal mulai.";

                continue;
            }

            $timeline[] = [$title, $start, $end];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Hanya izinkan pembaruan 2 kolom timeline (anti mass assignment untuk field info proker lain)
        $proker->update([
            'is_timeline_open' => $request->boolean('is_timeline_open'),
            'timeline' => $timeline,
        ]);

        return redirect()->route('dashboard.pengurus.prokers.edit', ['proker' => $proker, 'tab' => 'info'])->with([
            'type' => 'success',
            'message' => 'Timeline kegiatan proker berhasil diperbarui.',
        ]);
    }

    public function storeCommittee(Request $request, Proker $proker, ExternalCommitteeAccountService $externalService): RedirectResponse
    {
        Gate::authorize('manageCommittee', $proker);

        // Mode Panitia Eksternal / Non-Pengurus (dengan akun role=external terisolasi)
        if ($request->boolean('is_external')) {
            if (! $proker->allows_external_committee) {
                return redirect()->back()->withErrors([
                    'committee' => "Proker {$proker->name} diset khusus internal. Minta BPH Umum mengaktifkan mode Panitia Eksternal di Panel Plotting terlebih dahulu.",
                ]);
            }

            $validated = $request->validate([
                'proker_division_id' => ['required', $this->activeDivisionForProkerRule($proker)],
                'name' => ['required', 'string', 'max:255'],
                'nim' => ['required', 'string', 'max:32'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:32'],
            ]);

            $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);
            if ($division->is_bph_proker) {
                return redirect()->back()->withErrors([
                    'committee' => 'Panitia eksternal hanya dapat ditempatkan pada divisi SIE.',
                ]);
            }

            $quotaError = null;
            $result = DB::transaction(function () use ($proker, $division, $validated, $request, $externalService, &$quotaError): ?array {
                $quota = $proker->quotas()
                    ->where('proker_division_id', $division->id)
                    ->lockForUpdate()
                    ->first();

                if ($quota && $quota->external_quota > 0) {
                    $externalTaken = ProkerUser::query()
                        ->where('proker_id', $proker->id)
                        ->where('proker_division_id', $division->id)
                        ->where('assigned_by', 'external')
                        ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                        ->count();

                    if ($externalTaken >= $quota->external_quota) {
                        $quotaError = "Kuota panitia eksternal untuk {$division->name} sudah penuh ({$externalTaken} / {$quota->external_quota}).";

                        return null;
                    }
                }

                return $externalService->provisionForProker($proker, $division, $validated, $request->user());
            });

            if ($quotaError !== null || $result === null) {
                return redirect()->back()->withErrors([
                    'committee' => $quotaError ?? 'Gagal menambahkan panitia eksternal.',
                ]);
            }

            return redirect()->back()->with([
                'type' => 'success',
                'message' => "Panitia eksternal {$validated['name']} ({$division->name}) berhasil ditambahkan.",
                'external_credentials' => $externalService->buildCredentialsFlash($result, $proker, $division),
            ]);
        }

        if ($proker->is_self_plotting_open) {
            return redirect()->back()->withErrors([
                'committee' => "Proker {$proker->name} mengikuti alur Plotting. Penambahan dan penetapan panitia internal wajib dilakukan melalui Panel Plotting (atau gunakan mode Panitia Eksternal untuk non-pengurus).",
            ]);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'proker_division_id' => ['required', $this->activeDivisionForProkerRule($proker)],
            'level' => ['nullable', Rule::enum(ProkerMemberLevel::class)],
        ]);

        $targetUser = User::query()->findOrFail($validated['user_id']);
        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);

        if ($division->is_bph_proker) {
            return redirect()->back()->withErrors([
                'committee' => 'Jabatan BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) hanya ditetapkan oleh BPH Umum di Panel Plotting.',
            ]);
        }

        $period = $proker->period ?? Period::query()->where('is_active', true)->first();
        $eligibility = $this->eligibilityService->checkProkerEligibility($targetUser, $proker, $period);
        if (! $eligibility['eligible']) {
            return redirect()->back()->withErrors([
                'committee' => $eligibility['reason'],
            ]);
        }

        $requestedLevel = isset($validated['level'])
            ? ProkerMemberLevel::from($validated['level'])
            : ProkerMemberLevel::Anggota;
        $level = $requestedLevel === ProkerMemberLevel::Co
            ? ProkerMemberLevel::Co
            : ProkerMemberLevel::Anggota;

        $bphError = DB::transaction(function () use ($proker, $targetUser, $division, $level, $request): ?string {
            User::query()->whereKey($targetUser->id)->lockForUpdate()->first();

            $existingBph = ProkerUser::query()
                ->where('proker_id', $proker->id)
                ->where('user_id', $targetUser->id)
                ->where('level', ProkerMemberLevel::BphProker)
                ->lockForUpdate()
                ->exists();

            if ($existingBph) {
                return "{$targetUser->name} sudah ditetapkan sebagai BPH Proker pada {$proker->name}.";
            }

            ProkerUser::query()->updateOrCreate(
                ['proker_id' => $proker->id, 'user_id' => $targetUser->id],
                [
                    'proker_division_id' => $division->id,
                    'level' => $level,
                    'status' => ProkerAssignmentStatus::Ditetapkan,
                    'assigned_by' => 'bph_proker',
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                    'name' => $targetUser->name,
                    'nim' => $targetUser->nim ?: '-',
                    'phone' => $targetUser->phone,
                ]
            );

            return null;
        });

        if ($bphError !== null) {
            return redirect()->back()->withErrors([
                'committee' => $bphError,
            ]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "{$targetUser->name} berhasil ditetapkan sebagai {$level->label()} ({$division->name}).",
        ]);
    }

    public function updateCommittee(Request $request, Proker $proker, ProkerUser $prokerUser): RedirectResponse
    {
        Gate::authorize('manageCommittee', $proker);

        if ($prokerUser->proker_id !== $proker->id) {
            abort(404);
        }

        if ($prokerUser->level === ProkerMemberLevel::BphProker) {
            return redirect()->back()->withErrors([
                'committee' => 'Jabatan BPH Proker hanya dapat diubah oleh BPH Umum melalui Panel Plotting.',
            ]);
        }

        if ($proker->is_self_plotting_open && $prokerUser->assigned_by !== 'external') {
            return redirect()->back()->withErrors([
                'committee' => "Proker {$proker->name} mengikuti alur Plotting. Perubahan panitia internal wajib dilakukan melalui Panel Plotting agar aturan tahap, kuota, batas proker, dan log koreksi tetap terjaga.",
            ]);
        }

        $validated = $request->validate([
            'proker_division_id' => ['required', $this->activeDivisionForProkerRule($proker)],
            'level' => ['required', Rule::enum(ProkerMemberLevel::class)],
            'status' => ['required', Rule::enum(ProkerAssignmentStatus::class)],
        ]);

        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);
        if ($division->is_bph_proker) {
            return redirect()->back()->withErrors([
                'committee' => 'Jabatan BPH Proker hanya ditetapkan oleh BPH Umum di Panel Plotting.',
            ]);
        }

        $requestedLevel = ProkerMemberLevel::from($validated['level']);
        if (($prokerUser->assigned_by === 'external' || $prokerUser->user?->isExternal()) && $requestedLevel !== ProkerMemberLevel::Anggota) {
            return redirect()->back()->withErrors([
                'committee' => 'Panitia eksternal hanya dapat berstatus Anggota dan tidak dapat dinaikkan menjadi Koordinator atau BPH Proker.',
            ]);
        }

        $level = $requestedLevel === ProkerMemberLevel::Co
            ? ProkerMemberLevel::Co
            : ProkerMemberLevel::Anggota;

        $prokerUser->update([
            'proker_division_id' => $division->id,
            'level' => $level,
            'status' => $validated['status'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Kepanitiaan {$prokerUser->name} berhasil diperbarui.",
        ]);
    }

    public function destroyCommittee(Proker $proker, ProkerUser $prokerUser): RedirectResponse
    {
        Gate::authorize('manageCommittee', $proker);

        if ($prokerUser->proker_id !== $proker->id) {
            abort(404);
        }

        if ($prokerUser->level === ProkerMemberLevel::BphProker) {
            return redirect()->back()->withErrors([
                'committee' => 'Jabatan BPH Proker hanya dapat diubah atau dihapus oleh BPH Umum melalui Panel Plotting.',
            ]);
        }

        if ($proker->is_self_plotting_open && $prokerUser->assigned_by !== 'external') {
            return redirect()->back()->withErrors([
                'committee' => "Proker {$proker->name} mengikuti alur Plotting. Penghapusan panitia internal hanya dapat dilakukan melalui Panel Plotting.",
            ]);
        }

        $prokerUser->delete();

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Anggota panitia berhasil dihapus.',
        ]);
    }

    public function bulkStoreExternalCommittee(Request $request, Proker $proker, ExternalCommitteeAccountService $externalService): RedirectResponse
    {
        Gate::authorize('manageCommittee', $proker);

        if (! $proker->allows_external_committee) {
            return redirect()->back()->withErrors([
                'committee' => "Proker {$proker->name} diset khusus internal. Aktifkan mode Panitia Eksternal di Panel Plotting terlebih dahulu.",
            ]);
        }

        $validated = $request->validate([
            'proker_division_id' => ['required', $this->activeDivisionForProkerRule($proker)],
            'source' => ['required', Rule::in(['text', 'csv', 'form'])],
            'bulk_rows' => ['nullable', 'string', 'max:20000'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'custom_form_id' => ['nullable', 'integer', 'exists:custom_forms,id'],
        ]);

        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);
        if ($division->is_bph_proker) {
            return redirect()->back()->withErrors([
                'committee' => 'Panitia eksternal hanya dapat ditempatkan pada divisi SIE.',
            ]);
        }

        $candidates = [];

        if ($validated['source'] === 'form') {
            $formId = (int) ($validated['custom_form_id'] ?? 0);
            $form = CustomForm::query()
                ->where('id', $formId)
                ->where('proker_id', $proker->id)
                ->with(['submissions.answers.field'])
                ->first();

            if (! $form) {
                return redirect()->back()->withErrors([
                    'committee' => 'Formulir yang dipilih tidak terhubung dengan proker ini.',
                ]);
            }

            foreach ($form->submissions as $submission) {
                $name = '';
                $nim = '';
                $email = '';
                $phone = '';

                foreach ($submission->answers as $answer) {
                    $label = mb_strtolower(trim((string) ($answer->field?->label ?? '')));
                    $val = trim((string) ($answer->value ?? ''));
                    if ($val === '' || $val === '-') {
                        continue;
                    }

                    if ($name === '' && (str_contains($label, 'nama') || str_contains($label, 'name'))) {
                        $name = $val;
                    } elseif ($nim === '' && (str_contains($label, 'nim') || str_contains($label, 'nrp'))) {
                        $nim = $val;
                    } elseif ($email === '' && (str_contains($label, 'email') || str_contains($label, 'surel'))) {
                        $email = filter_var($val, FILTER_VALIDATE_EMAIL) ? $val : '';
                    } elseif ($phone === '' && (str_contains($label, 'wa') || str_contains($label, 'whatsapp') || str_contains($label, 'hp') || str_contains($label, 'telepon'))) {
                        $phone = $val;
                    }
                }

                if ($name !== '' && $nim !== '') {
                    $candidates[] = compact('name', 'nim', 'email', 'phone');
                }
            }
        } else {
            $rawContent = $validated['source'] === 'csv' && $request->hasFile('csv_file')
                ? (string) file_get_contents((string) $request->file('csv_file')?->getRealPath())
                : (string) ($validated['bulk_rows'] ?? '');

            $lines = preg_split('/\r\n|\r|\n/', trim($rawContent)) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $delimiter = str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ',');
                $cols = array_map('trim', str_getcsv($line, $delimiter));
                $firstLower = mb_strtolower($cols[0] ?? '');
                if (in_array($firstLower, ['nama', 'name', 'nama lengkap'], true)) {
                    continue;
                }

                $name = $cols[0] ?? '';
                $nim = $cols[1] ?? '';
                $email = $cols[2] ?? '';
                if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $email = '';
                }
                $phone = $cols[3] ?? '';

                if ($name !== '' && $nim !== '') {
                    $candidates[] = compact('name', 'nim', 'email', 'phone');
                }
            }
        }

        if ($candidates === []) {
            return redirect()->back()->withErrors([
                'committee' => 'Tidak ada baris valid (minimal Nama dan NIM) yang ditemukan untuk diimpor.',
            ]);
        }

        $added = 0;
        $skipped = 0;
        $addedEmails = [];

        DB::transaction(function () use ($proker, $division, $candidates, $request, $externalService, &$added, &$skipped, &$addedEmails): void {
            $quota = $proker->quotas()
                ->where('proker_division_id', $division->id)
                ->lockForUpdate()
                ->first();
            $maxExternal = $quota && $quota->external_quota > 0 ? $quota->external_quota : null;
            $currentTaken = ProkerUser::query()
                ->where('proker_id', $proker->id)
                ->where('proker_division_id', $division->id)
                ->where('assigned_by', 'external')
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                ->count();

            foreach ($candidates as $candidate) {
                if ($maxExternal !== null && ($currentTaken + $added) >= $maxExternal) {
                    $skipped++;

                    continue;
                }

                try {
                    $result = $externalService->provisionForProker($proker, $division, $candidate, $request->user());
                    $added++;
                    $addedEmails[] = $result['user']->email;
                } catch (ValidationException) {
                    $skipped++;
                }
            }
        });

        return redirect()->back()->with([
            'type' => $added > 0 ? 'success' : 'warning',
            'message' => $added > 0
                ? "Impor massal selesai: {$added} panitia eksternal ditambahkan ke {$division->name}".($skipped > 0 ? " ({$skipped} dilewati karena duplikat, pengurus internal, atau kuota penuh)." : '.')
                : "Tidak ada panitia eksternal baru yang ditambahkan ({$skipped} baris dilewati).",
            'bulk_external_summary' => $added > 0 ? [
                'division_name' => $division->name,
                'proker_name' => $proker->name,
                'added' => $added,
                'skipped' => $skipped,
                'emails' => $addedEmails,
            ] : null,
        ]);
    }

    private function activeDivisionForProkerRule(Proker $proker): Exists
    {
        return Rule::exists('proker_divisions', 'id')->where(function ($query) use ($proker): void {
            $query->where('is_active', true)
                ->where(function ($sub) use ($proker): void {
                    $sub->whereNull('proker_id')->orWhere('proker_id', $proker->id);
                });
        });
    }
}
