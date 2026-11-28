<?php

namespace Tests\Feature\Api\Profile;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
        $this->owner->update(['password' => 'oldpass1']);
    }

    public function test_user_without_any_permission_can_view_own_profile(): void
    {
        $stylist = $this->makeUserWithRole('Stylist', 'stylist1');

        $response = $this->actingAsApi($stylist)->apiJson('GET', '/profile');

        $response->assertOk()
            ->assertJsonPath('data.username', 'stylist1')
            ->assertJsonPath('data.role', 'Stylist')
            ->assertJsonPath('data.branches.0.id', $this->branch->id);
    }

    public function test_user_can_change_password(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('PUT', '/profile/password', [
            'current_password' => 'oldpass1',
            'password' => 'newpass1',
            'password_confirmation' => 'newpass1',
        ]);

        $response->assertOk();
        $this->assertTrue(Hash::check('newpass1', $this->owner->fresh()->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('PUT', '/profile/password', [
            'current_password' => 'nope',
            'password' => 'newpass1',
            'password_confirmation' => 'newpass1',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('current_password');
    }

    public function test_confirmation_must_match_and_password_must_differ(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('PUT', '/profile/password', [
            'current_password' => 'oldpass1',
            'password' => 'oldpass1',
            'password_confirmation' => 'other',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_guest_gets_unauthorized(): void
    {
        $this->apiJson('GET', '/profile')->assertUnauthorized();
        $this->apiJson('PUT', '/profile/password')->assertUnauthorized();
    }
}
