<?php

namespace App\Mail;

use App\Models\Election;
use App\Models\ElectionVoter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PemiluTokenMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Election $election,
        public readonly ElectionVoter $voter,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Token Voting PEMILU HIMATIF '.$this->election->year,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pemilu-token',
            text: 'emails.pemilu-token-plain',
        );
    }
}
