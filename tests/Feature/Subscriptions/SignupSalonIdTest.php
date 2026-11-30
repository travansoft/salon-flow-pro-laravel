<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class SignupSalonIdTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_web_register_uses_custom_salon_id_for_slug_and_subdomain(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['salon_id' => 'mejora2']))->assertRedirect();

        $this->assertDatabaseHas('tenants', ['slug' => 'mejora2', 'subdomain' => 'mejora2']);
    }

    public function test_api_register_uses_custom_salon_id(): void
    {
        $response = $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['salon_id' => 'mejora']));

        $response->assertCreated()->assertJsonPath('slug', 'mejora');
    }

    public function test_salon_id_is_generated_without_hyphens_when_omitted(): void
    {
        $response = $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['salon_name' => 'Mejora Make-Over!']));

        $response->assertCreated()->assertJsonPath('slug', 'mejoramakeover');
    }

    public function test_salon_id_rejects_invalid_formats_on_web_and_api(): void
    {
        foreach (['with-hyphen', 'ab', str_repeat('a', 31), 'has space', 'under_score'] as $invalid) {
            $this->post($this->mainUrl('/register'), $this->registrationPayload(['salon_id' => $invalid]))->assertSessionHasErrors('salon_id');
            $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['salon_id' => $invalid]))
                ->assertStatus(422)->assertJsonValidationErrors('salon_id');
        }

        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_salon_id_must_be_unique_against_slug_and_subdomain(): void
    {
        Tenant::factory()->create(['slug' => 'takenslug', 'subdomain' => 'othersub']);
        Tenant::factory()->create(['slug' => 'otherslug', 'subdomain' => 'takensub']);

        foreach (['takenslug', 'takensub'] as $taken) {
            $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['salon_id' => $taken]))
                ->assertStatus(422)->assertJsonValidationErrors('salon_id');
        }
    }

    public function test_salon_id_cannot_be_a_reserved_name(): void
    {
        foreach (['admin', 'www', 'api', 'mail', 'ftp', 'login', 'register'] as $reserved) {
            $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['salon_id' => $reserved]))
                ->assertStatus(422)->assertJsonValidationErrors('salon_id');
        }
    }

    public function test_signup_form_has_a_salon_id_field_with_helper_text(): void
    {
        $response = $this->get($this->mainUrl('/register'));

        $response->assertSee('name="salon_id"', false)->assertSee('cannot be changed later');
    }
}
