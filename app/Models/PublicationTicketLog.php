<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PublicationTicketLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'publication_ticket_id',
        'user_id',
        'parent_id',
        'action',
        'from_status',
        'to_status',
        'note',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PublicationTicket::class, 'publication_ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
