<?php

namespace Tests\Integration\Email;

use App\Mail\VerifySalonMail;
use App\Models\Tenant;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailBrandingDeliveryTest extends TestCase
{
    public function test_delivered_verification_mail_carries_only_the_trava_salon_name(): void
    {
        config(['app.name' => 'SalonFlow Pro', 'mail.default' => 'array']);
        Mail::purge();

        $tenant = new Tenant(['name' => 'Glow Studio', 'slug' => 'glowstudio']);

        Mail::to('owner@example.com')->sendNow(new VerifySalonMail($tenant, 'https://example.test/verify', 14));

        $sent = Mail::mailer('array')->getSymfonyTransport()->messages()->first();
        $html = (string) $sent->getOriginalMessage()->getHtmlBody();

        $this->assertStringContainsString('Trava Salon', $html);
        $this->assertStringNotContainsString('SalonFlow', $html);
    }
}
