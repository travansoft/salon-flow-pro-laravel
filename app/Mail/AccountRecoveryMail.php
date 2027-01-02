<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Deliberately not queued: a queued copy would store the links in the jobs table. */
class AccountRecoveryMail extends Mailable
{
    /** @param array<int, array{salon_name: string, salon_id: string, username: string, url: string}> $accounts */
    public function __construct(
        public array $accounts,
        public string $subjectLine,
        public string $intro,
        public int $linkMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.account.recovery');
    }
}
