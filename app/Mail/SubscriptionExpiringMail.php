<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionExpiringMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Tenant $tenant,
        public int $daysLeft,
        public string $validUntil,
        public string $renewUrl,
    ) {}

    public function envelope(): Envelope
    {
        $unit = $this->daysLeft === 1 ? 'day' : 'days';

        return new Envelope(subject: "Your Trava Salon access ends in {$this->daysLeft} {$unit}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.subscription-expiring');
    }
}
