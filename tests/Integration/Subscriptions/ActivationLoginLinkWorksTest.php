<?php

namespace Tests\Integration\Subscriptions;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class ActivationLoginLinkWorksTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
    }

    public function test_the_sign_in_link_shown_after_activation_leads_to_the_salon_login_page(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload());
        $tenant = Tenant::query()->where('slug', 'glowstudio')->firstOrFail();

        $this->get(URL::temporarySignedRoute('registration.verify', now()->addHours(48), ['tenantId' => $tenant->id]));

        $this->get($this->mainUrl('/glowstudio/login'))->assertOk();
    }
}
