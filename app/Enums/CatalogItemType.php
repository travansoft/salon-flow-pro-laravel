<?php

namespace App\Enums;

enum CatalogItemType: string
{
    case Service = 'service';
    case Product = 'product';

    public function label(): string
    {
        return match ($this) {
            self::Service => 'Service',
            self::Product => 'Product',
        };
    }
}
