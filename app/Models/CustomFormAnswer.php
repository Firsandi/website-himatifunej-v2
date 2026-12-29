<?php

namespace App\Models;

use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
     * Prefers configured private disk, falls back to 'local' and legacy 'public' disk.
     */
    public function resolveFileDisk(): ?string
    {
        return PrivateStorage::resolveDisk($this->file_path);
    }

    /**
     * Delete the uploaded answer file from active private and fallback disks.
     */
    public function deleteStoredFile(): void
    {
        PrivateStorage::delete($this->file_path);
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
