<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationTicketReaction extends Model
{
    public const string REACTION_AMAN = 'aman';

    protected $fillable = [
        'publication_ticket_id',
        'user_id',
        'reaction',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PublicationTicket::class, 'publication_ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
