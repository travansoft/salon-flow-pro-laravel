<?php

namespace App\Models;

use App\Enums\ScreenshotSlot;
use Database\Factories\SiteScreenshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiteScreenshot extends Model
{
    /** @use HasFactory<SiteScreenshotFactory> */
    use HasFactory;

    use SoftDeletes;

    /** @var array<int, string> */
    protected $fillable = [
        'slot',
        'width',
        'height',
        'png',
        'webp_small',
        'webp_large',
    ];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'slot' => ScreenshotSlot::class,
            'width' => 'integer',
            'height' => 'integer',
        ];
    }
}
