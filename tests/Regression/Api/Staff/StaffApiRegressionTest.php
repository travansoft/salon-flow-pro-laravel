<?php

namespace Tests\Regression\Api\Staff;

use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class StaffApiRegressionTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
    }

    public function test_disabling_a_login_revokes_the_users_mobile_tokens(): void
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->createToken('mobile');
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $user->id, 'name' => $user->name]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('PUT', "/staff/{$staff->id}/login/disable")->assertOk();

        $this->assertSame(0, PersonalAccessToken::query()->where('tokenable_id', $user->id)->count());
    }

    public function test_staff_cannot_report_to_themselves(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('PUT', "/staff/{$staff->id}", ['reporting_manager_id' => $staff->id])
            ->assertStatus(422)->assertJsonValidationErrors('reporting_manager_id');
    }

    public function test_json_boolean_create_login_still_requires_credentials(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/staff', ['name' => 'X', 'create_login' => true])
            ->assertStatus(422)->assertJsonValidationErrors(['username', 'password', 'branch_ids']);
    }

    public function test_sensitive_pay_fields_are_hidden_from_users_who_cannot_edit_staff(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create([
            'tenant_id' => $this->tenant->id,
            'base_salary' => 30000,
            'bank_account_number' => '1234567890',
        ]);
        $this->actingAsApi($this->userWithRole('Director'));

        $response = $this->apiJson('GET', '/staff')->assertOk();

        $this->assertStringNotContainsString('1234567890', $response->getContent());
        $this->assertStringNotContainsString('30000', $response->getContent());
    }
}
