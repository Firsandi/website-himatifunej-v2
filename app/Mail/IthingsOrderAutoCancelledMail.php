<?php

namespace App\Mail;

use App\Models\Proker;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class IthingsOrderAutoCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{
     *     order_code: string,
     *     buyer_name: string,
     *     formatted_total: string,
     *     auto_cancel_days: int,
     *     items: array<int, array{product_name: string, variant: ?string, quantity: int, formatted_subtotal: string}>
     * }  $orderSnapshot
     */
    public function __construct(
        public readonly array $orderSnapshot,
    ) {
        if (filled(config('mail.mailers.ithings.username')) && filled(config('mail.mailers.ithings.password'))) {
            $this->mailer('ithings');
        }
    }

    public function envelope(): Envelope
    {
        $fromAddress = config('mail.ithings_from.address') ?: config('mail.from.address');
        $fromName = config('mail.ithings_from.name') ?: 'iThings HIMATIF';
        $code = (string) ($this->orderSnapshot['order_code'] ?? '');

        return new Envelope(
            from: new Address((string) $fromAddress, (string) $fromName),
            subject: "Pesanan iThings Dibatalkan Otomatis - {$code}",
        );
    }

    public function content(): Content
    {
        $himatifLogoPath = public_path('img/logo.png');
        $ithingsLogoRel = Proker::query()
            ->where('slug', 'ithings')
            ->value('logo');
        $ithingsLogoPath = ($ithingsLogoRel && Storage::disk('public')->exists($ithingsLogoRel))
            ? Storage::disk('public')->path($ithingsLogoRel)
            : null;

        return new Content(
            view: 'emails.ithings-order-auto-cancelled',
            with: [
                'himatifLogoPath' => is_file($himatifLogoPath) ? $himatifLogoPath : null,
                'ithingsLogoPath' => ($ithingsLogoPath && is_file($ithingsLogoPath)) ? $ithingsLogoPath : null,
            ],
        );
    }
}
