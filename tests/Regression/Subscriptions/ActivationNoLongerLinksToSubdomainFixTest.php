<?php

namespace Tests\Regression\Subscriptions;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class ActivationNoLongerLinksToSubdomainFixTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
    }

    public function test_activation_page_no_longer_sends_the_owner_to_salon_subdomain(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload());
        $tenant = Tenant::query()->where('slug', 'glowstudio')->firstOrFail();
        $mainDomain = config('tenancy.main_domain');

        $response = $this->followingRedirects()->get(URL::temporarySignedRoute('registration.verify', now()->addHours(48), ['tenantId' => $tenant->id]));

        $response->assertDontSee("//{$tenant->subdomain}.{$mainDomain}", false)
            ->assertSee("//{$mainDomain}/{$tenant->slug}/login", false);
    }
}
