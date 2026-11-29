<?php

namespace App\Models;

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

    public function formattedValue(): string
    {
        if ($this->file_path) {
            return asset('storage/'.$this->file_path);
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
