<?php

namespace Tests\Regression\Api\Team;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class TeamRulesFixTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
    }

    public function test_owner_can_no_longer_disable_their_own_login(): void
    {
        $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$this->owner->id}/toggle-login")
            ->assertStatus(422)->assertJsonValidationErrors('user');

        $this->assertNull($this->owner->fresh()->disabled_at);
    }

    public function test_user_creation_is_blocked_once_the_plan_user_limit_is_reached(): void
    {
        $this->tenant->update(['max_users' => 1]);

        $this->actingAsApi($this->owner)->apiJson('POST', '/users', [
            'name' => 'Extra', 'username' => 'extra', 'password' => 'password123',
            'roles' => ['Stylist'], 'branch_ids' => [$this->branch->id],
        ])->assertStatus(422)->assertJsonValidationErrors('limit');

        $this->assertDatabaseMissing('users', ['username' => 'extra']);
    }

    public function test_re_enabling_a_disabled_user_respects_the_plan_user_limit(): void
    {
        $disabled = $this->makeUserWithRole('Stylist', 'late1');
        $disabled->update(['disabled_at' => now()]);
        $this->tenant->update(['max_users' => 1]);

        $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$disabled->id}/toggle-login")
            ->assertStatus(422)->assertJsonValidationErrors('limit');

        $this->assertNotNull($disabled->fresh()->disabled_at);
    }

    public function test_editing_own_roles_through_the_api_does_not_change_them(): void
    {
        $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$this->owner->id}", [
            'name' => $this->owner->name,
            'username' => 'owner1',
            'roles' => ['Stylist'],
            'branch_ids' => [$this->branch->id],
        ])->assertOk();

        $this->assertTrue(User::find($this->owner->id)->hasRole('Owner'));
    }

    public function test_disabling_a_user_revokes_their_api_tokens(): void
    {
        $user = $this->makeUserWithRole('Stylist', 'late1');
        $user->createToken('mobile');

        $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$user->id}/toggle-login")->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }
}
