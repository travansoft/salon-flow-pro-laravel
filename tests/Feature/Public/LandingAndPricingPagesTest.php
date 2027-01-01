<?php

namespace Tests\Feature\Public;

use App\Enums\PlanFeature;
use App\Models\Plan;
use App\Models\PlatformSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\OpensLaunchOffer;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class LandingAndPricingPagesTest extends TestCase
{
    use OpensLaunchOffer;
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        $this->closeLaunchOffer();
    }

    public function test_landing_shows_hero_feature_headings_and_ctas(): void
    {
        $response = $this->get($this->mainUrl('/'));

        $response->assertOk()
            ->assertSee('Run the floor, not the paperwork.')
            ->assertSee('Everything your salon needs')
            ->assertSee('Built for your phone')
            ->assertSee('How it works')
            ->assertSee('Who it is for')
            ->assertSee('Start your 30-day free trial')
            ->assertSee('See pricing')
            ->assertSee('View plans')
            ->assertSee('id="features"', false)
            ->assertSee(route('pricing'), false)
            ->assertSee(route('registration.create'), false);
    }

    public function test_landing_has_no_pricing_cards_or_signup_form(): void
    {
        $response = $this->get($this->mainUrl('/'));

        $response->assertOk()
            ->assertDontSee('Buy now')
            ->assertDontSee('/ month')
            ->assertDontSee('name="salon_name"', false);
    }

    public function test_landing_uses_get_started_when_trial_is_disabled(): void
    {
        PlatformSetting::query()->where('key', 'trial_days')->update(['value' => '0']);

        $response = $this->get($this->mainUrl('/'));

        $response->assertOk()->assertSee('Get started')->assertDontSee('free trial');
    }

    public function test_pricing_lists_all_active_plans_with_register_links(): void
    {
        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()->assertSee('Pricing')->assertSee('Prices exclude 18% GST.');
        foreach (Plan::query()->where('is_active', true)->get() as $plan) {
            $response->assertSee($plan->name)
                ->assertSee("/register?plan={$plan->slug}&amp;mode=trial", false)
                ->assertSee("/register?plan={$plan->slug}&amp;mode=pay", false);
        }
    }

    public function test_pricing_comparison_table_has_a_row_per_feature_and_limits(): void
    {
        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()->assertSee('Compare plans')->assertSee('Users')->assertSee('Branches')->assertSee('Price');
        foreach (PlanFeature::cases() as $feature) {
            $response->assertSee("<th scope=\"row\">{$feature->label()}</th>", false);
        }
    }

    public function test_pricing_shows_faq(): void
    {
        $this->get($this->mainUrl('/pricing'))->assertOk()
            ->assertSee('How does the trial work?')
            ->assertSee('Is there a contract?');
    }

    public function test_pricing_hides_trial_buttons_when_trial_days_is_zero(): void
    {
        PlatformSetting::query()->where('key', 'trial_days')->update(['value' => '0']);

        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()->assertSee('Buy now')->assertDontSee('mode=trial', false);
    }

    public function test_pricing_excludes_inactive_plans(): void
    {
        $plan = Plan::query()->where('is_active', true)->firstOrFail();
        $plan->update(['is_active' => false]);

        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()->assertDontSee("plan={$plan->slug}&amp;", false);
    }

    public function test_navigation_links_appear_on_public_pages(): void
    {
        foreach (['/', '/pricing', '/about', '/register'] as $path) {
            $this->get($this->mainUrl($path))->assertOk()
                ->assertSee(route('landing').'#features', false)
                ->assertSee(route('pricing'), false)
                ->assertSee(route('about'), false)
                ->assertSee('class="nav-cta" href="'.route('registration.create').'"', false);
        }
    }

    public function test_footer_links_point_to_pricing_and_register(): void
    {
        $this->get($this->mainUrl('/about'))->assertOk()
            ->assertSee('<a href="'.route('pricing').'">Pricing</a>', false)
            ->assertSee('<a href="'.route('registration.create').'">Start free trial</a>', false);
    }
}
