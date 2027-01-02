<?php

namespace App\Repositories\Contracts;

use App\Enums\ScreenshotSlot;
use App\Models\SiteScreenshot;
use Illuminate\Support\Collection;

interface SiteScreenshotRepositoryInterface
{
    /** @return Collection<string, SiteScreenshot> keyed by slot, without the image data */
    public function currentBySlot(): Collection;

    public function find(int $id): ?SiteScreenshot;

    /**
     * Soft deletes whatever the slot showed before.
     *
     * @param  array{width: int, height: int, png: string, webp_small: string, webp_large: string}  $image
     */
    public function replace(ScreenshotSlot $slot, array $image): SiteScreenshot;
}
