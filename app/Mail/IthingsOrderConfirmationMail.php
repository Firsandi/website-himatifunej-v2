<?php

namespace App\Mail;

use App\Models\IthingsOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class IthingsOrderConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly IthingsOrder $order,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Pesanan iThings HIMATIF Diterima - {$this->order->order_code}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ithings-order-confirmation',
        );
    }
}
