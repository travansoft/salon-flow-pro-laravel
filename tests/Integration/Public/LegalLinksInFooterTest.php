<?php

namespace Tests\Integration\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class LegalLinksInFooterTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    public function test_every_public_page_footer_links_to_all_four_legal_pages(): void
    {
        foreach (['/', '/pricing', '/about', '/register', '/privacy-policy'] as $path) {
            $this->get("http://salonflow.test{$path}")
                ->assertOk()
                ->assertSee(route('disclaimer'), false)
                ->assertSee(route('terms'), false)
                ->assertSee(route('privacy'), false)
                ->assertSee(route('refundPolicy'), false);
        }
    }

    public function test_legal_pages_link_to_each_other(): void
    {
        $this->get('http://salonflow.test/terms-and-conditions')
            ->assertSee(route('refundPolicy'), false)
            ->assertSee(route('privacy'), false)
            ->assertSee(route('disclaimer'), false);
    }
}
