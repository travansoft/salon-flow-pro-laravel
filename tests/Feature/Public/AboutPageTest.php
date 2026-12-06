<?php

namespace Tests\Feature\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    public function test_about_page_is_public_and_describes_the_product_and_company(): void
    {
        $response = $this->get('http://salonflow.test/about');

        $response->assertOk()
            ->assertSee('About Trava Salon')
            ->assertSee('Built by TravanSoft')
            ->assertSee('support@travansoft.com')
            ->assertSee('images/travansoft-logo.png', false);
    }

    public function test_footer_links_to_travansoft_and_shows_its_logo_on_the_landing_page(): void
    {
        $response = $this->get('http://salonflow.test/');

        $response->assertOk()
            ->assertSee('href="https://travansoft.com/"', false)
            ->assertSee('images/travansoft-logo-white.png', false)
            ->assertSee(route('about'), false);
    }

    public function test_footer_appears_on_the_about_page(): void
    {
        $response = $this->get('http://salonflow.test/about');

        $response->assertSee('images/travansoft-logo-white.png', false)
            ->assertSee('www.travansoft.com');
    }
}
