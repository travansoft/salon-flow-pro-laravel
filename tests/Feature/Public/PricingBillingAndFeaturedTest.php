<?php

namespace Tests\Feature\Public;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class PricingBillingAndFeaturedTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
    }

    public function test_pricing_renders_monthly_state_by_default_with_yearly_prices_and_savings_in_markup(): void
    {
        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()
            ->assertSee('Save up to 17%')
            ->assertSee('&#8377;999<small> / month</small>', false)
            ->assertSee('&#8377;9,990<small> / year</small>', false)
            ->assertSee('&#8377;833 / month, billed yearly', false)
            ->assertSee('You save &#8377;1,998', false)
            ->assertSee('billing=monthly', false);
    }

    public function test_billing_query_param_renders_yearly_state_and_links(): void
    {
        $response = $this->get($this->mainUrl('/pricing?billing=yearly'));

        $response->assertOk()
            ->assertSee('/register?plan=growth&amp;mode=trial&amp;billing=yearly', false)
            ->assertSee('aria-current="true">Yearly', false);
    }

    public function test_plan_without_yearly_price_shows_monthly_only(): void
    {
        Plan::query()->where('slug', 'starter')->update(['price_yearly' => null]);

        $response = $this->get($this->mainUrl('/pricing?billing=yearly'));

        $response->assertOk()
            ->assertSee('/register?plan=starter&amp;mode=trial&amp;billing=monthly', false)
            ->assertDontSee('&#8377;4,990', false);
    }

    public function test_most_popular_badge_renders_only_on_featured_plan(): void
    {
        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'class="ribbon"'));
        $this->assertSame(1, substr_count($response->getContent(), 'card plan featured'));
    }

    public function test_register_carries_yearly_billing_period_and_price(): void
    {
        $response = $this->get($this->mainUrl('/register?plan=pro&mode=trial&billing=yearly'));

        $response->assertOk()
            ->assertSee('name="billing_period" value="yearly"', false)
            ->assertSee('19,990 / year (billed yearly)')
            ->assertSee('+ 18% GST');
    }

    public function test_register_ignores_yearly_when_plan_has_no_yearly_price_or_invalid_value(): void
    {
        Plan::query()->where('slug', 'pro')->update(['price_yearly' => null]);

        $this->get($this->mainUrl('/register?plan=pro&billing=yearly'))
            ->assertSee('name="billing_period" value="monthly"', false);
        $this->get($this->mainUrl('/register?plan=growth&billing=weekly'))
            ->assertSee('name="billing_period" value="monthly"', false);
    }

    public function test_api_register_accepts_and_echoes_billing_period(): void
    {
        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['billing_period' => 'yearly']))
            ->assertCreated()->assertJsonPath('billing_period', 'yearly');
        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['email' => 'b@example.com', 'salon_id' => 'other1', 'billing_period' => 'weekly']))
            ->assertStatus(422)->assertJsonValidationErrors('billing_period');
    }

    public function test_saving_a_featured_plan_unsets_the_flag_on_other_plans(): void
    {
        $admin = PlatformAdmin::factory()->create();
        $pro = Plan::query()->where('slug', 'pro')->firstOrFail();

        $this->actingAs($admin, 'super_admin')->putToSuperAdmin("/plans/{$pro->id}", [
            'name' => $pro->name,
            'slug' => $pro->slug,
            'price_monthly' => 1999,
            'max_users' => 25,
            'max_branches' => 3,
            'is_active' => 1,
            'is_featured' => 1,
        ])->assertRedirect();

        $this->assertSame(['pro'], Plan::query()->where('is_featured', true)->pluck('slug')->all());
        $this->assertDatabaseHas('super_admin_activity_logs', ['action' => 'plan.updated']);
    }
}
