<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class SalonLoginStepsTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    public function test_main_login_asks_only_for_the_salon_id(): void
    {
        $this->get('http://salonflow.test/login')
            ->assertOk()
            ->assertSee('name="salon_id"', false)
            ->assertSee('Continue')
            ->assertDontSee('name="username"', false)
            ->assertDontSee('name="password"', false);
    }

    public function test_a_known_salon_id_opens_that_salons_login(): void
    {
        $this->post('http://salonflow.test/login', ['salon_id' => '  '.strtoupper($this->tenant->slug).' '])
            ->assertRedirect($this->bySlugUrl('/login'));
    }

    public function test_salon_login_shows_the_name_and_logo_and_no_salon_id_box(): void
    {
        $this->tenant->update(['ui_logo' => 'https://cdn.test/logo.png']);

        $this->get($this->bySlugUrl('/login'))
            ->assertOk()
            ->assertSee($this->tenant->name)
            ->assertSee('src="https://cdn.test/logo.png"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('name="salon_id"', false);
    }

    public function test_salon_without_a_logo_shows_its_initial(): void
    {
        $this->tenant->update(['name' => 'Glow', 'ui_logo' => null]);

        $this->get($this->bySlugUrl('/login'))
            ->assertOk()
            ->assertSee('aria-hidden="true">G</div>', false);
    }

    public function test_an_unknown_salon_id_is_rejected(): void
    {
        $this->from('http://salonflow.test/login')
            ->post('http://salonflow.test/login', ['salon_id' => 'nobody'])
            ->assertRedirect('http://salonflow.test/login')
            ->assertSessionHasErrors(['salon_id' => 'We could not find that Salon ID.']);
    }

    public function test_an_inactive_salon_is_treated_as_unknown(): void
    {
        $this->tenant->update(['is_active' => false]);

        $this->post('http://salonflow.test/login', ['salon_id' => $this->tenant->slug])
            ->assertSessionHasErrors('salon_id');
    }

    public function test_salon_id_is_required(): void
    {
        $this->post('http://salonflow.test/login', [])->assertSessionHasErrors('salon_id');
    }

    public function test_salon_id_guessing_is_limited(): void
    {
        foreach (range(1, 20) as $attempt) {
            $this->post('http://salonflow.test/login', ['salon_id' => "guess{$attempt}"]);
        }

        $this->post('http://salonflow.test/login', ['salon_id' => 'guess21'])->assertTooManyRequests();
    }
}
