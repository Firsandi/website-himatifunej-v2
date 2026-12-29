<?php

namespace App\Models;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PublicationTicket extends Model
{
    public const array CONTENT_TYPES = [
        'Poster',
        'Feed IG',
        'Story',
        'Reels / Video',
        'Pamflet',
        'Lainnya',
    ];

    protected $fillable = [
        'proker_id',
        'created_by',
        'title',
        'content_type',
        'target_publish_at',
        'status',
        'stage_entered_at',
        'reminder_level',
        'last_reminded_at',
        'script_content',
        'script_url',
        'design_url',
        'design_note',
        'published_url',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PublicationTicketStatus::class,
            'stage_entered_at' => 'datetime',
            'reminder_level' => 'integer',
            'last_reminded_at' => 'datetime',
            'target_publish_at' => 'date',
            'published_at' => 'datetime',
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

    public function logs(): HasMany
    {
        return $this->hasMany(PublicationTicketLog::class)->latest('id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(PublicationTicketReaction::class)->oldest('id');
    }

    /**
     * Auto-detect external platform from a URL (Google Docs/Drive/Canva/Figma/etc.).
     *
     * @return array{label: string, badge_class: string, url: string, embed_url: ?string}|null
     */
    public static function detectLinkPlatform(?string $rawUrl): ?array
    {
        $url = trim((string) $rawUrl);
        if ($url === '') {
            return null;
        }

        if (preg_match('#docs\.google\.com/document/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return [
                'label' => 'Google Docs',
                'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200',
                'url' => $url,
                'embed_url' => "https://docs.google.com/document/d/{$m[1]}/preview",
            ];
        }

        if (preg_match('#drive\.google\.com/file/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return [
                'label' => 'Google Drive',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'url' => $url,
                'embed_url' => "https://drive.google.com/file/d/{$m[1]}/preview",
            ];
        }

        if (str_contains($url, 'drive.google.com')) {
            return [
                'label' => 'Folder Google Drive',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'url' => $url,
                'embed_url' => null,
            ];
        }

        if (str_contains($url, 'canva.com')) {
            return [
                'label' => 'Desain Canva',
                'badge_class' => 'bg-purple-50 text-purple-700 border-purple-200',
                'url' => $url,
                'embed_url' => null,
            ];
        }

        if (str_contains($url, 'figma.com')) {
            return [
                'label' => 'Desain Figma',
                'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'url' => $url,
                'embed_url' => null,
            ];
        }

        $host = preg_replace('/^www\./', '', (string) (parse_url($url, PHP_URL_HOST) ?? ''));

        return [
            'label' => $host !== '' ? "Tautan ({$host})" : 'Tautan Dokumen',
            'badge_class' => 'bg-[#FAF5EB] text-[#0B2538] border-[#DDD4C0]',
            'url' => $url,
            'embed_url' => null,
        ];
    }

    public function scriptPlatform(): ?array
    {
        return self::detectLinkPlatform($this->script_url);
    }

    public function designPlatform(): ?array
    {
        return self::detectLinkPlatform($this->design_url);
    }

    public function userCanSubmitScript(User $user): bool
    {
        if (! in_array($this->status, [PublicationTicketStatus::DraftScript, PublicationTicketStatus::RevisionScript], true)) {
            return false;
        }

        if ($user->isAdmin() || $user->isBphUmum() || $user->isBphProker($this->proker)) {
            return true;
        }

        return $this->userIsCoInProkerDivisionKeywords($user, ['humas', 'hubungan']);
    }

    public function userCanSubmitDesign(User $user): bool
    {
        if (! in_array($this->status, [PublicationTicketStatus::DesignPdd, PublicationTicketStatus::RevisionDesign], true)) {
            return false;
        }

        if ($user->isAdmin() || $user->isBphUmum() || $user->isBphProker($this->proker)) {
            return true;
        }

        return $this->userIsCoInProkerDivisionKeywords($user, ['pdd', 'publikasi', 'dekorasi', 'dokumentasi', 'media']);
    }

    public function userCanSubmitToBph(User $user): bool
    {
        if ($this->status !== PublicationTicketStatus::ReviewKetupel) {
            return false;
        }

        return $user->isAdmin()
            || $user->isBphUmum()
            || $user->isBphProker($this->proker);
    }

    public function userCanReviewCurrentStage(User $user): bool
    {
        return match ($this->status) {
            PublicationTicketStatus::ReviewMedsos => $user->isAdmin() || $user->isBphUmum() || $user->isMedsos(),
            PublicationTicketStatus::ReviewMedfo => $user->isAdmin() || $user->isBphUmum() || $user->isMedfo(),
            PublicationTicketStatus::ReviewBph => $user->isAdmin() || $user->isBphInti(),
            default => false,
        };
    }

    public function userCanRollbackApproval(User $user): bool
    {
        if ($this->status !== PublicationTicketStatus::ReadyToPublish) {
            return false;
        }

        return $user->isAdmin() || $user->isBphInti();
    }

    public function userCanReactAman(User $user): bool
    {
        if (! in_array($this->status, [
            PublicationTicketStatus::ReviewBph,
            PublicationTicketStatus::ReadyToPublish,
        ], true)) {
            return false;
        }

        return $user->isAdmin() || $user->isBphUmum();
    }

    public static function userCanCreateForProker(User $user, Proker $proker): bool
    {
        if ($user->isExternal()) {
            return false;
        }

        if ($user->isAdmin() || $user->isBphUmum() || $user->isBphProker($proker)) {
            return true;
        }

        return self::hasCoInProkerKeywords($user, $proker, ['humas', 'hubungan']);
    }

    public function userCanMarkPublished(User $user): bool
    {
        if ($this->status !== PublicationTicketStatus::ReadyToPublish) {
            return false;
        }

        return $user->isAdmin()
            || $user->isBphUmum()
            || $user->isMedsos()
            || $user->isMedfo()
            || $user->isBphProker($this->proker)
            || $this->userIsCoInProkerDivisionKeywords($user, ['pdd', 'publikasi', 'humas', 'hubungan']);
    }

    public function needsActionFrom(User $user): bool
    {
        return $this->userCanSubmitScript($user)
            || $this->userCanSubmitDesign($user)
            || $this->userCanSubmitToBph($user)
            || $this->userCanReviewCurrentStage($user)
            || $this->userCanMarkPublished($user);
    }

    /**
     * @param  array<int, string>  $keywords
     */
    private function userInProkerDivisionKeywords(User $user, array $keywords): bool
    {
        $membership = $this->proker->prokerUsers()
            ->with('prokerDivision')
            ->where('user_id', $user->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->first();

        if (! $membership || ! $membership->prokerDivision) {
            return false;
        }

        $haystack = mb_strtolower($membership->prokerDivision->name.' '.$membership->prokerDivision->slug);
        foreach ($keywords as $kw) {
            if (str_contains($haystack, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $keywords
     */
    private function userIsCoInProkerDivisionKeywords(User $user, array $keywords): bool
    {
        return self::hasCoInProkerKeywords($user, $this->proker, $keywords);
    }

    /**
     * @param  array<int, string>  $keywords
     */
    private static function hasCoInProkerKeywords(User $user, Proker $proker, array $keywords): bool
    {
        $membership = $proker->prokerUsers()
            ->with('prokerDivision')
            ->where('user_id', $user->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->where('level', ProkerMemberLevel::Co)
            ->first();

        if (! $membership || ! $membership->prokerDivision) {
            return false;
        }

        $haystack = mb_strtolower($membership->prokerDivision->name.' '.$membership->prokerDivision->slug);
        foreach ($keywords as $kw) {
            if (str_contains($haystack, $kw)) {
                return true;
            }
        }

        return false;
    }
}
