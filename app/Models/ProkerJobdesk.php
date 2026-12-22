<?php

namespace App\Models;

use App\Enums\JobdeskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProkerJobdesk extends Model
{
    protected $fillable = [
        'proker_id',
        'proker_division_id',
        'section',
        'title',
        'description',
        'deadline_at',
        'status',
        'submission_url',
        'submission_file_path',
        'submission_file_name',
        'submission_note',
        'submitted_by',
        'submitted_at',
        'is_from_template',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'deadline_at' => 'date',
            'submitted_at' => 'datetime',
            'status' => JobdeskStatus::class,
            'is_from_template' => 'boolean',
        ];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function prokerDivision(): BelongsTo
    {
        return $this->belongsTo(ProkerDivision::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function hasSubmission(): bool
    {
        return filled($this->submission_url) || filled($this->submission_file_path);
    }

    /**
     * Auto-detect external platform/document type from submission_url so the UI
     * renders a clean, recognizable attachment pill & optional in-app preview.
     *
     * @return array{key: string, label: string, badge_class: string, url: string, embed_url: ?string}|null
     */
    public function submissionPlatform(): ?array
    {
        $url = trim((string) $this->submission_url);
        if ($url === '') {
            return null;
        }

        if (preg_match('#docs\.google\.com/document/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return [
                'key' => 'gdocs',
                'label' => 'Google Docs',
                'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200',
                'url' => $url,
                'embed_url' => "https://docs.google.com/document/d/{$m[1]}/preview",
            ];
        }

        if (preg_match('#docs\.google\.com/spreadsheets/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return [
                'key' => 'gsheets',
                'label' => 'Google Sheets',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'url' => $url,
                'embed_url' => "https://docs.google.com/spreadsheets/d/{$m[1]}/preview",
            ];
        }

        if (preg_match('#docs\.google\.com/presentation/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return [
                'key' => 'gslides',
                'label' => 'Google Slides',
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
                'url' => $url,
                'embed_url' => "https://docs.google.com/presentation/d/{$m[1]}/preview",
            ];
        }

        if (preg_match('#drive\.google\.com/file/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return [
                'key' => 'gdrive',
                'label' => 'Google Drive',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'url' => $url,
                'embed_url' => "https://drive.google.com/file/d/{$m[1]}/preview",
            ];
        }

        if (str_contains($url, 'drive.google.com')) {
            return [
                'key' => 'gdrive-folder',
                'label' => 'Folder Google Drive',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'url' => $url,
                'embed_url' => null,
            ];
        }

        if (str_contains($url, 'canva.com')) {
            return [
                'key' => 'canva',
                'label' => 'Desain Canva',
                'badge_class' => 'bg-purple-50 text-purple-700 border-purple-200',
                'url' => $url,
                'embed_url' => null,
            ];
        }

        if (str_contains($url, 'figma.com')) {
            return [
                'key' => 'figma',
                'label' => 'Desain Figma',
                'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'url' => $url,
                'embed_url' => null,
            ];
        }

        if (str_contains($url, 'notion.so') || str_contains($url, 'notion.site')) {
            return [
                'key' => 'notion',
                'label' => 'Dokumen Notion',
                'badge_class' => 'bg-slate-100 text-slate-800 border-slate-300',
                'url' => $url,
                'embed_url' => null,
            ];
        }

        if (str_contains($url, 'github.com')) {
            return [
                'key' => 'github',
                'label' => 'Repositori GitHub',
                'badge_class' => 'bg-slate-100 text-slate-800 border-slate-300',
                'url' => $url,
                'embed_url' => null,
            ];
        }

        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        if (str_ends_with(strtolower($path), '.pdf')) {
            return [
                'key' => 'pdf',
                'label' => 'Dokumen PDF',
                'badge_class' => 'bg-red-50 text-red-700 border-red-200',
                'url' => $url,
                'embed_url' => $url,
            ];
        }

        $host = preg_replace('/^www\./', '', (string) (parse_url($url, PHP_URL_HOST) ?? ''));

        return [
            'key' => 'external',
            'label' => $host !== '' ? "Dokumen ({$host})" : 'Dokumen Eksternal',
            'badge_class' => 'bg-[#FAF5EB] text-[#0B2538] border-[#DDD4C0]',
            'url' => $url,
            'embed_url' => null,
        ];
    }

    /**
     * Resolve which filesystem disk currently holds the uploaded submission file.
     * Prefers private 'local' disk and falls back to legacy 'public' disk.
     */
    public function resolveSubmissionFileDisk(): ?string
    {
        $path = trim((string) $this->submission_file_path);
        if ($path === '') {
            return null;
        }

        if (Storage::disk('local')->exists($path)) {
            return 'local';
        }

        if (Storage::disk('public')->exists($path)) {
            return 'public';
        }

        return null;
    }

    /**
     * Delete the uploaded submission file from both private and legacy public disks.
     */
    public function deleteSubmissionFile(): void
    {
        $path = trim((string) $this->submission_file_path);
        if ($path === '') {
            return;
        }

        Storage::disk('local')->delete($path);
        Storage::disk('public')->delete($path);
    }

    /**
     * Metadata for a deliverable uploaded directly to web storage.
     *
     * @return array{name: string, ext: string, url: string, previewable: bool, is_image: bool}|null
     */
    public function uploadedFileMeta(): ?array
    {
        $path = trim((string) $this->submission_file_path);
        if ($path === '') {
            return null;
        }

        $name = $this->submission_file_name ?: basename($path);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);

        return [
            'name' => $name,
            'ext' => strtoupper($ext ?: 'FILE'),
            'url' => route('dashboard.prokers.jobdesks.file', [$this->proker_id, $this->id]),
            'previewable' => $isImage || $ext === 'pdf',
            'is_image' => $isImage,
        ];
    }
}
