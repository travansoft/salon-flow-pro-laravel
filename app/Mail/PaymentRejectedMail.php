<?php

namespace App\Mail;

use App\Models\PaymentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentRejectedMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public PaymentRequest $paymentRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your payment could not be confirmed');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.paymentRejected');
    }
}
