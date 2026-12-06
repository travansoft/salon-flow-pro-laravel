<?php

namespace Tests\Integration\Email;

use App\Models\Tenant;
use App\Services\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminNotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function delivered(): Collection
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages();
    }

    public function test_salon_verified_mail_is_delivered_with_details_and_a_review_link(): void
    {
        config(['mail.default' => 'array']);
        Mail::purge();
        $service = app(AdminNotificationService::class);
        $service->save(['ops@example.com', 'boss@example.com']);
        $tenant = Tenant::factory()->create(['name' => 'Glow Studio', 'slug' => 'glowstudio', 'owner_email' => 'asha@example.com']);

        $service->salonVerified($tenant);

        $sent = $this->delivered()->first();
        $html = (string) $sent->getOriginalMessage()->getHtmlBody();
        $this->assertSame(['ops@example.com', 'boss@example.com'], collect($sent->getOriginalMessage()->getTo())->map->getAddress()->all());
        $this->assertStringContainsString('Glow Studio', $html);
        $this->assertStringContainsString('asha@example.com', $html);
        $this->assertStringContainsString("/admin/tenants/{$tenant->id}", $html);
        $this->assertStringNotContainsString('SalonFlow', $html);
    }

    public function test_nothing_is_delivered_without_recipients(): void
    {
        config(['mail.default' => 'array']);
        Mail::purge();

        app(AdminNotificationService::class)->salonVerified(Tenant::factory()->create());

        $this->assertCount(0, $this->delivered());
    }
}
