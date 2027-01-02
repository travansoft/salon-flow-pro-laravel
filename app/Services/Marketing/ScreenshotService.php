<?php

namespace App\Services\Marketing;

use App\Actions\MakeScreenshotVariants;
use App\Enums\ScreenshotSlot;
use App\Models\SiteScreenshot;
use App\Repositories\Contracts\SiteScreenshotRepositoryInterface;
use App\Services\PlatformSettingsService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * The public site screenshots. Every text has a built-in default and every
 * image a built-in file, so the site needs nothing saved to show them.
 *
 * @phpstan-type Screenshot array{
 *     slot: ScreenshotSlot,
 *     caption: string,
 *     label: string,
 *     order: int,
 *     alt: string,
 *     width: int,
 *     height: int,
 *     png: string,
 *     small: string,
 *     smallWidth: int,
 *     large: string,
 *     largeWidth: int,
 *     replaced: bool,
 * }
 */
class ScreenshotService
{
    private const Group = 'screenshots';

    public function __construct(
        private MarketingSettings $settings,
        private PlatformSettingsService $platformSettings,
        private SiteScreenshotRepositoryInterface $screenshots,
        private MakeScreenshotVariants $makeVariants,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    public function sectionEnabled(): bool
    {
        return $this->settings->saved(self::Group, 'enabled') !== '0';
    }

    /** @return Collection<string, Screenshot> phones in their chosen order, then the computer screen */
    public function all(): Collection
    {
        $replacements = $this->replacements();

        return collect(ScreenshotSlot::phones())
            ->map(fn (ScreenshotSlot $slot, int $index): array => $this->describe($slot, $index + 1, $replacements->get($slot->value)))
            // The sort is stable, so equal positions keep the standard order.
            ->sortBy('order')
            ->values()
            ->push($this->describe(ScreenshotSlot::Computer, count(ScreenshotSlot::phones()) + 1, $replacements->get(ScreenshotSlot::Computer->value)))
            ->keyBy(fn (array $screenshot): string => $screenshot['slot']->value);
    }

    public function updateSection(bool $enabled): void
    {
        if ($enabled === $this->sectionEnabled()) {
            return;
        }

        $this->save(['enabled' => $enabled ? '1' : '0']);
        $this->log('section switched '.($enabled ? 'on' : 'off'));
    }

    /** @param array{caption?: ?string, label?: ?string, order?: int|string|null} $input */
    public function update(ScreenshotSlot $slot, array $input, ?UploadedFile $image): void
    {
        $before = $this->all()->get($slot->value);

        // Resizing runs first so a rejected image leaves the texts unchanged.
        $variants = $image === null ? null : $this->makeVariants->execute($image, $slot);

        $caption = trim((string) ($input['caption'] ?? ''));
        $label = trim((string) ($input['label'] ?? ''));

        $values = [
            "{$slot->value}_caption" => $caption === '' ? null : $caption,
            // An empty label is kept, so a standard label can be removed.
            "{$slot->value}_label" => $label,
        ];

        if (! $slot->isComputer()) {
            $values += $this->orderValues($slot, (int) ($input['order'] ?? $before['order']));
        }

        $this->save($values);

        $after = $this->all()->get($slot->value);

        foreach (['caption', 'label', 'order'] as $field) {
            if ($before[$field] !== $after[$field]) {
                $this->log("{$slot->title()} {$field}: {$before[$field]} -> {$after[$field]}");
            }
        }

        if ($variants !== null) {
            $this->screenshots->replace($slot, $variants);
            $this->log("{$slot->title()} image replaced");
        }
    }

    public function find(int $id): ?SiteScreenshot
    {
        return $this->screenshots->find($id);
    }

    /**
     * Moves one phone screen to a position and renumbers the rest around it.
     *
     * @return array<string, string>
     */
    private function orderValues(ScreenshotSlot $moved, int $position): array
    {
        $slots = $this->all()
            ->reject(fn (array $screenshot): bool => $screenshot['slot']->isComputer() || $screenshot['slot'] === $moved)
            ->keys()
            ->all();

        array_splice($slots, $position - 1, 0, [$moved->value]);

        $values = [];

        foreach ($slots as $index => $slot) {
            $values["{$slot}_order"] = (string) ($index + 1);
        }

        return $values;
    }

    /** @return Collection<string, SiteScreenshot> */
    private function replacements(): Collection
    {
        try {
            return $this->screenshots->currentBySlot();
        } catch (QueryException $exception) {
            // The home page must still render if the migration has not run yet.
            report($exception);

            return collect();
        }
    }

    /** @return Screenshot */
    private function describe(ScreenshotSlot $slot, int $standardOrder, ?SiteScreenshot $replacement): array
    {
        $stored = $this->settings->stored();
        $labelKey = MarketingSettings::key(self::Group, "{$slot->value}_label");
        $widths = $slot->webpWidths();

        [$width, $height] = $replacement ? [$replacement->width, $replacement->height] : $slot->builtInSize();

        $url = fn (string $variant, string $builtIn): string => $replacement
            ? route('screenshots.image', ['screenshotId' => $replacement->id, 'variant' => $variant], false)
            : "/{$slot->path()}{$builtIn}";

        return [
            'slot' => $slot,
            'caption' => $this->settings->saved(self::Group, "{$slot->value}_caption") ?? $slot->defaultCaption(),
            'label' => array_key_exists($labelKey, $stored) ? (string) $stored[$labelKey] : $slot->defaultLabel(),
            'order' => (int) ($this->settings->saved(self::Group, "{$slot->value}_order") ?? $standardOrder),
            'alt' => $slot->alt(),
            'width' => $width,
            'height' => $height,
            'png' => $url('full.png', '.png'),
            'small' => $url('small.webp', "-{$widths['small']}.webp"),
            'smallWidth' => $widths['small'],
            'large' => $url('large.webp', "-{$widths['large']}.webp"),
            'largeWidth' => $widths['large'],
            'replaced' => $replacement !== null,
        ];
    }

    /** @param array<string, ?string> $values */
    private function save(array $values): void
    {
        $prefixed = [];

        foreach ($values as $field => $value) {
            $prefixed[MarketingSettings::key(self::Group, $field)] = $value;
        }

        $this->platformSettings->setMany($prefixed);
        $this->settings->forget();
    }

    private function log(string $change): void
    {
        $this->activityLogger->log('marketing_settings.updated', "Screenshots: {$change}");
    }
}
