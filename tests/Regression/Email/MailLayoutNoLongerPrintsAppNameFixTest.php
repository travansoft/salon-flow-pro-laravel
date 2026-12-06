<?php

namespace Tests\Regression\Email;

use App\Mail\VerifySalonMail;
use App\Models\Tenant;
use Tests\TestCase;

class MailLayoutNoLongerPrintsAppNameFixTest extends TestCase
{
    public function test_mail_header_and_footer_no_longer_show_salonflow_pro(): void
    {
        config(['app.name' => 'SalonFlow Pro']);

        $tenant = new Tenant(['name' => 'Glow Studio', 'slug' => 'glowstudio']);

        (new VerifySalonMail($tenant, 'https://example.test/verify', 14))->assertDontSeeInHtml('SalonFlow Pro');
    }
}
