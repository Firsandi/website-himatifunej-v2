<?php

namespace App\Models;

use App\Enums\EmailStatus;
use App\Enums\VotingMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionVoter extends Model
{
    protected $fillable = [
        'election_id',
        'nim',
        'token',
        'voting_mode',
        'has_voted',
        'voted_at',
        'vote_channel',
        'email_status',
    ];

    protected function casts(): array
    {
        return [
            'voting_mode' => VotingMode::class,
            'has_voted' => 'boolean',
            'voted_at' => 'datetime',
            'email_status' => EmailStatus::class,
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }
}
