<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationSchedule extends Model
{
    public const array IG_CONTENT_TYPES = [
        'FEED',
        'STORY',
        'FEED N STORY',
        'REELS N STORY',
        'REELS N TIKTOK',
    ];

    public const array WA_CONTENT_TYPES = [
        'Poster',
        'Video',
    ];

    public const array WA_DIVISIONS = [
        'BPH',
        'LITBANG',
        'PSDM',
        'HUMAS',
        'MEDIATEK',
    ];

    protected $fillable = [
        'proker_id',
        'ticket_id',
        'created_by',
        'approved_by',
        'channel',
        'publish_date',
        'publish_time',
        'content_type',
        'target_divisions',
        'notes',
        'status',
        'review_note',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'publish_date' => 'date',
            'target_divisions' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PublicationTicket::class, 'ticket_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function channelLabel(): string
    {
        return $this->channel === 'whatsapp' ? 'WhatsApp Story' : 'Instagram';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'ACC Medsos',
            'revision' => 'Perlu Revisi',
            'published' => 'Sudah Tayang',
            default => 'Menunggu ACC',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'approved' => 'dash-badge-success',
            'revision' => 'dash-badge-danger',
            'published' => 'dash-badge-info',
            default => 'dash-badge-warning',
        };
    }

    public function isLateSubmission(): bool
    {
        if (! $this->publish_date || ! $this->created_at) {
            return false;
        }

        return $this->created_at->copy()->startOfDay()->diffInDays($this->publish_date->copy()->startOfDay(), false) < 5;
    }

    public function buildWhatsappConsultText(): string
    {
        $prokerName = $this->proker?->name ?? 'Proker';
        $dateText = $this->publish_date?->translatedFormat('l, d M Y') ?? '-';
        $timeText = filled($this->publish_time) ? "{$this->publish_time} WIB" : '-';

        $lines = [
            "Halo Tim Medsos, izin konsul/reminder Timeline Share {$prokerName}:",
            '',
            "Kanal: {$this->channelLabel()}",
            "Tanggal Upload: {$dateText}",
            "Jam: {$timeText}",
            "Jenis Konten: {$this->content_type}",
        ];

        if ($this->channel === 'whatsapp' && is_array($this->target_divisions) && count($this->target_divisions) > 0) {
            $lines[] = 'Pembagian Divisi: '.implode(', ', $this->target_divisions);
        }

        $lines[] = "Keterangan: {$this->notes}";
        $lines[] = "Status Portal: {$this->statusLabel()}";
        $lines[] = '';
        $lines[] = 'Terima kasih!';

        return implode("\n", $lines);
    }
}
