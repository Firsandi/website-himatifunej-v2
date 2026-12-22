<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CustomFormAnswer extends Model
{
    protected $fillable = [
        'submission_id',
        'field_id',
        'value',
        'file_path',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(CustomFormSubmission::class, 'submission_id');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(CustomFormField::class, 'field_id');
    }

    /**
     * Resolve which filesystem disk currently holds the uploaded answer file.
     * Prefers private 'local' disk and falls back to legacy 'public' disk.
     */
    public function resolveFileDisk(): ?string
    {
        $path = trim((string) $this->file_path);
        if ($path === '') {
            return null;
        }

        if (Storage::disk('local')->exists($path)) {
            return 'local';
        }

        if (Storage::disk('public')->exists($path)) {
            return 'public';
        }

        return null;
    }

    /**
     * Delete the uploaded answer file from both private and legacy public disks.
     */
    public function deleteStoredFile(): void
    {
        $path = trim((string) $this->file_path);
        if ($path === '') {
            return;
        }

        Storage::disk('local')->delete($path);
        Storage::disk('public')->delete($path);
    }

    public function downloadUrl(?int $formId = null): ?string
    {
        if (! filled($this->file_path)) {
            return null;
        }

        $resolvedFormId = $formId ?? $this->submission?->custom_form_id;
        if ($resolvedFormId) {
            return route('dashboard.admin.forms.answers.file', [$resolvedFormId, $this->id]);
        }

        return basename((string) $this->file_path);
    }

    public function formattedValue(?int $formId = null): string
    {
        if ($this->file_path) {
            return $this->downloadUrl($formId) ?? basename((string) $this->file_path);
        }

        if ($this->value === null || $this->value === '') {
            return '-';
        }

        $decoded = json_decode($this->value, true);
        if (is_array($decoded)) {
            return implode(', ', $decoded);
        }

        return $this->value;
    }
}
