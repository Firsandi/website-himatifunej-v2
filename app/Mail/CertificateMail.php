<?php

namespace App\Mail;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CertificateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Certificate $certificate) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'E-Sertifikat HIMATIF: '.$this->certificate->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.certificate',
        );
    }

    public function attachments(): array
    {
        if (! $this->certificate->file_path || ! Storage::disk('public')->exists($this->certificate->file_path)) {
            return [];
        }

        $ext = pathinfo($this->certificate->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = Str::slug($this->certificate->title.'-'.$this->certificate->recipient_name).'.'.$ext;

        return [
            Attachment::fromStorageDisk('public', $this->certificate->file_path)
                ->as($filename),
        ];
    }
}
