<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProkerArchive extends Model
{
    /**
     * 6 core mandatory proker archive slots.
     *
     * @var array<string, array{label: string, hint: string, category: string}>
     */
    public const array CORE_SLOTS = [
        'proposal' => [
            'label' => 'Proposal Kegiatan',
            'hint' => 'Google Docs / PDF Proposal resmi',
            'category' => 'Kesekretariatan',
        ],
        'rab' => [
            'label' => 'RAB / Anggaran',
            'hint' => 'Google Sheets Rencana Anggaran Biaya',
            'category' => 'Keuangan',
        ],
        'lpj' => [
            'label' => 'LPJ (Laporan Pertanggungjawaban)',
            'hint' => 'Google Docs / PDF LPJ akhir kegiatan',
            'category' => 'Kesekretariatan',
        ],
        'notulensi' => [
            'label' => 'Notulensi Rapat',
            'hint' => 'Folder / Docs kumpulan notulensi rapat',
            'category' => 'Kesekretariatan',
        ],
        'dokumentasi' => [
            'label' => 'Folder Dokumentasi (PDD)',
            'hint' => 'Google Drive foto & video kegiatan',
            'category' => 'PDD',
        ],
        'sertifikat' => [
            'label' => 'Sertifikat & Folder Utama',
            'hint' => 'Google Drive sertifikat & arsip umum',
            'category' => 'Kesekretariatan',
        ],
    ];

    public const array CATEGORIES = [
        'Kesekretariatan',
        'Keuangan',
        'Acara',
        'Humas',
        'PDD',
        'Perlengkapan',
        'Sponsorship / Medpart',
        'Lainnya',
    ];

    protected $fillable = [
        'proker_id',
        'created_by',
        'slot_key',
        'category',
        'title',
        'url',
        'note',
    ];

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array{label: string, badge_class: string, url: string, embed_url: ?string}|null
     */
    public function platform(): ?array
    {
        return PublicationTicket::detectLinkPlatform($this->url);
    }
}
