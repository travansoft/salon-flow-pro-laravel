<?php

namespace App\Services\Payments;

use InvalidArgumentException;

/**
 * Paytm's documented checksum: SHA-256 of "params|salt", suffixed with the
 * salt, AES-128-CBC encrypted with the merchant key.
 */
class PaytmChecksum
{
    private const Iv = '@@@@&&&&####$$$$';

    private const SaltLength = 4;

    /** @param array<string, mixed>|string $params */
    public function generate(array|string $params, string $key): string
    {
        $string = is_array($params) ? $this->stringFromParams($params) : $params;

        return $this->encrypt($this->hashWithSalt($string, $this->randomSalt()), $key);
    }

    /** @param array<string, mixed>|string $params */
    public function verify(array|string $params, string $key, string $checksum): bool
    {
        $string = is_array($params) ? $this->stringFromParams($params) : $params;
        $decrypted = $this->decrypt($checksum, $key);

        if ($decrypted === null || strlen($decrypted) <= self::SaltLength) {
            return false;
        }

        $salt = substr($decrypted, -self::SaltLength);

        return hash_equals($this->hashWithSalt($string, $salt), $decrypted);
    }

    /** @param array<string, mixed> $params */
    public function stringFromParams(array $params): string
    {
        ksort($params);

        $values = array_map(function (mixed $value): string {
            if ($value === null || (is_string($value) && strtolower($value) === 'null')) {
                return '';
            }

            if (is_array($value)) {
                throw new InvalidArgumentException('Nested values cannot be part of a checksum.');
            }

            return (string) $value;
        }, $params);

        return implode('|', $values);
    }

    private function hashWithSalt(string $string, string $salt): string
    {
        return hash('sha256', "{$string}|{$salt}").$salt;
    }

    private function randomSalt(): string
    {
        return substr(bin2hex(random_bytes(self::SaltLength)), 0, self::SaltLength);
    }

    private function encrypt(string $input, string $key): string
    {
        return (string) openssl_encrypt($input, 'AES-128-CBC', $key, 0, self::Iv);
    }

    private function decrypt(string $encrypted, string $key): ?string
    {
        $decrypted = openssl_decrypt($encrypted, 'AES-128-CBC', $key, 0, self::Iv);

        return $decrypted === false ? null : $decrypted;
    }
}
