<?php

namespace Tests\Unit\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Tenant;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class TenantProvisioningServiceTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
    }

    public function test_identifier_is_lowercase_alphanumeric_from_salon_name(): void
    {
        $identifier = app(TenantProvisioningService::class)->uniqueIdentifier("Glow & Shine Studio's!");

        $this->assertSame('glowshinestudios', $identifier);
    }

    public function test_identifier_gets_numeric_suffix_on_collision(): void
    {
        Tenant::factory()->create(['slug' => 'glowstudio', 'subdomain' => 'glowstudio']);
        Tenant::factory()->create(['slug' => 'glowstudio2', 'subdomain' => 'glowstudio2']);

        $identifier = app(TenantProvisioningService::class)->uniqueIdentifier('Glow Studio');

        $this->assertSame('glowstudio3', $identifier);
    }

    public function test_identifier_avoids_a_subdomain_already_taken_by_another_slug(): void
    {
        Tenant::factory()->create(['slug' => 'other', 'subdomain' => 'glowstudio']);

        $identifier = app(TenantProvisioningService::class)->uniqueIdentifier('Glow Studio');

        $this->assertSame('glowstudio2', $identifier);
    }

    public function test_identifier_never_uses_a_reserved_name(): void
    {
        $service = app(TenantProvisioningService::class);

        foreach (['Admin', 'API', 'Login', 'Register', 'WWW', 'Mail'] as $name) {
            $identifier = $service->uniqueIdentifier($name);

            $this->assertSame(strtolower($name).'2', $identifier);
        }
    }

    public function test_identifier_falls_back_when_name_has_no_usable_characters(): void
    {
        $identifier = app(TenantProvisioningService::class)->uniqueIdentifier('!!!');

        $this->assertMatchesRegularExpression('/^salon\d+$/', $identifier);
    }

    public function test_identifier_strips_hyphens_spaces_and_punctuation(): void
    {
        $identifier = app(TenantProvisioningService::class)->uniqueIdentifier('Mejora Make-Over!');

        $this->assertSame('mejoramakeover', $identifier);
    }

    public function test_identifier_for_a_very_short_name_gets_salon_prefix_and_digits(): void
    {
        $identifier = app(TenantProvisioningService::class)->uniqueIdentifier('A-b');

        $this->assertMatchesRegularExpression('/^salon\d+$/', $identifier);
    }

    public function test_collision_suffix_has_no_hyphen_and_respects_max_length(): void
    {
        $long = str_repeat('a', 30);
        Tenant::factory()->create(['slug' => $long, 'subdomain' => $long]);

        $identifier = app(TenantProvisioningService::class)->uniqueIdentifier(str_repeat('a', 50));

        $this->assertSame(str_repeat('a', 29).'2', $identifier);
    }

    public function test_provision_uses_a_custom_salon_id_when_given(): void
    {
        $result = app(TenantProvisioningService::class)->provision([...$this->provisionData(), 'salon_id' => 'myowncode']);

        $this->assertSame('myowncode', $result['tenant']->slug);
        $this->assertSame('myowncode', $result['tenant']->subdomain);
    }

    public function test_identifier_is_truncated_to_a_safe_length(): void
    {
        $identifier = app(TenantProvisioningService::class)->uniqueIdentifier(str_repeat('a', 120));

        $this->assertSame(30, strlen($identifier));
    }

    public function test_provision_creates_inactive_pending_tenant_on_trial_plan(): void
    {
        $result = app(TenantProvisioningService::class)->provision($this->provisionData());

        $this->assertFalse($result['tenant']->is_active);
        $this->assertSame(SubscriptionStatus::PendingVerification, $result['tenant']->subscription_status);
        $this->assertSame('growth', $result['tenant']->plan->slug);
        $this->assertSame('asha@example.com', $result['tenant']->owner_email);
    }

    public function test_provision_throws_when_owner_role_is_missing(): void
    {
        Role::query()->delete();

        $this->expectException(RuntimeException::class);

        app(TenantProvisioningService::class)->provision($this->provisionData());
    }

    /** @return array<string, string> */
    private function provisionData(): array
    {
        return [
            'salon_name' => 'Glow Studio',
            'owner_name' => 'Asha Nair',
            'email' => 'asha@example.com',
            'phone' => '9876543210',
            'username' => 'asha',
            'password' => 'secret-pass-1',
        ];
    }
}
