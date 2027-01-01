<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifySalonMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /** Set when the quoted length depends on a launch offer place still being free. */
    public ?int $fallbackTrialDays = null;

    public function __construct(
        public Tenant $tenant,
        public string $verificationUrl,
        public int $trialDays,
        public bool $payNow = false,
        ?int $fallbackTrialDays = null,
    ) {
        $this->fallbackTrialDays = $fallbackTrialDays;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your email to activate your Trava Salon account');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.verify-salon');
    }
}
