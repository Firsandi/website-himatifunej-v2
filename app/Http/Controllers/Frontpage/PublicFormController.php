<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Models\CustomForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicFormController extends Controller
{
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

        $validated = $request->validate($rules, [], $attributes);

        $webhookPayload = [];
        $quotaReached = DB::transaction(function () use ($request, $form, $validated, &$webhookPayload): bool {
            $lockedForm = CustomForm::query()->where('id', $form->id)->lockForUpdate()->first();
            if ($lockedForm->max_responses !== null && $lockedForm->submissions()->count() >= $lockedForm->max_responses) {
                return true;
            }

            $submission = $lockedForm->submissions()->create([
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
                        $filePath = $request->file($key)->store("forms/{$form->id}", 'public');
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

                $webhookPayload['answers'][$field->label] = $answer->formattedValue();
            }

            return false;
        });

        if ($quotaReached) {
            return redirect()->route('frontpage.forms.show', $form->slug)
                ->with('error', 'Maaf, kuota responden untuk formulir ini sudah penuh.');
        }

        if ($form->google_sheet_webhook_url) {
            try {
                Http::timeout(5)->post($form->google_sheet_webhook_url, $webhookPayload);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('frontpage.forms.show', $form->slug)->with([
            'submitted' => true,
            'success_message' => $form->success_message ?: 'Terima kasih! Jawaban Anda telah berhasil dikirim.',
        ]);
    }
}
