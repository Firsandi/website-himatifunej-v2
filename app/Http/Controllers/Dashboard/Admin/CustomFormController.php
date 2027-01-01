<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\ProkerAssignmentStatus;
use App\Http\Controllers\Controller;
use App\Models\CustomForm;
use App\Models\CustomFormAnswer;
use App\Models\CustomFormField;
use App\Models\CustomFormSubmission;
use App\Models\Election;
use App\Models\Period;
use App\Models\Proker;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SimpleXlsxExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomFormController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManageAll = (bool) $user?->canManageAllFormsAndCertificates();
        $managedBphProkerIds = $user && ! $canManageAll ? $user->managedBphProkerIds() : [];
        $scopedProkerIds = $this->scopedProkerIds($user);

        $search = trim((string) $request->query('q', ''));
        $prokerId = $request->query('proker_id');

        $forms = CustomForm::query()
            ->with(['proker:id,name,slug', 'creator:id,name'])
            ->withCount(['fields', 'submissions'])
            ->when(! $canManageAll, function ($q) use ($user, $managedBphProkerIds): void {
                $q->where(function ($sub) use ($user, $managedBphProkerIds): void {
                    $sub->where('created_by', $user?->id);
                    if ($managedBphProkerIds !== []) {
                        $sub->orWhereIn('proker_id', $managedBphProkerIds);
                    }
                });
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($prokerId, fn ($q) => $q->where('proker_id', (int) $prokerId))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $activePeriodId = Period::query()->where('is_active', true)->value('id');
        $prokers = Proker::query()
            ->when($scopedProkerIds !== null, fn ($q) => $q->whereIn('id', $scopedProkerIds))
            ->when($activePeriodId !== null, function ($q) use ($activePeriodId, $prokerId): void {
                $q->where(function ($sub) use ($activePeriodId, $prokerId): void {
                    $sub->where('period_id', $activePeriodId)
                        ->orWhereNull('period_id')
                        ->when($prokerId, fn ($inner) => $inner->orWhere('id', (int) $prokerId));
                });
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $pendingProkerLinkCount = $user?->canManageCriticalSystem()
            ? CustomForm::query()->whereNotNull('proker_id')->where('proker_link_status', 'pending')->count()
            : 0;

        return view('dashboard.admin.forms.index', compact('forms', 'search', 'prokerId', 'prokers', 'pendingProkerLinkCount'));
    }

    public function create(Request $request): View
    {
        $scopedProkerIds = $this->scopedProkerIds($request->user());
        $template = (string) $request->query('template', 'blank');
        $preset = $this->templatePreset($template);
        $defaultProkerId = $request->query('proker_id')
            ? (int) $request->query('proker_id')
            : ($scopedProkerIds !== null && count($scopedProkerIds) === 1 ? $scopedProkerIds[0] : null);

        $canManagePemilu = (bool) $request->user()?->canManagePemilu();
        $activePeriodId = Period::query()->where('is_active', true)->value('id');
        $prokers = Proker::query()
            ->when($scopedProkerIds !== null, fn ($q) => $q->whereIn('id', $scopedProkerIds))
            ->when($activePeriodId !== null, function ($q) use ($activePeriodId, $defaultProkerId): void {
                $q->where(function ($sub) use ($activePeriodId, $defaultProkerId): void {
                    $sub->where('period_id', $activePeriodId)
                        ->orWhereNull('period_id')
                        ->when($defaultProkerId, fn ($inner) => $inner->orWhere('id', $defaultProkerId));
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'timeline', 'is_timeline_open']);

        if ($defaultProkerId === null && $template === 'pemilu' && $canManagePemilu) {
            $pemiluProker = $prokers->first(fn (Proker $p): bool => $this->isPemiluProker($p));
            $defaultProkerId = $pemiluProker?->id;
        }

        $defaultElectionId = $canManagePemilu
            ? Election::query()->orderByDesc('is_active')->orderByDesc('year')->value('id')
            : null;

        return view('dashboard.admin.forms.builder', [
            'form' => new CustomForm([
                'proker_id' => $defaultProkerId,
                'election_id' => $canManagePemilu ? ($preset['election_id'] ?? null) : null,
                'title' => $preset['title'],
                'description' => $preset['description'],
                'accent_color' => $preset['accent_color'],
                'is_active' => true,
            ]),
            'fieldTypes' => CustomFormField::TYPES,
            'electionRoles' => CustomFormField::ELECTION_ROLES,
            'accentColors' => CustomForm::ACCENT_COLORS,
            'prokers' => $prokers,
            'prokerMeta' => $this->buildProkerMeta($prokers),
            'canManagePemilu' => $canManagePemilu,
            'defaultElectionId' => $defaultElectionId,
            'initialFields' => $preset['fields'],
        ]);
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        $validated = $this->validateForm($request);
        $prokerId = ! empty($validated['proker_id']) ? (int) $validated['proker_id'] : null;
        $this->authorizeProkerScope($user, $prokerId);
        $resolvedElectionId = $this->resolveElectionId($user, $validated);
        $this->authorizeElectionLink($user, $resolvedElectionId);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : $this->generateUniqueSlug($validated['title']);

        $bannerPath = $request->hasFile('banner_image')
            ? $request->file('banner_image')->store('forms/banners', 'public')
            : null;

        $canAutoApprove = (bool) $user?->canManageCriticalSystem();
        $prokerLinkStatus = null;
        $pendingTimelinePayload = null;

        if ($prokerId !== null) {
            if ($canAutoApprove) {
                $prokerLinkStatus = 'approved';
            } else {
                $prokerLinkStatus = 'pending';
                $pendingTimelinePayload = $this->extractProkerTimelinePayload($request);
            }
        }

        $form = DB::transaction(function () use ($validated, $request, $slug, $bannerPath, $resolvedElectionId, $prokerId, $canAutoApprove, $prokerLinkStatus, $pendingTimelinePayload, $user): CustomForm {
            $form = CustomForm::query()->create([
                'proker_id' => $prokerId,
                'proker_link_status' => $prokerLinkStatus,
                'proker_link_approved_by' => ($prokerId !== null && $canAutoApprove) ? $user?->id : null,
                'proker_link_approved_at' => ($prokerId !== null && $canAutoApprove) ? now() : null,
                'pending_proker_timeline' => $pendingTimelinePayload,
                'election_id' => $resolvedElectionId,
                'title' => $validated['title'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'banner_image' => $bannerPath,
                'accent_color' => $validated['accent_color'] ?? '#910E19',
                'success_message' => $validated['success_message'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'opens_at' => $validated['opens_at'] ?? null,
                'closes_at' => $validated['closes_at'] ?? null,
                'max_responses' => $validated['max_responses'] ?? null,
                'prevent_duplicate_by' => filled($validated['prevent_duplicate_by'] ?? null) ? $validated['prevent_duplicate_by'] : null,
                'google_sheet_webhook_url' => $validated['google_sheet_webhook_url'] ?? null,
                'created_by' => $user?->id,
            ]);

            $this->syncFields($form, $validated['fields']);
            if ($canAutoApprove) {
                $this->syncLinkedProkerTimeline($request, $prokerId);
            }

            return $form;
        });

        if ($prokerLinkStatus === 'pending' && $user) {
            $notifications->notifyFormProkerLinkSubmitted($form, $user);
        }

        $msg = $prokerLinkStatus === 'pending'
            ? 'Formulir berhasil dibuat! Pengajuan penayangan di halaman Proker telah dikirim ke PEMTEK untuk di-ACC.'
            : 'Formulir berhasil dibuat! Link publik: '.$form->publicUrl();

        return redirect()->route('dashboard.admin.forms.edit', $form)->with([
            'type' => 'success',
            'message' => $msg,
        ]);
    }

    public function edit(Request $request, CustomForm $customForm): View
    {
        $this->authorizeFormAccess($request->user(), $customForm);
        $scopedProkerIds = $this->scopedProkerIds($request->user());
        $customForm->load('fields')->loadCount('submissions');

        $initialFields = $customForm->fields->map(fn (CustomFormField $field): array => [
            'id' => $field->id,
            'label' => $field->label,
            'description' => $field->description ?? '',
            'type' => $field->type,
            'election_role' => $field->election_role ?? '',
            'options' => $field->options ?? [],
            'is_required' => (bool) $field->is_required,
        ])->values()->all();

        $canManagePemilu = (bool) $request->user()?->canManagePemilu();
        $activePeriodId = Period::query()->where('is_active', true)->value('id');
        $prokers = Proker::query()
            ->when($scopedProkerIds !== null, fn ($q) => $q->whereIn('id', $scopedProkerIds))
            ->when($activePeriodId !== null, function ($q) use ($activePeriodId, $customForm): void {
                $q->where(function ($sub) use ($activePeriodId, $customForm): void {
                    $sub->where('period_id', $activePeriodId)
                        ->orWhereNull('period_id')
                        ->when($customForm->proker_id, fn ($inner) => $inner->orWhere('id', $customForm->proker_id));
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'timeline', 'is_timeline_open']);
        $defaultElectionId = $canManagePemilu
            ? ($customForm->election_id ?: Election::query()->orderByDesc('is_active')->orderByDesc('year')->value('id'))
            : null;

        return view('dashboard.admin.forms.builder', [
            'form' => $customForm,
            'fieldTypes' => CustomFormField::TYPES,
            'electionRoles' => CustomFormField::ELECTION_ROLES,
            'accentColors' => CustomForm::ACCENT_COLORS,
            'prokers' => $prokers,
            'prokerMeta' => $this->buildProkerMeta($prokers),
            'canManagePemilu' => $canManagePemilu,
            'defaultElectionId' => $defaultElectionId,
            'initialFields' => $initialFields,
        ]);
    }

    public function update(Request $request, CustomForm $customForm, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeFormAccess($user, $customForm);
        $validated = $this->validateForm($request, $customForm);
        $prokerId = ! empty($validated['proker_id']) ? (int) $validated['proker_id'] : null;
        $this->authorizeProkerScope($user, $prokerId);
        $resolvedElectionId = $this->resolveElectionId($user, $validated);
        $this->authorizeElectionLink($user, $resolvedElectionId, $customForm->election_id);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : $customForm->slug;

        $bannerPath = $customForm->banner_image;
        if ($request->boolean('remove_banner') && $bannerPath) {
            Storage::disk('public')->delete($bannerPath);
            $bannerPath = null;
        }
        if ($request->hasFile('banner_image')) {
            if ($bannerPath) {
                Storage::disk('public')->delete($bannerPath);
            }
            $bannerPath = $request->file('banner_image')->store('forms/banners', 'public');
        }

        $canAutoApprove = (bool) $user?->canManageCriticalSystem();
        $prokerLinkStatus = $customForm->proker_link_status;
        $prokerLinkNote = $customForm->proker_link_note;
        $approvedBy = $customForm->proker_link_approved_by;
        $approvedAt = $customForm->proker_link_approved_at;
        $pendingTimelinePayload = $customForm->pending_proker_timeline;
        $shouldNotifyPemtek = false;

        if ($prokerId === null) {
            $prokerLinkStatus = null;
            $prokerLinkNote = null;
            $approvedBy = null;
            $approvedAt = null;
            $pendingTimelinePayload = null;
        } elseif ($canAutoApprove) {
            $prokerLinkStatus = 'approved';
            $prokerLinkNote = null;
            $approvedBy = $user?->id;
            $approvedAt = now();
            $pendingTimelinePayload = null;
        } else {
            $prokerChanged = (int) $customForm->proker_id !== $prokerId;
            $requestedTimeline = $request->boolean('sync_proker_timeline');
            if ($prokerChanged || $requestedTimeline || $customForm->proker_link_status !== 'approved') {
                $prokerLinkStatus = 'pending';
                $prokerLinkNote = null;
                $approvedBy = null;
                $approvedAt = null;
                if ($requestedTimeline) {
                    $pendingTimelinePayload = $this->extractProkerTimelinePayload($request);
                } elseif ($prokerChanged) {
                    $pendingTimelinePayload = null;
                }
                $shouldNotifyPemtek = true;
            }
        }

        DB::transaction(function () use ($customForm, $validated, $request, $slug, $bannerPath, $resolvedElectionId, $prokerId, $prokerLinkStatus, $prokerLinkNote, $approvedBy, $approvedAt, $pendingTimelinePayload, $canAutoApprove): void {
            $customForm->update([
                'proker_id' => $prokerId,
                'proker_link_status' => $prokerLinkStatus,
                'proker_link_note' => $prokerLinkNote,
                'proker_link_approved_by' => $approvedBy,
                'proker_link_approved_at' => $approvedAt,
                'pending_proker_timeline' => $pendingTimelinePayload,
                'election_id' => $resolvedElectionId,
                'title' => $validated['title'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'banner_image' => $bannerPath,
                'accent_color' => $validated['accent_color'] ?? '#910E19',
                'success_message' => $validated['success_message'] ?? null,
                'is_active' => $request->boolean('is_active'),
                'opens_at' => $validated['opens_at'] ?? null,
                'closes_at' => $validated['closes_at'] ?? null,
                'max_responses' => $validated['max_responses'] ?? null,
                'prevent_duplicate_by' => filled($validated['prevent_duplicate_by'] ?? null) ? $validated['prevent_duplicate_by'] : null,
                'google_sheet_webhook_url' => $validated['google_sheet_webhook_url'] ?? null,
            ]);

            $this->syncFields($customForm, $validated['fields']);
            if ($canAutoApprove) {
                $this->syncLinkedProkerTimeline($request, $prokerId);
            }
        });

        if ($shouldNotifyPemtek && $user) {
            $notifications->notifyFormProkerLinkSubmitted($customForm->fresh(), $user);
        }

        return redirect()->route('dashboard.admin.forms.edit', $customForm)->with([
            'type' => 'success',
            'message' => $shouldNotifyPemtek
                ? 'Formulir diperbarui & pengajuan penayangan di halaman Proker dikirim ke PEMTEK untuk di-ACC.'
                : 'Formulir berhasil diperbarui.',
        ]);
    }

    public function approveProkerLink(Request $request, CustomForm $customForm, NotificationService $notifications): RedirectResponse
    {
        abort_unless($request->user()?->canManageCriticalSystem(), 403);
        abort_unless($customForm->proker_id !== null, 422, 'Formulir ini tidak ditautkan ke proker.');

        DB::transaction(function () use ($customForm, $request): void {
            $locked = CustomForm::query()->whereKey($customForm->id)->lockForUpdate()->firstOrFail();
            $pendingTimeline = is_array($locked->pending_proker_timeline) ? $locked->pending_proker_timeline : null;

            $locked->update([
                'proker_link_status' => 'approved',
                'proker_link_note' => null,
                'proker_link_approved_by' => $request->user()?->id,
                'proker_link_approved_at' => now(),
                'pending_proker_timeline' => null,
            ]);

            if ($pendingTimeline !== null && $locked->proker_id) {
                $proker = Proker::query()->find($locked->proker_id);
                if ($proker) {
                    $proker->update([
                        'timeline' => $pendingTimeline['timeline'] ?? [],
                        'is_timeline_open' => (bool) ($pendingTimeline['is_timeline_open'] ?? false),
                    ]);
                }
            }
        });

        $notifications->notifyFormProkerLinkReviewed($customForm->fresh(), $request->user(), 'approved');

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Formulir \"{$customForm->title}\" disetujui dan sekarang tayang di halaman publik Proker.",
        ]);
    }

    public function rejectProkerLink(Request $request, CustomForm $customForm, NotificationService $notifications): RedirectResponse
    {
        abort_unless($request->user()?->canManageCriticalSystem(), 403);
        abort_unless($customForm->proker_id !== null, 422, 'Formulir ini tidak ditautkan ke proker.');

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => 'Catatan revisi wajib diisi saat menolak penayangan form proker.',
        ]);

        $customForm->update([
            'proker_link_status' => 'rejected',
            'proker_link_note' => trim($validated['note']),
            'proker_link_approved_by' => null,
            'proker_link_approved_at' => null,
            'pending_proker_timeline' => null,
        ]);

        $notifications->notifyFormProkerLinkReviewed($customForm->fresh(), $request->user(), 'rejected', trim($validated['note']));

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Permintaan revisi untuk formulir \"{$customForm->title}\" telah dikirim ke pembuat.",
        ]);
    }

    public function responses(Request $request, CustomForm $customForm): View
    {
        $this->authorizeFormAccess($request->user(), $customForm);
        $customForm->load(['fields', 'proker']);
        $submissions = $customForm->submissions()
            ->with('answers')
            ->paginate(20);

        $allSubmissions = $customForm->submissions()->with('answers')->get();
        $totalResponses = $allSubmissions->count();
        $summary = [];

        foreach ($customForm->fields as $field) {
            if (! $field->hasOptions()) {
                continue;
            }

            $counts = [];
            foreach ($field->options ?? [] as $opt) {
                $counts[$opt] = 0;
            }

            $answeredCount = 0;
            foreach ($allSubmissions as $sub) {
                $ans = $sub->answers->firstWhere('field_id', $field->id);
                if (! $ans || $ans->value === null || $ans->value === '') {
                    continue;
                }

                $answeredCount++;
                if ($field->type === 'checkbox') {
                    $decoded = json_decode($ans->value, true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $val) {
                            $counts[$val] = ($counts[$val] ?? 0) + 1;
                        }
                    }
                } else {
                    $counts[$ans->value] = ($counts[$ans->value] ?? 0) + 1;
                }
            }

            $summary[] = [
                'label' => $field->label,
                'type' => CustomFormField::TYPES[$field->type] ?? $field->type,
                'answered' => $answeredCount,
                'counts' => $counts,
            ];
        }

        $tsvLines = [];
        $tsvHeader = ['No', 'Waktu Submit (WIB)'];
        foreach ($customForm->fields as $field) {
            $tsvHeader[] = str_replace(["\t", "\r", "\n"], ' ', $field->label);
        }
        $tsvLines[] = implode("\t", $tsvHeader);

        foreach ($allSubmissions as $idx => $sub) {
            $answersByField = $sub->answers->keyBy('field_id');
            $cols = [
                (string) ($idx + 1),
                $sub->submitted_at?->format('Y-m-d H:i:s') ?? '-',
            ];
            foreach ($customForm->fields as $field) {
                $ans = $answersByField->get($field->id);
                $val = $ans ? $ans->formattedValue($customForm->id) : '-';
                $cols[] = $this->sanitizeSpreadsheetCell(str_replace(["\t", "\r", "\n"], ' ', $val));
            }
            $tsvLines[] = implode("\t", $cols);
        }
        $tsvPayload = implode("\n", $tsvLines);

        return view('dashboard.admin.forms.responses', compact('customForm', 'submissions', 'summary', 'totalResponses', 'tsvPayload'));
    }

    public function exportResponses(Request $request, CustomForm $customForm, SimpleXlsxExportService $xlsx): StreamedResponse
    {
        $this->authorizeFormAccess($request->user(), $customForm);
        $format = strtolower((string) $request->query('format', 'csv'));
        $customForm->load('fields');
        $fields = $customForm->fields;
        $submissions = $customForm->submissions()->with('answers')->get();
        $timestamp = now()->format('Ymd-His');

        if ($format === 'json') {
            $filename = "responden-{$customForm->slug}-{$timestamp}.json";
            $payload = $submissions->map(function (CustomFormSubmission $submission) use ($fields, $customForm): array {
                $answersByField = $submission->answers->keyBy('field_id');
                $row = ['submitted_at' => $submission->submitted_at?->toIso8601String()];
                foreach ($fields as $field) {
                    $ans = $answersByField->get($field->id);
                    $row[$field->label] = $ans ? $ans->formattedValue($customForm->id) : null;
                }

                return $row;
            })->values()->all();

            return response()->streamDownload(function () use ($payload): void {
                echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }, $filename, ['Content-Type' => 'application/json; charset=UTF-8']);
        }

        if ($format === 'excel' || $format === 'xlsx') {
            $headers = ['No', 'Waktu Submit (WIB)'];
            foreach ($fields as $field) {
                $headers[] = $field->label;
            }

            $rows = [];
            foreach ($submissions as $index => $submission) {
                $answersByField = $submission->answers->keyBy('field_id');
                $row = [
                    ['value' => $index + 1, 'type' => 'int'],
                    $submission->submitted_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-',
                ];
                foreach ($fields as $field) {
                    $ans = $answersByField->get($field->id);
                    $row[] = $ans ? $ans->formattedValue($customForm->id) : '-';
                }
                $rows[] = $row;
            }

            $totalRow = array_fill(0, count($headers), '');
            $totalRow[1] = 'TOTAL RESPONDEN: '.count($rows);

            return $xlsx->download(
                filename: "responden-{$customForm->slug}-{$timestamp}.xlsx",
                sheetTitle: 'Responden Form',
                reportHeading: 'DATA RESPONDEN FORMULIR: '.Str::upper($customForm->title),
                metaLines: [
                    'Diekspor pada: '.now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                    'Jumlah Responden: '.count($rows).' | Slug: '.$customForm->slug,
                ],
                headers: $headers,
                rows: $rows,
                totalRow: $totalRow,
            );
        }

        $filename = "responden-{$customForm->slug}-{$timestamp}.csv";

        return response()->streamDownload(function () use ($fields, $submissions, $customForm): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $headers = ['No', 'Waktu Submit (WIB)'];
            foreach ($fields as $field) {
                $headers[] = $field->label;
            }
            fputcsv($handle, $headers);

            foreach ($submissions as $index => $submission) {
                $answersByField = $submission->answers->keyBy('field_id');
                $row = [
                    $index + 1,
                    $submission->submitted_at?->format('Y-m-d H:i:s') ?? '-',
                ];
                foreach ($fields as $field) {
                    $answer = $answersByField->get($field->id);
                    $row[] = $this->sanitizeSpreadsheetCell($answer ? $answer->formattedValue($customForm->id) : '-');
                }
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroySubmission(Request $request, CustomForm $customForm, CustomFormSubmission $submission): RedirectResponse
    {
        $this->authorizeFormAccess($request->user(), $customForm);
        abort_unless($submission->custom_form_id === $customForm->id, 404);

        foreach ($submission->answers as $answer) {
            $answer->deleteStoredFile();
        }

        $submission->delete();

        return redirect()->route('dashboard.admin.forms.responses', $customForm)->with([
            'type' => 'success',
            'message' => 'Respon berhasil dihapus.',
        ]);
    }

    public function downloadAnswerFile(Request $request, CustomForm $customForm, CustomFormAnswer $answer): StreamedResponse
    {
        $this->authorizeFormAccess($request->user(), $customForm);

        $answer->loadMissing('submission:id,custom_form_id');
        abort_unless(
            $answer->submission && (int) $answer->submission->custom_form_id === (int) $customForm->id,
            404
        );

        $disk = $answer->resolveFileDisk();
        abort_unless($disk !== null, 404, 'File lampiran tidak ditemukan.');

        $filename = basename((string) $answer->file_path);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $headers = ['X-Content-Type-Options' => 'nosniff'];

        if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            return Storage::disk($disk)->response($answer->file_path, $filename, $headers);
        }

        return Storage::disk($disk)->download($answer->file_path, $filename, $headers);
    }

    public function destroy(Request $request, CustomForm $customForm): RedirectResponse
    {
        $this->authorizeFormAccess($request->user(), $customForm);

        $customForm->load('submissions.answers');
        foreach ($customForm->submissions as $submission) {
            foreach ($submission->answers as $answer) {
                $answer->deleteStoredFile();
            }
        }

        if ($customForm->banner_image) {
            Storage::disk('public')->delete($customForm->banner_image);
        }

        $customForm->delete();

        return redirect()->route('dashboard.admin.forms.index')->with([
            'type' => 'success',
            'message' => 'Formulir berhasil dihapus.',
        ]);
    }

    /**
     * @return array<int, int>|null
     */
    private function scopedProkerIds(?User $user): ?array
    {
        if (! $user || $user->canManageAllFormsAndCertificates()) {
            return null;
        }

        $bphProkerIds = $user->managedBphProkerIds();
        $memberProkerIds = $user->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($user)
            ->whereHas('proker', fn ($q) => $q->where('status', true))
            ->pluck('proker_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($bphProkerIds, $memberProkerIds)));
    }

    private function authorizeProkerScope(?User $user, mixed $prokerId): void
    {
        if ($prokerId === null || $prokerId === '') {
            return;
        }

        $scoped = $this->scopedProkerIds($user);
        if ($scoped === null) {
            return;
        }

        abort_unless(
            in_array((int) $prokerId, $scoped, true),
            403,
            'Anda hanya dapat menautkan formulir ke program kerja yang Anda ikuti.'
        );
    }

    private function authorizeFormAccess(?User $user, CustomForm $customForm): void
    {
        if (! $user) {
            abort(403);
        }

        if ($user->canManageAllFormsAndCertificates()) {
            return;
        }

        if ((int) $customForm->created_by === (int) $user->id) {
            return;
        }

        if ($customForm->proker_id !== null && in_array((int) $customForm->proker_id, $user->managedBphProkerIds(), true)) {
            return;
        }

        abort(403, 'Anda hanya dapat mengelola formulir buatan Anda sendiri atau formulir proker yang Anda pimpin.');
    }

    private function authorizeElectionLink(?User $user, mixed $electionId, ?int $existingElectionId = null): void
    {
        $requestedId = $electionId !== null && $electionId !== '' ? (int) $electionId : null;
        if ($requestedId === null || $requestedId === $existingElectionId) {
            return;
        }

        abort_unless(
            $user && $user->canManagePemilu(),
            403,
            'Hanya panitia Pemilu, BPH Umum, atau Admin yang dapat menautkan formulir ke Pemilu.'
        );
    }

    private function templatePreset(string $template): array
    {
        return match ($template) {
            'event' => [
                'title' => 'Pendaftaran Peserta Event HIMATIF',
                'description' => 'Silakan lengkapi data diri di bawah ini untuk mendaftar kegiatan.',
                'accent_color' => '#910E19',
                'fields' => [
                    ['id' => null, 'label' => 'Nama Lengkap', 'description' => '', 'type' => 'short_text', 'options' => [], 'is_required' => true],
                    ['id' => null, 'label' => 'NIM', 'description' => 'Contoh: 232410101001', 'type' => 'short_text', 'options' => [], 'is_required' => true],
                    ['id' => null, 'label' => 'Email Aktif', 'description' => '', 'type' => 'email', 'options' => [], 'is_required' => true],
                    ['id' => null, 'label' => 'Angkatan', 'description' => '', 'type' => 'select', 'options' => ['2023', '2024', '2025', '2026'], 'is_required' => true],
                    ['id' => null, 'label' => 'Upload Bukti Follow / KTM', 'description' => 'Format JPG/PNG/PDF maks 5MB', 'type' => 'file', 'options' => [], 'is_required' => true],
                ],
            ],
            'oprek' => [
                'title' => 'Open Recruitment Pengurus HIMATIF',
                'description' => 'Formulir pendaftaran calon pengurus baru HIMATIF FASILKOM UNEJ.',
                'accent_color' => '#002F49',
                'fields' => [
                    ['id' => null, 'label' => 'Nama Lengkap', 'description' => '', 'type' => 'short_text', 'options' => [], 'is_required' => true],
                    ['id' => null, 'label' => 'NIM', 'description' => '', 'type' => 'short_text', 'options' => [], 'is_required' => true],
                    ['id' => null, 'label' => 'Divisi Pilihan Utama', 'description' => '', 'type' => 'radio', 'options' => ['PSDM', 'LITBANG', 'HUMAS', 'MEDIATEK'], 'is_required' => true],
                    ['id' => null, 'label' => 'Keahlian / Minat', 'description' => 'Boleh pilih lebih dari satu', 'type' => 'checkbox', 'options' => ['Web / Mobile Dev', 'Desain Grafis / UI UX', 'Public Speaking / MC', 'Konten & Media Sosial'], 'is_required' => false],
                    ['id' => null, 'label' => 'Motivasi Bergabung', 'description' => '', 'type' => 'long_text', 'options' => [], 'is_required' => true],
                    ['id' => null, 'label' => 'Upload CV / Portofolio (PDF)', 'description' => 'Maksimal 5MB', 'type' => 'file', 'options' => [], 'is_required' => true],
                ],
            ],
            'survei' => [
                'title' => 'Survei Kepuasan & Aspirasi Mahasiswa TI',
                'description' => 'Bantu kami meningkatkan kualitas program kerja dan layanan HIMATIF.',
                'accent_color' => '#0F766E',
                'fields' => [
                    ['id' => null, 'label' => 'Seberapa puas Anda dengan kegiatan HIMATIF?', 'description' => '', 'type' => 'radio', 'options' => ['Sangat Puas', 'Puas', 'Cukup', 'Kurang Puas'], 'is_required' => true],
                    ['id' => null, 'label' => 'Topik Kegiatan yang Paling Diminati', 'description' => 'Pilih satu atau lebih', 'type' => 'checkbox', 'options' => ['Workshop Coding', 'UI/UX Design', 'Karir & Magang', 'Lomba / Hackathon'], 'is_required' => true],
                    ['id' => null, 'label' => 'Saran & Masukan', 'description' => '', 'type' => 'long_text', 'options' => [], 'is_required' => false],
                ],
            ],
            'pemilu' => [
                'title' => 'Konfirmasi Mode Pemilu HIMATIF',
                'description' => 'Pilih metode pemungutan suara Anda: Online (token dikirim otomatis ke email UNEJ 1 jam sebelum voting) atau Offline (datang langsung ke bilik TPS tanpa token email).',
                'accent_color' => '#002F49',
                'election_id' => Election::query()->orderByDesc('is_active')->orderByDesc('year')->value('id'),
                'fields' => [
                    ['id' => null, 'label' => 'Nama Lengkap', 'description' => '', 'type' => 'short_text', 'election_role' => '', 'options' => [], 'is_required' => true],
                    ['id' => null, 'label' => 'NIM Mahasiswa TI', 'description' => 'Contoh: 242410102056 (khusus mahasiswa TI Aktif)', 'type' => 'short_text', 'election_role' => 'nim', 'options' => [], 'is_required' => true],
                    ['id' => null, 'label' => 'Metode Pemilihan', 'description' => 'Pilih Online untuk vote dari mana saja, atau Offline untuk coblos langsung di TPS.', 'type' => 'radio', 'election_role' => 'voting_mode', 'options' => ['Online (Vote dari mana saja via Email Token)', 'Offline (Datang langsung ke TPS)'], 'is_required' => true],
                ],
            ],
            default => [
                'title' => '',
                'description' => '',
                'accent_color' => '#910E19',
                'fields' => [
                    ['id' => null, 'label' => 'Nama Lengkap', 'description' => '', 'type' => 'short_text', 'options' => [], 'is_required' => true],
                ],
            ],
        };
    }

    private function validateForm(Request $request, ?CustomForm $existing = null): array
    {
        if ($request->filled('slug')) {
            $request->merge([
                'slug' => Str::slug((string) $request->input('slug')),
            ]);
        }

        $slugRule = [
            'nullable',
            'string',
            'max:100',
            'regex:/^[A-Za-z0-9_-]+$/',
            Rule::unique('custom_forms', 'slug')->ignore($existing?->id),
        ];

        $validated = $request->validate([
            'proker_id' => ['nullable', 'exists:prokers,id'],
            'election_id' => ['nullable', 'exists:elections,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => $slugRule,
            'description' => ['nullable', 'string'],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'success_message' => ['nullable', 'string', 'max:1000'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
            'max_responses' => ['nullable', 'integer', 'min:1'],
            'prevent_duplicate_by' => ['nullable', 'in:nim,email'],
            'google_sheet_webhook_url' => ['nullable', 'url', 'max:1000', 'regex:/^https:\/\/script\.google\.com\/macros\/s\/[A-Za-z0-9_-]+\/exec$/i'],
            'fields_json' => ['required', 'string'],
        ], [
            'title.required' => 'Judul formulir wajib diisi.',
            'slug.regex' => 'Slug hanya boleh huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'slug.unique' => 'Slug formulir sudah digunakan.',
            'banner_image.uploaded' => 'Banner gagal diunggah (ukuran file melebihi batas server). Gunakan gambar maks 5 MB.',
            'banner_image.image' => 'Banner harus berupa file gambar (JPG, PNG, WebP).',
            'banner_image.max' => 'Ukuran banner maksimal 5 MB.',
            'closes_at.after_or_equal' => 'Waktu tutup tidak boleh sebelum waktu buka.',
            'google_sheet_webhook_url.url' => 'URL Webhook Google Sheets harus berupa link valid.',
            'google_sheet_webhook_url.regex' => 'URL Webhook harus berasal dari Google Apps Script (https://script.google.com/macros/s/.../exec).',
        ]);

        $decoded = json_decode($validated['fields_json'], true);
        if (! is_array($decoded) || count($decoded) === 0) {
            abort(422, 'Formulir minimal harus memiliki 1 pertanyaan.');
        }

        $validTypes = array_keys(CustomFormField::TYPES);
        $cleanFields = [];

        foreach ($decoded as $item) {
            $label = trim((string) ($item['label'] ?? ''));
            $type = (string) ($item['type'] ?? 'short_text');
            if ($label === '' || ! in_array($type, $validTypes, true)) {
                continue;
            }

            $options = [];
            if (in_array($type, ['radio', 'checkbox', 'select'], true) && is_array($item['options'] ?? null)) {
                $options = array_values(array_filter(array_map(
                    fn ($opt) => trim((string) $opt),
                    $item['options']
                ), fn ($opt) => $opt !== ''));
            }

            $rawRole = (string) ($item['election_role'] ?? '');
            $electionRole = in_array($rawRole, ['nim', 'voting_mode'], true) ? $rawRole : null;

            $cleanFields[] = [
                'id' => isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null,
                'label' => $label,
                'description' => trim((string) ($item['description'] ?? '')) ?: null,
                'type' => $type,
                'election_role' => $electionRole,
                'options' => ! empty($options) ? $options : null,
                'is_required' => (bool) ($item['is_required'] ?? false),
            ];
        }

        if (empty($cleanFields)) {
            abort(422, 'Formulir minimal harus memiliki 1 pertanyaan dengan judul yang valid.');
        }

        if (! empty($validated['election_id'])) {
            $mappedRoles = collect($cleanFields)->pluck('election_role')->filter();
            if (! $mappedRoles->contains('nim') || ! $mappedRoles->contains('voting_mode')) {
                throw ValidationException::withMessages([
                    'election_id' => 'Formulir yang ditautkan ke Pemilu wajib memiliki 1 pertanyaan bertanda "NIM Pemilih Pemilu" dan 1 pertanyaan "Pilihan Mode (Online / Offline)".',
                ]);
            }
        }

        $validated['fields'] = $cleanFields;

        return $validated;
    }

    private function syncFields(CustomForm $form, array $fields): void
    {
        $keptIds = [];

        foreach ($fields as $order => $fieldData) {
            $existing = null;
            if ($fieldData['id'] !== null) {
                $existing = $form->fields()->where('id', $fieldData['id'])->first();
            }

            if ($existing) {
                $existing->update([
                    'label' => $fieldData['label'],
                    'description' => $fieldData['description'],
                    'type' => $fieldData['type'],
                    'election_role' => $fieldData['election_role'],
                    'options' => $fieldData['options'],
                    'is_required' => $fieldData['is_required'],
                    'sort_order' => $order,
                ]);
                $keptIds[] = $existing->id;
            } else {
                $created = $form->fields()->create([
                    'label' => $fieldData['label'],
                    'description' => $fieldData['description'],
                    'type' => $fieldData['type'],
                    'election_role' => $fieldData['election_role'],
                    'options' => $fieldData['options'],
                    'is_required' => $fieldData['is_required'],
                    'sort_order' => $order,
                ]);
                $keptIds[] = $created->id;
            }
        }

        $form->fields()->whereNotIn('id', $keptIds)->delete();
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'formulir';
        $slug = $base;
        $counter = 1;

        while (CustomForm::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    private function isPemiluProker(?Proker $proker): bool
    {
        if (! $proker) {
            return false;
        }

        $haystack = mb_strtolower(($proker->name ?? '').' '.($proker->slug ?? ''));

        return str_contains($haystack, 'pemilu');
    }

    /**
     * @param  Collection<int, Proker>  $prokers
     * @return array<string, array{name: string, is_pemilu: bool, is_timeline_open: bool, timeline: array<int, array{title: string, start: string, end: string}>}>
     */
    private function buildProkerMeta(Collection $prokers): array
    {
        $meta = [];

        foreach ($prokers as $proker) {
            $rawTimeline = is_array($proker->timeline) ? array_values($proker->timeline) : [];
            $rows = [];
            foreach ($rawTimeline as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item[0] ?? ''));
                if ($title === '') {
                    continue;
                }
                $rows[] = [
                    'title' => $title,
                    'start' => (string) ($item[1] ?? ''),
                    'end' => (string) ($item[2] ?? ''),
                ];
            }

            $meta[(string) $proker->id] = [
                'name' => $proker->name,
                'is_pemilu' => $this->isPemiluProker($proker),
                'is_timeline_open' => (bool) $proker->is_timeline_open,
                'timeline' => $rows,
            ];
        }

        return $meta;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveElectionId(?User $user, array $validated): ?int
    {
        if (! empty($validated['election_id'])) {
            return (int) $validated['election_id'];
        }

        if (empty($validated['proker_id']) || ! $user?->canManagePemilu()) {
            return null;
        }

        $proker = Proker::query()->find((int) $validated['proker_id'], ['id', 'name', 'slug']);
        if (! $this->isPemiluProker($proker)) {
            return null;
        }

        $mappedRoles = collect($validated['fields'] ?? [])->pluck('election_role')->filter();
        if (! $mappedRoles->contains('nim') || ! $mappedRoles->contains('voting_mode')) {
            return null;
        }

        $electionId = Election::query()->orderByDesc('is_active')->orderByDesc('year')->value('id');

        return $electionId ? (int) $electionId : null;
    }

    /**
     * @return array{timeline: array<int, array{0: string, 1: string, 2: string}>, is_timeline_open: bool}|null
     */
    private function extractProkerTimelinePayload(Request $request): ?array
    {
        if (! $request->boolean('sync_proker_timeline')) {
            return null;
        }

        $titles = (array) $request->input('proker_timeline_titles', []);
        $starts = (array) $request->input('proker_timeline_starts', []);
        $ends = (array) $request->input('proker_timeline_ends', []);
        $timeline = [];

        foreach ($titles as $idx => $title) {
            $cleanTitle = trim((string) $title);
            if ($cleanTitle === '') {
                continue;
            }
            $timeline[] = [
                $cleanTitle,
                trim((string) ($starts[$idx] ?? '')),
                trim((string) ($ends[$idx] ?? '')),
            ];
        }

        return [
            'timeline' => $timeline,
            'is_timeline_open' => $request->boolean('proker_is_timeline_open'),
        ];
    }

    private function syncLinkedProkerTimeline(Request $request, ?int $prokerId): void
    {
        if (! $prokerId || ! $request->boolean('sync_proker_timeline')) {
            return;
        }

        $proker = Proker::query()->find($prokerId);
        if (! $proker) {
            return;
        }

        $titles = (array) $request->input('proker_timeline_titles', []);
        $starts = (array) $request->input('proker_timeline_starts', []);
        $ends = (array) $request->input('proker_timeline_ends', []);
        $timeline = [];

        foreach ($titles as $idx => $title) {
            $cleanTitle = trim((string) $title);
            if ($cleanTitle === '') {
                continue;
            }
            $timeline[] = [
                $cleanTitle,
                trim((string) ($starts[$idx] ?? '')),
                trim((string) ($ends[$idx] ?? '')),
            ];
        }

        $proker->update([
            'timeline' => $timeline !== [] ? $timeline : null,
            'is_timeline_open' => $request->boolean('proker_is_timeline_open'),
        ]);
    }

    /**
     * Neutralize spreadsheet formula injection (=, +, -, @) in exported cells.
     */
    private function sanitizeSpreadsheetCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
