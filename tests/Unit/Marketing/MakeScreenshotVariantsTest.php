<?php

namespace Tests\Unit\Marketing;

use App\Actions\MakeScreenshotVariants;
use App\Enums\ScreenshotSlot;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MakeScreenshotVariantsTest extends TestCase
{
    public function test_it_makes_both_webp_widths_and_keeps_the_png(): void
    {
        $file = UploadedFile::fake()->image('screen.png', 1236, 2676);

        $made = (new MakeScreenshotVariants)->execute($file, ScreenshotSlot::Clients);

        $this->assertSame([1236, 2676], [$made['width'], $made['height']]);
        $this->assertSame($file->get(), base64_decode($made['png']));
        $this->assertSame(400, getimagesizefromstring(base64_decode($made['webp_small']))[0]);
        $this->assertSame(800, getimagesizefromstring(base64_decode($made['webp_large']))[0]);
    }

    public function test_it_rejects_a_file_that_is_not_an_image(): void
    {
        $this->expectException(ValidationException::class);

        (new MakeScreenshotVariants)->execute(UploadedFile::fake()->createWithContent('screen.png', 'not an image'), ScreenshotSlot::Clients);
    }

    public function test_it_explains_when_the_server_cannot_resize(): void
    {
        $action = new class extends MakeScreenshotVariants
        {
            protected function canResize(): bool
            {
                return false;
            }
        };

        $this->expectExceptionMessage('This server cannot resize images yet.');

        $action->execute(UploadedFile::fake()->image('screen.png', 1236, 2676), ScreenshotSlot::Clients);
    }
}
