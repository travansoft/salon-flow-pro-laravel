<?php

namespace Tests\Unit\Marketing;

use App\Actions\MakeScreenshotVariants;
use App\Enums\ScreenshotSlot;
use App\Models\SiteScreenshot;
use App\Repositories\Contracts\SiteScreenshotRepositoryInterface;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\ScreenshotService;
use App\Services\PlatformSettingsService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use Illuminate\Database\QueryException;
use Mockery;
use Mockery\MockInterface;
use PDOException;
use Tests\TestCase;

class ScreenshotServiceTest extends TestCase
{
    /** @var array<string, ?string> */
    private array $stored = [];

    private MockInterface $repository;

    private MockInterface $platformSettings;

    private function service(): ScreenshotService
    {
        $settings = Mockery::mock(MarketingSettings::class);
        $settings->shouldReceive('stored')->andReturnUsing(fn (): array => $this->stored);
        $settings->shouldReceive('saved')->andReturnUsing(fn (string $group, string $field): ?string => filled($this->stored["mkt.{$group}.{$field}"] ?? null) ? $this->stored["mkt.{$group}.{$field}"] : null);
        $settings->shouldReceive('forget');

        $this->platformSettings->shouldReceive('setMany')->andReturnUsing(function (array $values): void {
            $this->stored = array_merge($this->stored, $values);
        });

        $logger = Mockery::mock(SuperAdminActivityLogger::class);
        $logger->shouldReceive('log');

        return new ScreenshotService($settings, $this->platformSettings, $this->repository, new MakeScreenshotVariants, $logger);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(SiteScreenshotRepositoryInterface::class);
        $this->platformSettings = Mockery::mock(PlatformSettingsService::class);
    }

    private function noReplacements(): void
    {
        $this->repository->shouldReceive('currentBySlot')->andReturn(collect());
    }

    public function test_defaults_need_nothing_saved(): void
    {
        $this->noReplacements();
        $service = $this->service();
        $all = $service->all();

        $this->assertTrue($service->sectionEnabled());
        $this->assertSame(['appointments', 'clients', 'services', 'bridal-events', 'inventory', 'computer'], $all->keys()->all());
        $this->assertSame('Growth plan and above', $all['inventory']['label']);
        $this->assertSame('', $all['clients']['label']);
        $this->assertSame('/images/screenshots/mobile/clients-400.webp', $all['clients']['small']);
        $this->assertSame('/images/screenshots/web/appointments-1600.webp', $all['computer']['large']);
        $this->assertFalse($all['clients']['replaced']);
    }

    public function test_moving_a_screen_renumbers_the_others(): void
    {
        $this->noReplacements();
        $service = $this->service();

        $service->update(ScreenshotSlot::Inventory, ['order' => 1], null);

        $this->assertSame(['inventory', 'appointments', 'clients', 'services', 'bridal-events', 'computer'], $service->all()->keys()->all());
        $this->assertSame([1, 2, 3, 4, 5, 6], $service->all()->pluck('order')->all());
    }

    public function test_an_empty_caption_returns_to_the_standard_one_and_an_empty_label_stays_empty(): void
    {
        $this->noReplacements();
        $service = $this->service();

        $service->update(ScreenshotSlot::Inventory, ['caption' => 'Mine', 'label' => 'Pro only', 'order' => 5], null);
        $service->update(ScreenshotSlot::Inventory, ['caption' => '', 'label' => '', 'order' => 5], null);

        $this->assertSame(ScreenshotSlot::Inventory->defaultCaption(), $service->all()['inventory']['caption']);
        $this->assertSame('', $service->all()['inventory']['label']);
    }

    public function test_the_section_can_be_switched_off(): void
    {
        $service = $this->service();

        $service->updateSection(false);

        $this->assertFalse($service->sectionEnabled());
    }

    public function test_a_replaced_image_is_served_from_the_upload(): void
    {
        $replacement = (new SiteScreenshot)->forceFill(['id' => 7, 'slot' => 'clients', 'width' => 900, 'height' => 1900]);
        $this->repository->shouldReceive('currentBySlot')->andReturn(collect(['clients' => $replacement]));

        $clients = $this->service()->all()['clients'];

        $this->assertSame('/images/screenshots/uploaded/7/small.webp', $clients['small']);
        $this->assertSame(900, $clients['width']);
        $this->assertTrue($clients['replaced']);
    }

    public function test_built_in_images_are_used_when_the_table_cannot_be_read(): void
    {
        $this->repository->shouldReceive('currentBySlot')->andThrow(new QueryException('sqlite', 'select', [], new PDOException('no such table')));

        $this->assertFalse($this->service()->all()['clients']['replaced']);
    }
}
