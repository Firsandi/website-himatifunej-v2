<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ElectionCandidate extends Model
{
    protected $fillable = [
        'election_id',
        'nomor_urut',
        'nama',
        'nim',
        'photo',
        'visi',
        'misi',
    ];

    protected function casts(): array
    {
        return [
            'misi' => 'array',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(ElectionBallot::class, 'candidate_id');
    }
}
