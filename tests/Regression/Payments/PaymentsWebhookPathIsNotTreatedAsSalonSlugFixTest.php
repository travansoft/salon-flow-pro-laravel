<?php

namespace Tests\Regression\Payments;

use App\Rules\NotReservedSubdomain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class PaymentsWebhookPathIsNotTreatedAsSalonSlugFixTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    /**
     * Bug guard: the main domain serves salons at /{slug}/..., so "payments"
     * must never be claimable as a salon ID or it would shadow the webhook.
     */
    public function test_payments_cannot_be_registered_as_a_salon_id(): void
    {
        $validator = Validator::make(['salon_id' => 'payments'], ['salon_id' => [new NotReservedSubdomain]]);

        $this->assertTrue($validator->fails());
    }

    public function test_webhook_path_on_the_main_domain_reaches_the_webhook_not_a_salon(): void
    {
        $this->setUpSubscriber();

        $this->post('http://salonflow.test/payments/paytm/webhook', [])->assertStatus(400)->assertJsonStructure(['message']);
    }
}
