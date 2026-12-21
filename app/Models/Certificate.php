<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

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
        'certificate_template_id',
        'title',
        'category',
        'recipient_name',
        'recipient_role',
        'nim',
        'institution',
        'recipient_email',
        'certificate_number',
        'public_token',
        'file_path',
        'issued_at',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $certificate): void {
            if (! filled($certificate->public_token)) {
                $certificate->public_token = Str::random(24);
            }
        });
    }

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

    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usesTemplate(): bool
    {
        return $this->certificate_template_id !== null && $this->template !== null;
    }

    public function fileUrl(): ?string
    {
        if (! filled($this->file_path)) {
            return null;
        }

        return asset('storage/'.ltrim((string) $this->file_path, '/'));
    }

    public function isPdf(): bool
    {
        return filled($this->file_path) && str_ends_with(strtolower((string) $this->file_path), '.pdf');
    }

    public function expectedRecipientEmail(): ?string
    {
        if (filled($this->recipient_email)) {
            return strtolower(trim((string) $this->recipient_email));
        }

        $nim = trim((string) $this->nim);
        if ($nim !== '' && preg_match('/^\d{2}241010\d{4}$/', $nim)) {
            return strtolower($nim).'@mail.unej.ac.id';
        }

        return null;
    }

    public function maskedRecipientEmail(): ?string
    {
        $email = $this->expectedRecipientEmail();
        if ($email === null || ! str_contains($email, '@')) {
            return null;
        }

        [$local, $domain] = explode('@', $email, 2);
        $prefix = mb_substr($local, 0, mb_strlen($local) > 2 ? 2 : 1);

        return "{$prefix}***@{$domain}";
    }

    public function downloadPageUrl(): string
    {
        if (! filled($this->public_token)) {
            $this->forceFill(['public_token' => Str::random(24)])->saveQuietly();
        }

        return route('frontpage.certificates.download', $this->public_token);
    }

    /**
     * Structured payload for the browser HTML5 Canvas renderer (PNG & PDF).
     *
     * @return array<string, mixed>
     */
    public function renderPayload(): array
    {
        $slug = Str::slug($this->title.'-'.$this->recipient_name) ?: 'e-sertifikat-himatif';

        return [
            'id' => $this->id,
            'uses_template' => $this->usesTemplate(),
            'title' => $this->title,
            'recipient_name' => $this->recipient_name,
            'recipient_role' => $this->recipient_role ?: $this->category,
            'certificate_number' => $this->certificate_number ?: '',
            'template_url' => $this->usesTemplate() ? $this->template->imageUrl() : null,
            'layout' => $this->usesTemplate() ? $this->template->resolvedLayoutConfig() : null,
            'file_url' => $this->fileUrl(),
            'is_pdf' => $this->isPdf(),
            'filename_slug' => $slug,
        ];
    }
}
