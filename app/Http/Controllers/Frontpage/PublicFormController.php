<?php

namespace App\Http\Controllers\Frontpage;

use App\Enums\VotingMode;
use App\Http\Controllers\Controller;
use App\Models\CustomForm;
use App\Models\CustomFormAnswer;
use App\Models\CustomFormField;
use App\Services\ElectionService;
use App\Support\PrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PublicFormController extends Controller
{
    public function __construct(
        private readonly ElectionService $electionService
    ) {}

    public function show(string $slug): View
    {
        $form = CustomForm::query()
            ->where('slug', $slug)
            ->with(['fields', 'proker'])
            ->withCount('submissions')
            ->firstOrFail();

        return view('frontpage.modules.form-show', compact('form'));
    }

    public function submit(Request $request, string $slug): RedirectResponse
    {
        $form = CustomForm::query()
            ->where('slug', $slug)
            ->with('fields')
            ->withCount('submissions')
            ->firstOrFail();

        if (! $form->isAcceptingResponses()) {
            return redirect()->route('frontpage.forms.show', $form->slug)
                ->with('error', 'Formulir ini sedang tidak menerima jawaban ('.$form->statusLabel().').');
        }

        // Honeypot check to block automated spam bots
        if ($request->filled('website_hp')) {
            return redirect()->route('frontpage.forms.show', $form->slug)
                ->with('error', 'Permintaan ditolak oleh sistem anti-spam.');
        }

        $rules = [];
        $attributes = [];

        foreach ($form->fields as $field) {
            $key = 'field_'.$field->id;
            $attributes[$key] = $field->label;
            $fieldRules = [$field->is_required ? 'required' : 'nullable'];

            match ($field->type) {
                'email' => $fieldRules[] = 'email',
                'number' => $fieldRules[] = 'numeric',
                'date' => $fieldRules[] = 'date',
                'radio', 'select' => array_push($fieldRules, 'string', ...(! empty($field->options) ? [Rule::in($field->options)] : [])),
                'checkbox' => $fieldRules[] = 'array',
                'file' => array_push($fieldRules, 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,zip'),
                default => array_push($fieldRules, 'string', 'max:5000'),
            };

            $rules[$key] = $fieldRules;

            if ($field->type === 'checkbox' && ! empty($field->options)) {
                $rules[$key.'.*'] = ['string', Rule::in($field->options)];
            }
        }

        $rules['idempotency_key'] = ['nullable', 'string', 'max:64'];
        $validated = $request->validate($rules, [], $attributes);
        $idempotencyKey = filled($validated['idempotency_key'] ?? null)
            ? trim((string) $validated['idempotency_key'])
            : null;

        if ($idempotencyKey !== null && $form->submissions()->where('idempotency_key', $idempotencyKey)->exists()) {
            return redirect()->route('frontpage.forms.show', $form->slug)
                ->with('submitted', true)
                ->with('success_message', $form->success_message ?: 'Terima kasih! Jawaban Anda telah berhasil direkam.');
        }

        $electionSync = null;
        if ($form->election_id !== null) {
            $electionSync = $this->resolveElectionSyncPayload($form, $validated);
        }

        $webhookPayload = [];
        $syncError = null;
        $duplicateGuardError = null;
        $isDuplicateSubmission = false;
        $storedFiles = [];
        $privateDisk = PrivateStorage::disk();
        try {
            $quotaReached = DB::transaction(function () use ($request, $form, $validated, $electionSync, $idempotencyKey, $privateDisk, &$storedFiles, &$webhookPayload, &$syncError, &$duplicateGuardError, &$isDuplicateSubmission): bool {
                $lockedForm = CustomForm::query()->where('id', $form->id)->lockForUpdate()->first();
                if ($idempotencyKey !== null && $lockedForm->submissions()->where('idempotency_key', $idempotencyKey)->exists()) {
                    $isDuplicateSubmission = true;

                    return false;
                }

                if ($lockedForm->max_responses !== null && $lockedForm->submissions()->count() >= $lockedForm->max_responses) {
                    return true;
                }

                if (in_array($lockedForm->prevent_duplicate_by, ['nim', 'email'], true)) {
                    $duplicateGuardError = $this->checkDuplicateResponder($form, $validated, (string) $lockedForm->prevent_duplicate_by);
                    if ($duplicateGuardError !== null) {
                        return false;
                    }
                }

                if ($electionSync !== null && $form->election !== null) {
                    $syncError = $this->electionService->registerVoterModeFromForm(
                        $form->election,
                        $electionSync['nim'],
                        $electionSync['mode']
                    );
                    if ($syncError !== null) {
                        return false;
                    }
                }

                $submission = $lockedForm->submissions()->create([
                    'idempotency_key' => $idempotencyKey,
                    'ip_address' => $request->ip(),
                    'submitted_at' => now(),
                ]);

                $webhookPayload = [
                    'form_title' => $form->title,
                    'form_slug' => $form->slug,
                    'submitted_at' => $submission->submitted_at->format('Y-m-d H:i:s'),
                    'answers' => [],
                ];

                foreach ($form->fields as $field) {
                    $key = 'field_'.$field->id;
                    $value = null;
                    $filePath = null;

                    if ($field->type === 'file') {
                        if ($request->hasFile($key)) {
                            $filePath = $request->file($key)->store("forms/{$form->id}", $privateDisk);
                            if (is_string($filePath) && $filePath !== '') {
                                $storedFiles[] = $filePath;
                            }
                        }
                    } elseif ($field->type === 'checkbox') {
                        $selected = $validated[$key] ?? [];
                        $value = ! empty($selected) ? json_encode(array_values($selected)) : null;
                    } else {
                        $value = isset($validated[$key]) ? (string) $validated[$key] : null;
                    }

                    $answer = $submission->answers()->create([
                        'field_id' => $field->id,
                        'value' => $value,
                        'file_path' => $filePath,
                    ]);

                    $webhookPayload['answers'][$field->label] = $answer->formattedValue($form->id);
                }

                return false;
            });
        } catch (Throwable $e) {
            foreach ($storedFiles as $storedPath) {
                Storage::disk($privateDisk)->delete($storedPath);
            }

            throw $e;
        }

        if ($quotaReached) {
            return redirect()->route('frontpage.forms.show', $form->slug)
                ->with('error', 'Maaf, kuota responden untuk formulir ini sudah penuh.');
        }

        if ($duplicateGuardError !== null) {
            return redirect()->route('frontpage.forms.show', $form->slug)
                ->withInput()
                ->with('error', $duplicateGuardError);
        }

        if ($syncError !== null) {
            return redirect()->route('frontpage.forms.show', $form->slug)
                ->withInput()
                ->with('error', $syncError);
        }

        if (! $isDuplicateSubmission && $form->google_sheet_webhook_url) {
            $webhookUrl = (string) $form->google_sheet_webhook_url;
            $payloadToSend = $webhookPayload;
            dispatch(static function () use ($webhookUrl, $payloadToSend): void {
                try {
                    Http::timeout(5)->post($webhookUrl, $payloadToSend);
                } catch (Throwable $e) {
                    report($e);
                }
            })->afterResponse();
        }

        return redirect()->route('frontpage.forms.show', $form->slug)->with([
            'submitted' => true,
            'success_message' => $form->success_message ?: 'Terima kasih! Jawaban Anda telah berhasil dikirim.',
        ]);
    }

    /**
     * Validate and extract NIM + voting mode for Pemilu-integrated forms.
     *
     * @return array{nim: string, mode: VotingMode}
     */
    private function resolveElectionSyncPayload(CustomForm $form, array $validated): array
    {
        $nimField = $form->fields->firstWhere('election_role', 'nim');
        $modeField = $form->fields->firstWhere('election_role', 'voting_mode');

        if (! $nimField || ! $modeField) {
            throw ValidationException::withMessages([
                'election' => 'Konfigurasi pemetaan kolom Pemilu pada formulir belum lengkap. Hubungi admin.',
            ]);
        }

        $nimKey = 'field_'.$nimField->id;
        $modeKey = 'field_'.$modeField->id;

        $nim = trim((string) ($validated[$nimKey] ?? ''));
        if ($eligibilityError = $this->electionService->validateEligibleTiVoter($nim)) {
            throw ValidationException::withMessages([$nimKey => $eligibilityError]);
        }

        $rawMode = strtolower(trim((string) ($validated[$modeKey] ?? '')));
        if (str_contains($rawMode, 'offline') || str_contains($rawMode, 'tps')) {
            $mode = VotingMode::Offline;
        } elseif (str_contains($rawMode, 'online') || str_contains($rawMode, 'email')) {
            $mode = VotingMode::Online;
        } else {
            throw ValidationException::withMessages([
                $modeKey => 'Pilihan metode memilih tidak dikenali. Pastikan opsi mengandung kata "Online" atau "Offline".',
            ]);
        }

        return ['nim' => $nim, 'mode' => $mode];
    }

    /**
     * Check whether a responder with the same NIM or email already submitted this form.
     *
     * @param  array<string, mixed>  $validated
     */
    private function checkDuplicateResponder(CustomForm $form, array $validated, string $guardBy): ?string
    {
        $targetField = $form->fields->first(function (CustomFormField $field) use ($guardBy): bool {
            $label = mb_strtolower(trim((string) $field->label));

            if ($guardBy === 'email') {
                return $field->type === 'email' || str_contains($label, 'email') || str_contains($label, 'e-mail');
            }

            return $field->election_role === 'nim' || preg_match('/\bnim\b/i', $label) === 1;
        });

        if (! $targetField) {
            return null;
        }

        $key = 'field_'.$targetField->id;
        $rawValue = trim((string) ($validated[$key] ?? ''));
        if ($rawValue === '') {
            return null;
        }

        $normalizedValue = mb_strtolower($rawValue);

        $alreadySubmitted = CustomFormAnswer::query()
            ->where('field_id', $targetField->id)
            ->whereHas('submission', fn ($q) => $q->where('custom_form_id', $form->id))
            ->whereRaw('LOWER(TRIM(value)) = ?', [$normalizedValue])
            ->exists();

        if (! $alreadySubmitted) {
            return null;
        }

        $label = $guardBy === 'email' ? 'Email' : 'NIM';

        return "{$label} \"{$rawValue}\" sudah pernah mengirim jawaban pada formulir ini (dibatasi 1 respon per {$label}).";
    }
}
