<?php

namespace App\Enums;

enum GatewayTransactionStatus: string
{
    case Initiated = 'initiated';
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Initiated => 'Initiated',
            self::Pending => 'Pending',
            self::Success => 'Success',
            self::Failed => 'Failed',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Success => 'sfp-pill-green',
            self::Failed => 'sfp-pill-red',
            self::Initiated, self::Pending => 'sfp-pill-amber',
        };
    }
}
