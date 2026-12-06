<?php

namespace Tests\Feature\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    public static function pages(): array
    {
        return [
            'disclaimer' => ['/disclaimer', 'Disclaimer', 'as is'],
            'terms' => ['/terms-and-conditions', 'Terms & Conditions', 'courts at Thiruvananthapuram'],
            'privacy' => ['/privacy-policy', 'Privacy Policy', 'Digital Personal Data Protection Act'],
            'refund' => ['/cancellation-and-refund-policy', 'Cancellation & Refund Policy', 'non-refundable'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_is_public_and_names_the_legal_entity(string $path, string $title, string $phrase): void
    {
        $this->get("http://salonflow.test{$path}")
            ->assertOk()
            ->assertSee(e($title), false)
            ->assertSee('Travansoft Solutions')
            ->assertSee('support@travansoft.com')
            ->assertSee($phrase, false);
    }

    public function test_refund_policy_states_manual_renewal_and_thirty_day_retention(): void
    {
        $this->get('http://salonflow.test/cancellation-and-refund-policy')
            ->assertOk()
            ->assertSee('do <strong>not</strong> renew automatically', false)
            ->assertSee('30 days');
    }
}
