<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    public const CATEGORIES = [
        'Kepanitiaan',
        'Peserta',
        'Juara',
        'Pemateri',
        'Pengurus',
    ];

    protected $fillable = [
        'proker_id',
        'title',
        'category',
        'recipient_name',
        'nim',
        'institution',
        'recipient_email',
        'certificate_number',
        'file_path',
        'issued_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
        ];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fileUrl(): string
    {
        return asset('storage/'.$this->file_path);
    }

    public function isPdf(): bool
    {
        return str_ends_with(strtolower($this->file_path), '.pdf');
    }
}
