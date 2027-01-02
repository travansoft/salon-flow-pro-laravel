<?php

namespace Tests\Regression\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class SignInStaysInsideTheSalonFixTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        User::factory()->for($this->tenant)->create(['username' => 'front.desk', 'password' => bcrypt('secret123')]);
    }

    /**
     * Guard: sign-in moved from the main /login page to the salon's own page,
     * so that page must keep ignoring a remembered address in another salon.
     */
    public function test_sign_in_does_not_follow_an_address_in_another_salon(): void
    {
        $this->withSession(['url.intended' => 'http://salonflow.test/othersalon/clients'])
            ->post($this->bySlugUrl('/login'), ['username' => 'front.desk', 'password' => 'secret123'])
            ->assertRedirect($this->bySlugUrl('/dashboard'));
    }

    public function test_sign_in_still_returns_to_the_page_asked_for_in_this_salon(): void
    {
        $this->withSession(['url.intended' => $this->bySlugUrl('/clients')])
            ->post($this->bySlugUrl('/login'), ['username' => 'front.desk', 'password' => 'secret123'])
            ->assertRedirect($this->bySlugUrl('/clients'));
    }
}
