<?php

namespace Tests\Unit\Clients;

use App\Actions\NormalizePhone;
use PHPUnit\Framework\TestCase;

class NormalizePhoneTest extends TestCase
{
    public function test_keeps_only_digits(): void
    {
        $this->assertSame('9000000001', (new NormalizePhone)->handle('90000 00001'));
    }

    public function test_strips_country_code_and_symbols(): void
    {
        $this->assertSame('9000000001', (new NormalizePhone)->handle('+91-90000 00001'));
    }

    public function test_null_becomes_empty_string(): void
    {
        $this->assertSame('', (new NormalizePhone)->handle(null));
    }
}
