<?php

namespace App\Repositories\Eloquent;

use App\Enums\ScreenshotSlot;
use App\Models\SiteScreenshot;
use App\Repositories\Contracts\SiteScreenshotRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SiteScreenshotRepository implements SiteScreenshotRepositoryInterface
{
    public function __construct(private SiteScreenshot $model) {}

    public function currentBySlot(): Collection
    {
        return $this->model->newQuery()
            ->orderBy('id')
            ->get(['id', 'slot', 'width', 'height'])
            ->keyBy(fn (SiteScreenshot $screenshot): string => $screenshot->slot->value);
    }

    public function find(int $id): ?SiteScreenshot
    {
        return $this->model->newQuery()->find($id);
    }

    public function replace(ScreenshotSlot $slot, array $image): SiteScreenshot
    {
        return DB::transaction(function () use ($slot, $image): SiteScreenshot {
            $this->model->newQuery()->where('slot', $slot->value)->get()->each->delete();

            return $this->model->newQuery()->create(['slot' => $slot, ...$image]);
        });
    }
}
