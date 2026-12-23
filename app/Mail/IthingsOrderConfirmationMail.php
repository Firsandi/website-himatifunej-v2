<?php

namespace App\Mail;

use App\Models\IthingsOrder;
use App\Models\Proker;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class IthingsOrderConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly IthingsOrder $order,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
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

        return new Content(
            view: 'emails.ithings-order-confirmation',
            with: [
                'himatifLogoPath' => is_file($himatifLogoPath) ? $himatifLogoPath : null,
                'ithingsLogoPath' => ($ithingsLogoPath && is_file($ithingsLogoPath)) ? $ithingsLogoPath : null,
            ],
        );
    }
}
