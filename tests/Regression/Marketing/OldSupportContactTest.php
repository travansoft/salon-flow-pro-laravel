<?php

namespace Tests\Regression\Marketing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class OldSupportContactTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    public function test_public_pages_no_longer_show_the_old_company_contacts(): void
    {
        foreach (['landing', 'pricing', 'about', 'terms', 'privacy', 'refundPolicy', 'disclaimer'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('href="tel:+919656196174"', false)
                ->assertSee('mailto:salon@trava.co.in', false)
                ->assertDontSee('support@travansoft.com')
                ->assertDontSee('94953');
        }
    }
}
