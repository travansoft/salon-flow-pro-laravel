<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ConfirmEmailMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $salonName,
        public string $confirmationUrl,
        public string $subjectLine,
        public string $intro,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.account.confirmEmail');
    }
}
