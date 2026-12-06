<?php

namespace App\Repositories\Contracts;

interface PlatformSettingRepositoryInterface
{
    public function get(string $key): ?string;

    /** @return array<string, ?string> */
    public function all(): array;

    public function set(string $key, ?string $value): void;
}
