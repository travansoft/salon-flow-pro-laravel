<?php

namespace Tests\Regression\Api\Profile;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class PasswordChangeFixTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    public function test_changing_password_revokes_the_other_tokens_but_keeps_the_current_session(): void
    {
        $this->bootAdminApi();
        $this->owner->update(['password' => 'oldpass1']);
        $this->owner->createToken('other-phone');
        $current = $this->owner->createToken('this-phone');

        $response = $this->withHeader('Authorization', "Bearer {$current->plainTextToken}")
            ->apiJson('PUT', '/profile/password', [
                'current_password' => 'oldpass1',
                'password' => 'newpass1',
                'password_confirmation' => 'newpass1',
            ]);

        $response->assertOk();
        $this->assertSame(1, $this->owner->tokens()->count());
        $this->assertSame($current->accessToken->id, $this->owner->tokens()->first()->id);
    }
}
