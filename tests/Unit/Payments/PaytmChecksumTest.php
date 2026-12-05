<?php

namespace Tests\Unit\Payments;

use App\Services\Payments\PaytmChecksum;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PaytmChecksumTest extends TestCase
{
    private const Key = 'TestKey123456789';

    public function test_generated_checksum_verifies_for_the_same_params(): void
    {
        $checksum = new PaytmChecksum;
        $params = ['ORDERID' => 'ORD1', 'TXNAMOUNT' => '10.00', 'STATUS' => 'TXN_SUCCESS'];

        $signature = $checksum->generate($params, self::Key);

        $this->assertTrue($checksum->verify($params, self::Key, $signature));
    }

    public function test_param_order_does_not_change_the_checksum_result(): void
    {
        $checksum = new PaytmChecksum;
        $signature = $checksum->generate(['B' => '2', 'A' => '1'], self::Key);

        $this->assertTrue($checksum->verify(['A' => '1', 'B' => '2'], self::Key, $signature));
    }

    public function test_tampered_params_fail_verification(): void
    {
        $checksum = new PaytmChecksum;
        $signature = $checksum->generate(['ORDERID' => 'ORD1', 'TXNAMOUNT' => '10.00'], self::Key);

        $this->assertFalse($checksum->verify(['ORDERID' => 'ORD1', 'TXNAMOUNT' => '1.00'], self::Key, $signature));
    }

    public function test_wrong_key_fails_verification(): void
    {
        $checksum = new PaytmChecksum;
        $signature = $checksum->generate('{"mid":"x"}', self::Key);

        $this->assertFalse($checksum->verify('{"mid":"x"}', 'AnotherKey1234567', $signature));
    }

    public function test_garbage_checksum_fails_instead_of_throwing(): void
    {
        $this->assertFalse((new PaytmChecksum)->verify(['A' => '1'], self::Key, 'not-a-real-checksum'));
    }

    public function test_null_and_the_word_null_are_treated_as_empty_values(): void
    {
        $checksum = new PaytmChecksum;

        $this->assertSame('1||3', $checksum->stringFromParams(['A' => '1', 'B' => null, 'C' => '3']));
        $this->assertSame('1||3', $checksum->stringFromParams(['A' => '1', 'B' => 'null', 'C' => '3']));
    }

    public function test_nested_values_cannot_be_part_of_a_checksum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PaytmChecksum)->stringFromParams(['A' => ['nested']]);
    }
}
