<?php

namespace Tests\Regression\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class LegalPagesAreNotTreatedAsSalonSlugFixTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    /**
     * Bug guard: the main domain also serves salons at /{slug}, so a legal
     * page path must reach the static page, never a salon dashboard or login.
     */
    public function test_legal_paths_render_the_page_and_do_not_redirect_to_a_salon_login(): void
    {
        foreach (['/disclaimer', '/terms-and-conditions', '/privacy-policy', '/app-privacy-policy', '/cancellation-and-refund-policy'] as $path) {
            $this->get("http://salonflow.test{$path}")->assertOk();
        }
    }
}
