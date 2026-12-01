<?php

namespace Tests\Unit\Email;

use App\Mail\VerifySalonMail;
use App\Models\Tenant;
use Tests\TestCase;

class MailBrandingTest extends TestCase
{
    private function mailable(): VerifySalonMail
    {
        config(['app.name' => 'SalonFlow Pro']);

        $tenant = new Tenant(['name' => 'Glow Studio', 'slug' => 'glowstudio']);

        return new VerifySalonMail($tenant, 'https://example.test/verify', 14);
    }

    public function test_html_mail_shows_trava_salon_in_header_and_footer(): void
    {
        $mail = $this->mailable();

        $mail->assertSeeInHtml('Trava Salon');
        $mail->assertSeeInHtml('© '.date('Y').' Trava Salon', false);
    }

    public function test_html_mail_never_shows_the_app_name(): void
    {
        $this->mailable()->assertDontSeeInHtml('SalonFlow');
    }

    public function test_text_mail_never_shows_the_app_name(): void
    {
        $mail = $this->mailable();

        $mail->assertSeeInText('Trava Salon');
        $mail->assertDontSeeInText('SalonFlow');
    }

    public function test_brand_defaults_to_trava_salon(): void
    {
        $this->assertSame('Trava Salon', config('mail.brand'));
    }
}
