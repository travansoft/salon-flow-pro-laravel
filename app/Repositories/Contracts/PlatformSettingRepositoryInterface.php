<?php

namespace App\Repositories\Contracts;

interface PlatformSettingRepositoryInterface
{
    public function get(string $key): ?string;

    /** @return array<string, ?string> */
    public function all(): array;

    public function set(string $key, ?string $value): void;

    /** Holds a row lock on the key until the current transaction ends. */
    public function lock(string $key): void;
}
