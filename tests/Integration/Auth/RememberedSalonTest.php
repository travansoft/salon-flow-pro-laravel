<?php

namespace Tests\Integration\Auth;

use App\Models\User;
use App\Services\RememberedSalonService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class RememberedSalonTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    public function test_signing_in_remembers_the_salon(): void
    {
        User::factory()->for($this->tenant)->create(['username' => 'front.desk', 'password' => bcrypt('secret123')]);

        $this->post($this->bySlugUrl('/login'), ['username' => 'front.desk', 'password' => 'secret123'])
            ->assertCookie(RememberedSalonService::CookieName, $this->tenant->slug);
    }

    public function test_a_failed_sign_in_remembers_nothing(): void
    {
        $this->post($this->bySlugUrl('/login'), ['username' => 'nobody', 'password' => 'wrong'])
            ->assertCookieMissing(RememberedSalonService::CookieName);
    }

    public function test_main_login_goes_straight_to_the_remembered_salon(): void
    {
        $this->withCookie(RememberedSalonService::CookieName, $this->tenant->slug)
            ->get('http://salonflow.test/login')
            ->assertRedirect($this->bySlugUrl('/login'));
    }

    public function test_not_your_salon_forgets_it_and_asks_again(): void
    {
        $this->withCookie(RememberedSalonService::CookieName, $this->tenant->slug)
            ->get('http://salonflow.test/login?change=1')
            ->assertOk()
            ->assertSee('name="salon_id"', false)
            ->assertCookieExpired(RememberedSalonService::CookieName);
    }

    public function test_a_remembered_salon_that_was_switched_off_is_asked_for_again(): void
    {
        $this->tenant->update(['is_active' => false]);

        $this->withCookie(RememberedSalonService::CookieName, $this->tenant->slug)
            ->get('http://salonflow.test/login')
            ->assertOk()
            ->assertSee('name="salon_id"', false);
    }
}
