<?php

namespace App\Actions;

use App\Enums\ScreenshotSlot;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class MakeScreenshotVariants
{
    public const MaxWebpBytes = 150 * 1024;

    private const Qualities = [82, 74, 66, 58, 50, 40];

    /**
     * @return array{width: int, height: int, png: string, webp_small: string, webp_large: string}
     */
    public function execute(UploadedFile $file, ScreenshotSlot $slot): array
    {
        if (! $this->canResize()) {
            $this->fail('This server cannot resize images yet. Ask for the PHP GD extension to be installed.');
        }

        $png = (string) $file->get();
        $source = @imagecreatefromstring($png);

        if (! $source) {
            $this->fail('This file could not be read as a PNG image.');
        }

        imagepalettetotruecolor($source);
        $widths = $slot->webpWidths();

        return [
            'width' => imagesx($source),
            'height' => imagesy($source),
            'png' => base64_encode($png),
            'webp_small' => base64_encode($this->webp($source, $widths['small'])),
            'webp_large' => base64_encode($this->webp($source, $widths['large'])),
        ];
    }

    protected function canResize(): bool
    {
        return function_exists('imagewebp');
    }

    private function webp(GdImage $source, int $width): string
    {
        $resized = imagescale($source, min($width, imagesx($source)), -1, IMG_BICUBIC_FIXED);
        imagesavealpha($resized, true);

        foreach (self::Qualities as $quality) {
            ob_start();
            imagewebp($resized, null, $quality);
            $bytes = (string) ob_get_clean();

            if (strlen($bytes) <= self::MaxWebpBytes) {
                return $bytes;
            }
        }

        $this->fail('This image is too detailed to fit in 150 KB. Use a plainer screenshot.');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['image' => $message]);
    }
}
