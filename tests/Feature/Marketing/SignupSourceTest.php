<?php

namespace Tests\Feature\Marketing;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class SignupSourceTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        Plan::factory()->create(['slug' => 'growth']);
        Mail::fake();
    }

    /** @return array<string, mixed> */
    private function signup(array $overrides = []): array
    {
        return array_merge([
            'salon_name' => 'Glow Studio',
            'owner_name' => 'Priya',
            'email' => 'priya@example.com',
            'phone' => '9876543210',
            'username' => 'priya',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'salon_id' => 'glowstudio',
        ], $overrides);
    }

    public function test_the_first_source_seen_is_saved_on_registration_and_cut_to_80_characters(): void
    {
        $long = str_repeat('a', 100);

        $this->get(route('landing', ['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => $long]));
        $this->get(route('pricing', ['utm_source' => 'facebook']));
        $this->post(route('registration.store'), $this->signup());

        $tenant = Tenant::query()->where('slug', 'glowstudio')->firstOrFail();
        $this->assertSame('google', $tenant->utm_source);
        $this->assertSame('cpc', $tenant->utm_medium);
        $this->assertSame(str_repeat('a', 80), $tenant->utm_campaign);
        $this->assertNull($tenant->utm_content);
    }

    public function test_registration_works_without_a_source_for_a_paid_signup(): void
    {
        $this->post(route('registration.store'), $this->signup(['pay_now' => '1']))->assertRedirect(route('registration.sent'));

        $this->assertDatabaseHas('tenants', ['slug' => 'glowstudio', 'utm_source' => null, 'signup_mode' => 'pay_now']);
    }

    public function test_array_parameters_are_ignored(): void
    {
        $this->get(route('landing').'?utm_source[]=x')->assertOk();

        $this->assertNull(session('signup_source'));
    }

    public function test_sign_up_event_is_queued_once_without_personal_details(): void
    {
        $response = $this->post(route('registration.store'), $this->signup());

        $response->assertSessionHas('analytics_events', [['name' => 'sign_up', 'params' => ['plan' => 'growth', 'mode' => 'trial', 'billing' => 'monthly']]]);
    }

    public function test_email_verification_lands_on_a_clean_address(): void
    {
        $this->post(route('registration.store'), $this->signup());
        $tenant = Tenant::query()->firstOrFail();

        $url = URL::temporarySignedRoute('registration.verify', now()->addHour(), ['tenantId' => $tenant->id]);

        $this->get($url)->assertRedirect(route('registration.verified'))->assertSessionHas('analytics_events', [['name' => 'trial_verified', 'params' => ['plan' => 'growth']]]);
        $this->get(route('registration.verified'))->assertOk()->assertSee('glowstudio');
        $this->get($url)->assertRedirect(route('registration.verified'))->assertSessionMissing('analytics_events');
    }

    public function test_verified_page_without_a_verification_goes_to_registration(): void
    {
        $this->get(route('registration.verified'))->assertRedirect(route('registration.create'));
    }

    public function test_salon_list_shows_escaped_sources_and_filters_by_source_and_date(): void
    {
        Tenant::factory()->create(['name' => 'Campaign Salon', 'utm_source' => '<b>ad</b>', 'created_at' => now()->subDays(2)]);
        Tenant::factory()->create(['name' => 'Direct Salon', 'created_at' => now()->subDays(20)]);
        $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin');

        $this->getFromSuperAdmin('/tenants')->assertOk()->assertDontSee('<b>ad</b>', false)->assertSee('&lt;b&gt;ad&lt;/b&gt;', false);
        $this->getFromSuperAdmin('/tenants?source='.urlencode('<b>ad</b>'))->assertSee('Campaign Salon')->assertDontSee('Direct Salon');
        $this->getFromSuperAdmin('/tenants?source=(direct)')->assertSee('Direct Salon')->assertDontSee('Campaign Salon');
        $this->getFromSuperAdmin('/tenants?from='.now()->subDays(5)->toDateString())->assertSee('Campaign Salon')->assertDontSee('Direct Salon');
    }
}
