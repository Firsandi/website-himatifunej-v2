<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'summary',
        'properties',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionBadgeClass(): string
    {
        return match (true) {
            str_contains($this->action, 'delete'), str_contains($this->action, 'destroy'), str_contains($this->action, 'reset') => 'dash-badge-danger',
            str_contains($this->action, 'activate'), str_contains($this->action, 'toggle') => 'dash-badge-warning',
            default => 'dash-badge-info',
        };
    }
}
