<?php

namespace Tests\Feature\Marketing;

use App\Enums\ScreenshotSlot;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeScreenshotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_the_screens_in_order_below_the_features(): void
    {
        $response = $this->get(route('landing'))->assertOk();

        $response->assertSeeInOrder([
            'id="features"',
            'See it in action',
            ...array_map(fn (ScreenshotSlot $slot): string => e($slot->defaultCaption()), ScreenshotSlot::cases()),
            'Screens show sample data.',
            'data-position="screenshots"',
            'Built for your phone',
        ], false);
        $response->assertSee('Growth plan and above');
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('appointments-400.webp 400w', false);
        $response->assertSee('width="1236" height="2676"', false);
    }

    public function test_screenshot_links_carry_no_campaign_tags_and_no_gst_screens(): void
    {
        $content = $this->get(route('landing'))->getContent();

        $this->assertStringNotContainsString('utm_source=', $content);
        $this->assertDoesNotMatchRegularExpression('#images/screenshots/\S*(billing|bill|gst|dashboard|memberships)#', $content);
    }

    public function test_hidden_section_keeps_the_phone_picture(): void
    {
        app(PlatformSettingsService::class)->setMany(['mkt.screenshots.enabled' => '0']);

        $this->get(route('landing'))->assertOk()
            ->assertDontSee('See it in action')
            ->assertDontSee('data-position="screenshots"', false)
            ->assertSee('appointments-800.webp', false);
    }

    public function test_button_has_no_trial_event_without_a_trial(): void
    {
        app(PlatformSettingsService::class)->setMany([PlatformSettingsService::TrialDays => '0', PlatformSettingsService::LaunchOfferEnabled => '0']);

        $this->get(route('landing'))->assertOk()->assertDontSee('data-position="screenshots"', false);
    }

    public function test_every_built_in_image_exists_within_the_size_limit(): void
    {
        foreach (ScreenshotSlot::cases() as $slot) {
            $this->assertFileExists(public_path("{$slot->path()}.png"));

            foreach ($slot->webpWidths() as $width) {
                $webp = public_path("{$slot->path()}-{$width}.webp");

                $this->assertSame($width, getimagesize($webp)[0]);
                $this->assertLessThanOrEqual(150 * 1024, filesize($webp));
            }
        }
    }
}
