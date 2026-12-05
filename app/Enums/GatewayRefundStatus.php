<?php

namespace App\Enums;

enum GatewayRefundStatus: string
{
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Success => 'Refunded',
            self::Failed => 'Failed',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Success => 'sfp-pill-green',
            self::Failed => 'sfp-pill-red',
            self::Pending => 'sfp-pill-amber',
        };
    }
}
