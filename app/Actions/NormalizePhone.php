<?php

namespace App\Actions;

class NormalizePhone
{
    public function handle(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (strlen($digits) > 10) {
            return substr($digits, -10);
        }

        return $digits;
    }
}
