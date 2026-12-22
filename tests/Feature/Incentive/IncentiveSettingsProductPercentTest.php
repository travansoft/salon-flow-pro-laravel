<?php

namespace Tests\Feature\Incentive;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class IncentiveSettingsProductPercentTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_api_settings_expose_and_update_product_incentive_percent(): void
    {
        $manager = $this->userWithRole('Manager');

        $this->actingAsApi($manager)->apiJson('GET', '/incentives/settings')
            ->assertOk()->assertJsonPath('settings.product_incentive_percent', 4);

        $this->actingAsApi($manager)->apiJson('PUT', '/incentives/settings', [
            'servicing_share_percent' => 60, 'referring_share_percent' => 40, 'product_incentive_percent' => 6.5,
        ])->assertOk()->assertJsonPath('settings.product_incentive_percent', 6.5);
    }

    public function test_product_percent_is_validated(): void
    {
        $this->actingAsApi($this->userWithRole('Manager'))->apiJson('PUT', '/incentives/settings', [
            'servicing_share_percent' => 70, 'referring_share_percent' => 30, 'product_incentive_percent' => 120,
        ])->assertStatus(422)->assertJsonValidationErrors('product_incentive_percent');
    }

    public function test_web_progress_page_shows_service_and_product_side_by_side(): void
    {
        $response = $this->actingAs($this->userWithRole('Manager'))->withSession(['current_branch_id' => $this->branch->id])->getFromTenant('/incentive-progress');

        $response->assertOk()->assertSee('Service target')->assertSee('Product target');
    }

    public function test_front_desk_cannot_update_incentive_settings(): void
    {
        $this->actingAsApi($this->userWithRole('FrontDesk'))->apiJson('PUT', '/incentives/settings', [
            'servicing_share_percent' => 70, 'referring_share_percent' => 30,
        ])->assertForbidden();
    }
}
