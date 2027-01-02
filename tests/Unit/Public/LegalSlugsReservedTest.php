<?php

namespace Tests\Unit\Public;

use App\Rules\NotReservedSubdomain;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LegalSlugsReservedTest extends TestCase
{
    public function test_legal_page_paths_cannot_be_registered_as_salon_ids(): void
    {
        foreach (['disclaimer', 'terms-and-conditions', 'privacy-policy', 'app-privacy-policy', 'cancellation-and-refund-policy'] as $slug) {
            $validator = Validator::make(['salon_id' => $slug], ['salon_id' => [new NotReservedSubdomain]]);

            $this->assertTrue($validator->fails(), "{$slug} should be reserved");
        }
    }
}
