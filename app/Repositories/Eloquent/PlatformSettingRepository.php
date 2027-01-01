<?php

namespace App\Repositories\Eloquent;

use App\Models\PlatformSetting;
use App\Repositories\Contracts\PlatformSettingRepositoryInterface;

class PlatformSettingRepository implements PlatformSettingRepositoryInterface
{
    public function __construct(private PlatformSetting $model) {}

    public function get(string $key): ?string
    {
        return $this->model->where('key', $key)->value('value');
    }

    /** @return array<string, ?string> */
    public function all(): array
    {
        return $this->model->pluck('value', 'key')->all();
    }

    public function set(string $key, ?string $value): void
    {
        $this->model->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public function lock(string $key): void
    {
        $this->model->newQuery()->insertOrIgnore(['key' => $key, 'created_at' => now(), 'updated_at' => now()]);
        $this->model->newQuery()->where('key', $key)->lockForUpdate()->first();
    }
}
