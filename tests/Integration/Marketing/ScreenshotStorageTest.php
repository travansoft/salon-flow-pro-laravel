<?php

namespace Tests\Integration\Marketing;

use App\Enums\ScreenshotSlot;
use App\Models\SiteScreenshot;
use App\Repositories\Contracts\SiteScreenshotRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScreenshotStorageTest extends TestCase
{
    use RefreshDatabase;

    private function imageUrl(string $path): string
    {
        return 'http://'.config('tenancy.main_domain')."/images/screenshots/uploaded/{$path}";
    }

    /** @return array{width: int, height: int, png: string, webp_small: string, webp_large: string} */
    private function image(string $body): array
    {
        return ['width' => 1236, 'height' => 2676, 'png' => base64_encode("png-{$body}"), 'webp_small' => base64_encode("small-{$body}"), 'webp_large' => base64_encode("large-{$body}")];
    }

    public function test_replacing_an_image_soft_deletes_the_previous_one(): void
    {
        $repository = app(SiteScreenshotRepositoryInterface::class);

        $first = $repository->replace(ScreenshotSlot::Clients, $this->image('one'));
        $second = $repository->replace(ScreenshotSlot::Clients, $this->image('two'));

        $this->assertSoftDeleted($first);
        $this->assertSame($second->id, $repository->currentBySlot()['clients']->id);
        $this->assertDatabaseCount('site_screenshots', 2);
    }

    public function test_uploaded_images_are_served_with_long_caching_and_no_cookies(): void
    {
        $screenshot = SiteScreenshot::factory()->create();

        $response = $this->get($this->imageUrl("{$screenshot->id}/small.webp"))->assertOk();

        $this->assertSame('small-webp-bytes', $response->getContent());
        $response->assertHeader('Content-Type', 'image/webp');
        $this->assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
        $this->assertEmpty($response->headers->getCookies());
    }

    public function test_replaced_and_unknown_images_are_not_served(): void
    {
        $screenshot = SiteScreenshot::factory()->create();
        $screenshot->delete();

        $this->get($this->imageUrl("{$screenshot->id}/small.webp"))->assertNotFound();
        $this->get($this->imageUrl('999/full.png'))->assertNotFound();
    }
}
