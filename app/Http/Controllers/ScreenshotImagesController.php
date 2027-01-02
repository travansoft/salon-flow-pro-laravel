<?php

namespace App\Http\Controllers;

use App\Services\Marketing\ScreenshotService;
use Illuminate\Http\Response;

class ScreenshotImagesController extends Controller
{
    private const Variants = [
        'small.webp' => ['webp_small', 'image/webp'],
        'large.webp' => ['webp_large', 'image/webp'],
        'full.png' => ['png', 'image/png'],
    ];

    public function show(ScreenshotService $screenshots, int $screenshotId, string $variant): Response
    {
        $screenshot = $screenshots->find($screenshotId);

        abort_if($screenshot === null, 404);

        [$column, $type] = self::Variants[$variant];

        // A replacement gets a new id, so the address can be cached for good.
        return response(base64_decode($screenshot->{$column}), 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
