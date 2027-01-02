<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class InvoiceNumberFormatSettingTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
    }

    public function test_existing_salons_keep_the_long_format(): void
    {
        $this->actingAs($this->userWithRole('Owner'))->getFromTenant('/settings')->assertOk()->assertSee('Long, like INV/2026-27/00001');
    }

    public function test_owner_can_switch_to_the_short_format(): void
    {
        $this->actingAs($this->userWithRole('Owner'))->putToTenant('/settings', ['short_invoice_number' => 1])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id, 'short_invoice_number' => true]);
    }

    public function test_short_format_is_refused_while_a_branch_prefix_is_too_long(): void
    {
        $this->setUpBranch()->update(['invoice_prefix' => 'KORAMANGAL']);

        $this->actingAs($this->userWithRole('Owner'))->putToTenant('/settings', ['short_invoice_number' => 1])->assertSessionHasErrors('short_invoice_number');
    }

    public function test_stylist_cannot_change_the_format(): void
    {
        $this->actingAs($this->userWithRole('Stylist'))->putToTenant('/settings', ['short_invoice_number' => 1])->assertForbidden();
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);

        return $user;
    }
}
