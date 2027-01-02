<?php

namespace Database\Factories;

use App\Enums\ScreenshotSlot;
use App\Models\SiteScreenshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SiteScreenshot> */
class SiteScreenshotFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'slot' => ScreenshotSlot::Clients,
            'width' => 1236,
            'height' => 2676,
            'png' => base64_encode('png-bytes'),
            'webp_small' => base64_encode('small-webp-bytes'),
            'webp_large' => base64_encode('large-webp-bytes'),
        ];
    }
}
