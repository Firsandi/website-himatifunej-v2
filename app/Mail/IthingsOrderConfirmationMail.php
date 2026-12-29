<?php

namespace App\Mail;

use App\Models\IthingsOrder;
use App\Models\Proker;
use App\Services\IthingsSettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class IthingsOrderConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly IthingsOrder $order,
    ) {
        if (filled(config('mail.mailers.ithings.username')) && filled(config('mail.mailers.ithings.password'))) {
            $this->mailer('ithings');
        }
    }

    public function envelope(): Envelope
    {
        $fromAddress = config('mail.ithings_from.address') ?: config('mail.from.address');
        $fromName = config('mail.ithings_from.name') ?: 'iThings HIMATIF';

        return new Envelope(
            from: new Address((string) $fromAddress, (string) $fromName),
            subject: "Konfirmasi Pesanan iThings - {$this->order->order_code}",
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

        $autoCancelDays = (int) (app(IthingsSettingsService::class)->get()['auto_cancel_unpaid_days'] ?? 3);

        return new Content(
            view: 'emails.ithings-order-confirmation',
            with: [
                'himatifLogoPath' => is_file($himatifLogoPath) ? $himatifLogoPath : null,
                'ithingsLogoPath' => ($ithingsLogoPath && is_file($ithingsLogoPath)) ? $ithingsLogoPath : null,
                'autoCancelDays' => $autoCancelDays,
            ],
        );
    }
}
