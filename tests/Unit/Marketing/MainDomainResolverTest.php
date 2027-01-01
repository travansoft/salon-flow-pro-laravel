<?php

namespace Tests\Unit\Marketing;

use App\Services\MainDomainResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MainDomainResolverTest extends TestCase
{
    /** @return array<string, array{string, ?string, string}> */
    public static function hosts(): array
    {
        return [
            'old domain' => ['old.example.com', 'new.example.in', 'old.example.com'],
            'old tenant subdomain' => ['glow.old.example.com', 'new.example.in', 'old.example.com'],
            'new domain' => ['new.example.in', 'new.example.in', 'new.example.in'],
            'new platform subdomain' => ['admin.new.example.in', 'new.example.in', 'new.example.in'],
            'custom domain' => ['glowsalon.com', 'new.example.in', 'old.example.com'],
            'no app url' => ['new.example.in', null, 'old.example.com'],
        ];
    }

    #[DataProvider('hosts')]
    public function test_it_picks_the_main_domain_for_the_host(string $host, ?string $appHost, string $expected): void
    {
        $this->assertSame($expected, (new MainDomainResolver)->resolve($host, 'old.example.com', $appHost));
    }
}
