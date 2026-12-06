<?php

namespace Tests\Regression\SuperAdmin;

use App\Models\PlatformAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class ProfilePasswordFieldsMovedOutOfEditFixTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    public function test_profile_root_is_a_read_only_page_and_edit_form_lives_at_edit(): void
    {
        $this->setUpMainDomain();
        $admin = PlatformAdmin::factory()->create();

        $root = $this->actingAs($admin, 'super_admin')->getFromSuperAdmin('/profile');
        $edit = $this->actingAs($admin, 'super_admin')->getFromSuperAdmin('/profile/edit');

        $root->assertDontSee('name="username"', false);
        $edit->assertSee('name="username"', false);
    }
}
