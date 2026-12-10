<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProkerDivisionQuota extends Model
{
    protected $fillable = [
        'proker_id',
        'proker_division_id',
        'quota',
        'external_quota',
        'custom_jobdesk',
    ];

    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'external_quota' => 'integer',
        ];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function prokerDivision(): BelongsTo
    {
        return $this->belongsTo(ProkerDivision::class);
    }
}
