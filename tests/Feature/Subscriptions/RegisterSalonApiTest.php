<?php

namespace Tests\Feature\Subscriptions;

use App\Mail\VerifySalonMail;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\OpensLaunchOffer;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class RegisterSalonApiTest extends TestCase
{
    use OpensLaunchOffer;
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
        $this->closeLaunchOffer();
    }

    public function test_register_returns_201_with_slug_and_email(): void
    {
        $response = $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload());

        $response->assertCreated()
            ->assertJsonStructure(['message', 'slug', 'email'])
            ->assertJsonFragment(['slug' => 'glowstudio', 'email' => 'asha@example.com']);
        Mail::assertQueued(VerifySalonMail::class);
    }

    public function test_register_validates_input_with_422(): void
    {
        $response = $this->postJson($this->mainUrl('/api/v1/register'), []);

        $response->assertStatus(422)->assertJsonValidationErrors(['salon_name', 'owner_name', 'email', 'phone', 'username', 'password']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload());

        $response = $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['salon_name' => 'Second']));

        $response->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_register_with_filled_honeypot_returns_success_without_creating_anything(): void
    {
        $response = $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['website' => 'spam']));

        $response->assertCreated()->assertJsonFragment(['email' => 'asha@example.com']);
        $this->assertDatabaseCount('tenants', 0);
        Mail::assertNothingQueued();
    }

    public function test_register_is_throttled(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['email' => "user{$attempt}@example.com"]));
        }

        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['email' => 'user6@example.com']))
            ->assertStatus(429);
    }

    public function test_register_on_main_domain_does_not_collide_with_slug_api_group(): void
    {
        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload())->assertCreated();

        $this->postJson($this->mainUrl('/glowstudio/api/v1/register'), $this->registrationPayload())->assertNotFound();
    }

    public function test_plans_endpoint_lists_active_plans_and_trial_days(): void
    {
        Plan::query()->where('slug', 'pro')->update(['is_active' => false]);

        $response = $this->getJson($this->mainUrl('/api/v1/plans'));

        $response->assertOk()
            ->assertJsonPath('trial_days', 30)
            ->assertJsonCount(2, 'plans')
            ->assertJsonStructure(['plans' => [['slug', 'name', 'price_monthly', 'price_yearly', 'extra_branch_price', 'max_users', 'max_branches', 'features', 'is_featured']]])
            ->assertJsonPath('plans.0.slug', 'starter')
            ->assertJsonPath('plans.0.price_monthly', 499);
    }
}
