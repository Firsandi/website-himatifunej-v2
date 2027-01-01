<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $scopedProkerIds = $user && ! $user->canManageAllFormsAndCertificates()
            ? $user->managedBphProkerIds()
            : null;

        $search = trim((string) $request->query('q', ''));
        $prokerId = $request->query('proker_id');
        $category = (string) $request->query('category', '');

        $certificates = Certificate::query()
            ->with(['proker', 'template'])
            ->when($scopedProkerIds !== null, fn ($q) => $q->whereIn('proker_id', $scopedProkerIds))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('recipient_name', 'like', "%{$search}%")
                        ->orWhere('recipient_role', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('institution', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('certificate_number', 'like', "%{$search}%");
                });
            })
            ->when($prokerId, fn ($q) => $q->where('proker_id', (int) $prokerId))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $templates = CertificateTemplate::query()
            ->with('proker:id,name')
            ->withCount('certificates')
            ->when($scopedProkerIds !== null, fn ($q) => $q->whereIn('proker_id', $scopedProkerIds))
            ->latest('id')
            ->get();

        $activePeriodId = Period::query()->where('is_active', true)->value('id');
        $prokers = Proker::query()
            ->when($scopedProkerIds !== null, fn ($q) => $q->whereIn('id', $scopedProkerIds))
            ->when($activePeriodId !== null, function ($q) use ($activePeriodId): void {
                $q->where(function ($sub) use ($activePeriodId): void {
                    $sub->where('period_id', $activePeriodId)
                        ->orWhereNull('period_id');
                });
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $canManageAllCertificates = $user !== null && $user->canManageAllFormsAndCertificates();
        $periods = $canManageAllCertificates
            ? Period::query()
                ->withCount('assignments')
                ->orderByDesc('is_active')
                ->orderByDesc('slug')
                ->get(['id', 'name', 'cabinet_name', 'slug', 'is_active'])
            : collect();
        $divisions = $canManageAllCertificates
            ? Division::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'short_name', 'parent_id'])
            : collect();

        $users = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'nim']);
        $categories = Certificate::CATEGORIES;
        $fontOptions = CertificateTemplate::FONT_OPTIONS;
        $defaultLayout = CertificateTemplate::defaultLayoutConfig();

        $flashedTab = (string) $request->session()->get('certificates_tab', '');
        $requestedTab = (string) $request->query('tab', '');
        if (in_array($flashedTab, ['templates', 'issue', 'list'], true)) {
            $initialTab = $flashedTab;
        } elseif (in_array($requestedTab, ['templates', 'issue', 'list'], true)) {
            $initialTab = $requestedTab;
        } elseif ($search !== '' || $prokerId || $category !== '' || $request->has('page')) {
            $initialTab = 'list';
        } elseif ($templates->isEmpty()) {
            $initialTab = 'templates';
        } else {
            $initialTab = 'issue';
        }

        return view('dashboard.admin.certificates.index', compact(
            'certificates',
            'templates',
            'search',
            'prokerId',
            'category',
            'prokers',
            'canManageAllCertificates',
            'periods',
            'divisions',
            'users',
            'categories',
            'fontOptions',
            'defaultLayout',
            'initialTab',
        ));
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $user = $request->user();
        $scopedProkerIds = $user && ! $user->canManageAllFormsAndCertificates()
            ? $user->managedBphProkerIds()
            : null;

        $validated = $request->validate([
            'proker_id' => [$scopedProkerIds !== null ? 'required' : 'nullable', 'exists:prokers,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'template_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'layout_json' => ['nullable', 'string'],
        ], [
            'template_image.required' => 'Gambar template kosong (PNG/JPG/WebP) wajib diunggah.',
            'template_image.max' => 'Ukuran gambar template maksimal 8 MB.',
        ]);

        if ($scopedProkerIds !== null && ! in_array((int) ($validated['proker_id'] ?? 0), $scopedProkerIds, true)) {
            abort(403, 'Anda hanya dapat membuat template untuk program kerja yang Anda kelola.');
        }

        $path = $request->file('template_image')->store('certificates/templates', 'public');
        $layout = $this->parseLayoutJson($validated['layout_json'] ?? null);

        CertificateTemplate::query()->create([
            'proker_id' => $validated['proker_id'] ?? null,
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'image_path' => $path,
            'layout_config' => $layout,
            'created_by' => $user?->id,
        ]);

        return redirect()->route('dashboard.admin.certificates.index')->with([
            'type' => 'success',
            'message' => 'Template E-Sertifikat berhasil disimpan. Anda dapat mengatur posisi teks atau langsung menerbitkan sertifikat.',
        ]);
    }

    public function updateTemplate(Request $request, CertificateTemplate $template): RedirectResponse
    {
        $this->authorizeTemplateScope($request->user(), $template);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'template_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'layout_json' => ['required', 'string'],
        ]);

        $imagePath = $template->image_path;
        if ($request->hasFile('template_image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('template_image')->store('certificates/templates', 'public');
        }

        $template->update([
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'image_path' => $imagePath,
            'layout_config' => $this->parseLayoutJson($validated['layout_json']),
        ]);

        return redirect()->route('dashboard.admin.certificates.index')->with([
            'type' => 'success',
            'message' => "Pengaturan tata letak template \"{$template->name}\" berhasil diperbarui.",
        ]);
    }

    public function destroyTemplate(Request $request, CertificateTemplate $template): RedirectResponse
    {
        $this->authorizeTemplateScope($request->user(), $template);

        if ($template->certificates()->exists()) {
            return redirect()->back()->withErrors([
                'certificate' => "Template \"{$template->name}\" masih digunakan oleh sertifikat yang sudah diterbitkan. Hapus sertifikat terkait terlebih dahulu jika ingin menghapus template.",
            ]);
        }

        if ($template->image_path) {
            Storage::disk('public')->delete($template->image_path);
        }

        $template->delete();

        return redirect()->route('dashboard.admin.certificates.index')->with([
            'type' => 'success',
            'message' => 'Template E-Sertifikat berhasil dihapus.',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $scopedProkerIds = $user && ! $user->canManageAllFormsAndCertificates()
            ? $user->managedBphProkerIds()
            : null;

        $hasTemplate = $request->filled('certificate_template_id');

        $validated = $request->validate([
            'proker_id' => [$scopedProkerIds !== null ? 'required' : 'nullable', 'exists:prokers,id'],
            'certificate_template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_role' => ['nullable', 'string', 'max:150'],
            'nim' => ['nullable', 'string', 'max:32'],
            'institution' => ['nullable', 'string', 'max:255'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'issued_at' => ['nullable', 'date'],
            'file' => [$hasTemplate ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'proker_id.required' => 'Pilih program kerja yang Anda kelola untuk menerbitkan e-sertifikat.',
            'file.required' => 'Pilih Template E-Sertifikat atau unggah file sertifikat (PDF/JPG/PNG).',
            'file.mimes' => 'Format file sertifikat harus PDF, JPG, PNG, atau WebP.',
            'file.max' => 'Ukuran file sertifikat maksimal 5 MB.',
        ]);

        if ($scopedProkerIds !== null && ! in_array((int) ($validated['proker_id'] ?? 0), $scopedProkerIds, true)) {
            abort(403, 'Anda hanya dapat menerbitkan e-sertifikat untuk program kerja yang Anda kelola.');
        }

        $templateId = $hasTemplate ? (int) $validated['certificate_template_id'] : null;
        if ($templateId !== null) {
            $template = CertificateTemplate::query()->findOrFail($templateId);
            $this->authorizeTemplateScope($user, $template);
        }

        $path = $request->hasFile('file')
            ? $request->file('file')->store('certificates', 'public')
            : null;
        $nimValue = isset($validated['nim']) ? trim($validated['nim']) : null;
        $normalizedNim = $nimValue !== '' ? $nimValue : null;
        $cleanTitle = trim($validated['title']);
        $cleanRecipient = trim($validated['recipient_name']);

        $lockKey = 'cert-store:'.sha1(implode('|', [
            (string) ($user?->id ?? 0),
            (string) ($validated['proker_id'] ?? ''),
            (string) ($templateId ?? ''),
            mb_strtolower($cleanTitle),
            mb_strtolower($cleanRecipient),
            (string) ($normalizedNim ?? ''),
        ]));

        Cache::lock($lockKey, 5)->block(5, function () use ($validated, $templateId, $cleanTitle, $cleanRecipient, $normalizedNim, $path, $user): void {
            DB::transaction(function () use ($validated, $templateId, $cleanTitle, $cleanRecipient, $normalizedNim, $path, $user): void {
                $duplicate = Certificate::query()
                    ->where('proker_id', $validated['proker_id'] ?? null)
                    ->where('certificate_template_id', $templateId)
                    ->where('title', $cleanTitle)
                    ->where('recipient_name', $cleanRecipient)
                    ->where('nim', $normalizedNim)
                    ->where('created_at', '>=', now()->subSeconds(30))
                    ->lockForUpdate()
                    ->exists();

                if ($duplicate) {
                    if ($path !== null) {
                        Storage::disk('public')->delete($path);
                    }

                    return;
                }

                Certificate::query()->create([
                    'proker_id' => $validated['proker_id'] ?? null,
                    'certificate_template_id' => $templateId,
                    'title' => $cleanTitle,
                    'category' => $validated['category'],
                    'recipient_name' => $cleanRecipient,
                    'recipient_role' => isset($validated['recipient_role']) && trim($validated['recipient_role']) !== '' ? trim($validated['recipient_role']) : null,
                    'nim' => $normalizedNim,
                    'institution' => isset($validated['institution']) && trim($validated['institution']) !== '' ? trim($validated['institution']) : null,
                    'recipient_email' => isset($validated['recipient_email']) && trim($validated['recipient_email']) !== '' ? trim($validated['recipient_email']) : null,
                    'certificate_number' => isset($validated['certificate_number']) && trim($validated['certificate_number']) !== '' ? trim($validated['certificate_number']) : null,
                    'file_path' => $path,
                    'issued_at' => $validated['issued_at'] ?? null,
                    'created_by' => $user?->id,
                ]);
            });
        });

        return redirect()->route('dashboard.admin.certificates.index')->with([
            'type' => 'success',
            'message' => 'E-Sertifikat berhasil ditambahkan.',
            'certificates_tab' => 'list',
        ]);
    }

    public function update(Request $request, Certificate $certificate): RedirectResponse
    {
        $this->authorizeCertificateScope($request->user(), $certificate);

        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_role' => ['nullable', 'string', 'max:150'],
            'nim' => ['nullable', 'string', 'max:32'],
            'institution' => ['nullable', 'string', 'max:255'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
        ]);

        $certificate->update([
            'recipient_name' => trim($validated['recipient_name']),
            'recipient_role' => trim((string) ($validated['recipient_role'] ?? '')) ?: null,
            'nim' => trim((string) ($validated['nim'] ?? '')) ?: null,
            'institution' => trim((string) ($validated['institution'] ?? '')) ?: null,
            'certificate_number' => trim((string) ($validated['certificate_number'] ?? '')) ?: null,
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Data sertifikat untuk \"{$certificate->recipient_name}\" berhasil diperbarui.",
        ]);
    }

    public function syncFromProker(Request $request): RedirectResponse
    {
        $user = $request->user();
        $scopedProkerIds = $user && ! $user->canManageAllFormsAndCertificates()
            ? $user->managedBphProkerIds()
            : null;

        $validated = $request->validate([
            'proker_id' => ['required', 'exists:prokers,id'],
            'certificate_template_id' => ['required', 'exists:certificate_templates,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'number_prefix' => ['nullable', 'string', 'max:80'],
            'issued_at' => ['nullable', 'date'],
        ]);

        $proker = Proker::query()->findOrFail((int) $validated['proker_id']);
        if ($scopedProkerIds !== null && ! in_array($proker->id, $scopedProkerIds, true)) {
            abort(403, 'Anda hanya dapat menarik panitia dari program kerja yang Anda kelola.');
        }

        $template = CertificateTemplate::query()->findOrFail((int) $validated['certificate_template_id']);
        $this->authorizeTemplateScope($user, $template);

        $members = ProkerUser::query()
            ->with(['user:id,name,nim,email', 'prokerDivision:id,name,is_bph_proker'])
            ->where('proker_id', $proker->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($user)
            ->orderBy('level')
            ->orderBy('name')
            ->get();

        if ($members->isEmpty()) {
            return redirect()->back()->withErrors([
                'certificate' => "Belum ada panitia resmi (Ditetapkan) pada proker {$proker->name}.",
            ]);
        }

        $prefix = trim((string) ($validated['number_prefix'] ?? ''));
        $created = 0;
        $skipped = 0;

        Cache::lock("cert-sync-proker:{$proker->id}:{$template->id}", 10)->block(5, function () use ($proker, $template, $members, $prefix, $validated, $user, &$created, &$skipped): void {
            DB::transaction(function () use ($proker, $template, $members, $prefix, $validated, $user, &$created, &$skipped): void {
                CertificateTemplate::query()->whereKey($template->id)->lockForUpdate()->first();

                $existingKeys = Certificate::query()
                    ->where('proker_id', $proker->id)
                    ->where('certificate_template_id', $template->id)
                    ->lockForUpdate()
                    ->get(['recipient_name', 'nim'])
                    ->map(fn (Certificate $c): string => mb_strtolower(trim($c->recipient_name)).'|'.trim((string) $c->nim))
                    ->flip();

                $seq = $existingKeys->count();

                foreach ($members as $member) {
                    $name = trim((string) ($member->user?->name ?: $member->name));
                    $nim = trim((string) ($member->user?->nim ?: $member->nim));
                    if ($nim === '-') {
                        $nim = '';
                    }
                    $dedupeKey = mb_strtolower($name).'|'.$nim;
                    if ($name === '' || $existingKeys->has($dedupeKey)) {
                        $skipped++;

                        continue;
                    }

                    $divName = $member->prokerDivision?->name ?? 'Panitia';
                    $roleLabel = match ($member->level) {
                        ProkerMemberLevel::BphProker => $divName,
                        ProkerMemberLevel::Co => "Koordinator {$divName}",
                        default => "Anggota {$divName}",
                    };

                    $seq++;
                    $certNumber = $prefix !== ''
                        ? str_pad((string) $seq, 3, '0', STR_PAD_LEFT).'/'.ltrim($prefix, '/')
                        : null;

                    Certificate::query()->create([
                        'proker_id' => $proker->id,
                        'certificate_template_id' => $template->id,
                        'title' => trim($validated['title']),
                        'category' => $validated['category'],
                        'recipient_name' => $name,
                        'recipient_role' => $roleLabel,
                        'nim' => $nim !== '' ? $nim : null,
                        'institution' => 'Universitas Jember',
                        'recipient_email' => $member->user?->email,
                        'certificate_number' => $certNumber,
                        'file_path' => null,
                        'issued_at' => $validated['issued_at'] ?? now()->toDateString(),
                        'created_by' => $user?->id,
                    ]);

                    $existingKeys->put($dedupeKey, true);
                    $created++;
                }
            });
        });

        return redirect()->route('dashboard.admin.certificates.index', ['proker_id' => $proker->id])->with([
            'type' => $created > 0 ? 'success' : 'warning',
            'message' => $created > 0
                ? "Berhasil menerbitkan {$created} E-Sertifikat panitia {$proker->name} dari template \"{$template->name}\"".($skipped > 0 ? " ({$skipped} duplikat dilewati)." : '.')
                : "Semua panitia {$proker->name} sudah memiliki sertifikat untuk template ini ({$skipped} dilewati).",
            'certificates_tab' => 'list',
        ]);
    }

    public function syncFromPeriod(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->canManageAllFormsAndCertificates()) {
            abort(403, 'Hanya pengelola E-Sertifikat utama yang dapat menarik sertifikat pengurus periode.');
        }

        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'certificate_template_id' => ['required', 'exists:certificate_templates,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'number_prefix' => ['nullable', 'string', 'max:80'],
            'issued_at' => ['nullable', 'date'],
        ]);

        $period = Period::query()->findOrFail((int) $validated['period_id']);
        $template = CertificateTemplate::query()->findOrFail((int) $validated['certificate_template_id']);
        $this->authorizeTemplateScope($user, $template);

        $divisionIds = null;
        $selectedDivision = null;
        if (! empty($validated['division_id'])) {
            $selectedDivision = Division::query()->with('children:id,parent_id')->findOrFail((int) $validated['division_id']);
            $divisionIds = $selectedDivision->children->pluck('id')->push($selectedDivision->id)->unique()->all();
        }

        $assignments = PeriodUser::query()
            ->with(['user:id,name,nim,email', 'division:id,name,short_name,sort_order'])
            ->where('period_id', $period->id)
            ->when($divisionIds !== null, fn ($q) => $q->whereIn('division_id', $divisionIds))
            ->get()
            ->filter(fn (PeriodUser $assignment): bool => $assignment->user !== null)
            ->sortBy([
                fn (PeriodUser $a): int => (int) ($a->division?->sort_order ?? 999),
                fn (PeriodUser $a): int => $a->position instanceof DivisionPosition ? $a->position->priority() : 99,
                fn (PeriodUser $a): string => mb_strtolower((string) ($a->user?->name ?? '')),
            ])
            ->values();

        if ($assignments->isEmpty()) {
            $scopeLabel = $selectedDivision ? "divisi {$selectedDivision->name} pada {$period->name}" : $period->name;

            return redirect()->back()->withErrors([
                'certificate' => "Belum ada data pengurus terdaftar untuk {$scopeLabel}.",
            ]);
        }

        $prefix = trim((string) ($validated['number_prefix'] ?? ''));
        $created = 0;
        $skipped = 0;

        Cache::lock("cert-sync-period:{$period->id}:{$template->id}", 10)->block(5, function () use ($template, $assignments, $prefix, $validated, $user, &$created, &$skipped): void {
            DB::transaction(function () use ($template, $assignments, $prefix, $validated, $user, &$created, &$skipped): void {
                CertificateTemplate::query()->whereKey($template->id)->lockForUpdate()->first();

                $existingKeys = Certificate::query()
                    ->whereNull('proker_id')
                    ->where('certificate_template_id', $template->id)
                    ->lockForUpdate()
                    ->get(['recipient_name', 'nim'])
                    ->map(fn (Certificate $c): string => mb_strtolower(trim($c->recipient_name)).'|'.trim((string) $c->nim))
                    ->flip();

                $seq = $existingKeys->count();

                foreach ($assignments as $assignment) {
                    $name = trim((string) ($assignment->user?->name ?? ''));
                    $nim = trim((string) ($assignment->user?->nim ?? ''));
                    if ($nim === '-') {
                        $nim = '';
                    }

                    $dedupeKey = mb_strtolower($name).'|'.$nim;
                    if ($name === '' || $existingKeys->has($dedupeKey)) {
                        $skipped++;

                        continue;
                    }

                    $positionLabel = $assignment->position instanceof DivisionPosition
                        ? $assignment->position->label()
                        : trim((string) $assignment->position);
                    $divisionName = trim((string) ($assignment->division?->name ?? ''));

                    if ($positionLabel !== '' && $divisionName !== '') {
                        $roleLabel = "{$positionLabel} - {$divisionName}";
                    } elseif ($positionLabel !== '') {
                        $roleLabel = $positionLabel;
                    } elseif ($divisionName !== '') {
                        $roleLabel = $divisionName;
                    } else {
                        $roleLabel = 'Pengurus HIMATIF';
                    }

                    $seq++;
                    $certNumber = $prefix !== ''
                        ? str_pad((string) $seq, 3, '0', STR_PAD_LEFT).'/'.ltrim($prefix, '/')
                        : null;

                    Certificate::query()->create([
                        'proker_id' => null,
                        'certificate_template_id' => $template->id,
                        'title' => trim($validated['title']),
                        'category' => $validated['category'],
                        'recipient_name' => $name,
                        'recipient_role' => $roleLabel,
                        'nim' => $nim !== '' ? $nim : null,
                        'institution' => 'Universitas Jember',
                        'recipient_email' => $assignment->user?->email,
                        'certificate_number' => $certNumber,
                        'file_path' => null,
                        'issued_at' => $validated['issued_at'] ?? now()->toDateString(),
                        'created_by' => $user->id,
                    ]);

                    $existingKeys->put($dedupeKey, true);
                    $created++;
                }
            });
        });

        $scopeText = $selectedDivision ? "{$selectedDivision->name} ({$period->name})" : $period->name;

        return redirect()->route('dashboard.admin.certificates.index', ['category' => $validated['category']])->with([
            'type' => $created > 0 ? 'success' : 'warning',
            'message' => $created > 0
                ? "Berhasil menerbitkan {$created} E-Sertifikat pengurus {$scopeText} dari template \"{$template->name}\"".($skipped > 0 ? " ({$skipped} duplikat dilewati)." : '.')
                : "Semua pengurus {$scopeText} sudah memiliki sertifikat untuk template ini ({$skipped} dilewati).",
            'certificates_tab' => 'list',
        ]);
    }

    public function bulkImport(Request $request): RedirectResponse
    {
        $user = $request->user();
        $scopedProkerIds = $user && ! $user->canManageAllFormsAndCertificates()
            ? $user->managedBphProkerIds()
            : null;

        $validated = $request->validate([
            'proker_id' => [$scopedProkerIds !== null ? 'required' : 'nullable', 'exists:prokers,id'],
            'certificate_template_id' => ['required', 'exists:certificate_templates,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'default_role' => ['nullable', 'string', 'max:150'],
            'issued_at' => ['nullable', 'date'],
            'source' => ['required', Rule::in(['text', 'csv'])],
            'bulk_rows' => ['nullable', 'string', 'max:50000'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        if ($scopedProkerIds !== null && ! in_array((int) ($validated['proker_id'] ?? 0), $scopedProkerIds, true)) {
            abort(403, 'Anda hanya dapat mengimpor sertifikat untuk program kerja yang Anda kelola.');
        }

        $template = CertificateTemplate::query()->findOrFail((int) $validated['certificate_template_id']);
        $this->authorizeTemplateScope($user, $template);

        $rawContent = $validated['source'] === 'csv' && $request->hasFile('csv_file')
            ? (string) file_get_contents((string) $request->file('csv_file')?->getRealPath())
            : (string) ($validated['bulk_rows'] ?? '');

        $lines = preg_split('/\r\n|\r|\n/', trim($rawContent)) ?: [];
        $defaultRole = trim((string) ($validated['default_role'] ?? '')) ?: $validated['category'];

        $created = 0;
        $skipped = 0;
        $lockKey = 'cert-bulk:'.$template->id.':'.sha1($rawContent);

        Cache::lock($lockKey, 10)->block(5, function () use ($lines, $defaultRole, $template, $validated, $user, &$created, &$skipped): void {
            DB::transaction(function () use ($lines, $defaultRole, $template, $validated, $user, &$created, &$skipped): void {
                CertificateTemplate::query()->whereKey($template->id)->lockForUpdate()->first();

                $existingKeys = Certificate::query()
                    ->where('proker_id', $validated['proker_id'] ?? null)
                    ->where('certificate_template_id', $template->id)
                    ->lockForUpdate()
                    ->get(['recipient_name', 'nim'])
                    ->map(fn (Certificate $c): string => mb_strtolower(trim($c->recipient_name)).'|'.trim((string) $c->nim))
                    ->flip();

                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '') {
                        continue;
                    }

                    $delimiter = str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ',');
                    $cols = array_map('trim', str_getcsv($line, $delimiter));
                    $firstLower = mb_strtolower($cols[0] ?? '');
                    if (in_array($firstLower, ['nama', 'name', 'nama lengkap', 'recipient_name'], true)) {
                        continue;
                    }

                    $name = $cols[0] ?? '';
                    if ($name === '') {
                        $skipped++;

                        continue;
                    }

                    $nim = ($cols[1] ?? '') !== '' ? $cols[1] : null;
                    $dedupeKey = mb_strtolower($name).'|'.trim((string) ($nim ?? ''));
                    if ($existingKeys->has($dedupeKey)) {
                        $skipped++;

                        continue;
                    }

                    $role = ($cols[2] ?? '') !== '' ? $cols[2] : $defaultRole;
                    $institution = ($cols[3] ?? '') !== '' ? $cols[3] : null;
                    $email = ($cols[4] ?? '') !== '' && filter_var($cols[4], FILTER_VALIDATE_EMAIL) ? $cols[4] : null;
                    $certNumber = ($cols[5] ?? '') !== '' ? $cols[5] : null;

                    Certificate::query()->create([
                        'proker_id' => $validated['proker_id'] ?? null,
                        'certificate_template_id' => $template->id,
                        'title' => trim($validated['title']),
                        'category' => $validated['category'],
                        'recipient_name' => $name,
                        'recipient_role' => $role,
                        'nim' => $nim,
                        'institution' => $institution,
                        'recipient_email' => $email,
                        'certificate_number' => $certNumber,
                        'file_path' => null,
                        'issued_at' => $validated['issued_at'] ?? now()->toDateString(),
                        'created_by' => $user?->id,
                    ]);

                    $existingKeys->put($dedupeKey, true);
                    $created++;
                }
            });
        });

        if ($created === 0) {
            return redirect()->back()->withErrors([
                'certificate' => 'Tidak ada baris penerima valid yang ditemukan untuk diimpor.',
            ]);
        }

        return redirect()->route('dashboard.admin.certificates.index')->with([
            'type' => 'success',
            'message' => "Berhasil menerbitkan {$created} E-Sertifikat massal menggunakan template \"{$template->name}\"".($skipped > 0 ? " ({$skipped} baris kosong dilewati)." : '.'),
            'certificates_tab' => 'list',
        ]);
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'certificate_ids' => ['required', 'array', 'min:1'],
            'certificate_ids.*' => ['integer', 'exists:certificates,id'],
        ], [
            'certificate_ids.required' => 'Pilih minimal satu sertifikat yang akan dihapus.',
        ]);

        $certificates = Certificate::query()
            ->whereIn('id', $validated['certificate_ids'])
            ->get();

        $deleted = 0;
        foreach ($certificates as $certificate) {
            $this->authorizeCertificateScope($request->user(), $certificate);

            if ($certificate->file_path) {
                Storage::disk('public')->delete($certificate->file_path);
            }

            $certificate->delete();
            $deleted++;
        }

        return redirect()->route('dashboard.admin.certificates.index', ['tab' => 'list'])->with([
            'type' => 'success',
            'message' => "Berhasil menghapus {$deleted} E-Sertifikat terpilih.",
            'certificates_tab' => 'list',
        ]);
    }

    public function destroy(Request $request, Certificate $certificate): RedirectResponse
    {
        $this->authorizeCertificateScope($request->user(), $certificate);

        if ($certificate->file_path) {
            Storage::disk('public')->delete($certificate->file_path);
        }

        $certificate->delete();

        return redirect()->route('dashboard.admin.certificates.index')->with([
            'type' => 'success',
            'message' => 'E-Sertifikat berhasil dihapus.',
            'certificates_tab' => 'list',
        ]);
    }

    private function authorizeCertificateScope(?User $user, Certificate $certificate): void
    {
        if ($user && ! $user->canManageAllFormsAndCertificates()) {
            abort_unless(
                $certificate->proker_id !== null && in_array((int) $certificate->proker_id, $user->managedBphProkerIds(), true),
                403,
                'Anda hanya dapat mengelola e-sertifikat milik program kerja Anda.'
            );
        }
    }

    private function authorizeTemplateScope(?User $user, CertificateTemplate $template): void
    {
        if ($user && ! $user->canManageAllFormsAndCertificates()) {
            abort_unless(
                $template->proker_id !== null && in_array((int) $template->proker_id, $user->managedBphProkerIds(), true),
                403,
                'Anda hanya dapat mengelola template e-sertifikat milik program kerja Anda.'
            );
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function parseLayoutJson(?string $json): array
    {
        $defaults = CertificateTemplate::defaultLayoutConfig();
        if (! filled($json)) {
            return $defaults;
        }

        $decoded = json_decode((string) $json, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $result = [];
        foreach ($defaults as $slot => $slotDefaults) {
            $input = isset($decoded[$slot]) && is_array($decoded[$slot]) ? $decoded[$slot] : [];
            $fontFamily = (string) ($input['font_family'] ?? $slotDefaults['font_family']);
            if (! array_key_exists($fontFamily, CertificateTemplate::FONT_OPTIONS)) {
                $fontFamily = $slotDefaults['font_family'];
            }
            $color = (string) ($input['color'] ?? $slotDefaults['color']);
            if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
                $color = $slotDefaults['color'];
            }
            $align = (string) ($input['align'] ?? $slotDefaults['align']);
            if (! in_array($align, ['left', 'center', 'right'], true)) {
                $align = 'center';
            }

            $result[$slot] = [
                'enabled' => (bool) ($input['enabled'] ?? $slotDefaults['enabled']),
                'x' => max(0, min(100, (float) ($input['x'] ?? $slotDefaults['x']))),
                'y' => max(0, min(100, (float) ($input['y'] ?? $slotDefaults['y']))),
                'max_width' => max(15, min(95, (float) ($input['max_width'] ?? $slotDefaults['max_width']))),
                'font_family' => $fontFamily,
                'font_size' => max(12, min(180, (int) ($input['font_size'] ?? $slotDefaults['font_size']))),
                'font_weight' => in_array((string) ($input['font_weight'] ?? $slotDefaults['font_weight']), ['400', '500', '600', '700'], true)
                    ? (string) $input['font_weight']
                    : $slotDefaults['font_weight'],
                'color' => $color,
                'align' => $align,
            ];
        }

        return $result;
    }
}
