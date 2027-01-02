<?php

namespace Tests\Feature\Marketing;

use App\Models\PlatformAdmin;
use App\Models\SiteScreenshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class ScreenshotSettingsTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->actingAs(PlatformAdmin::factory()->create(['role' => PlatformAdmin::RoleOperations]), 'super_admin');
    }

    public function test_marketing_page_lists_the_screenshots_without_form_inputs(): void
    {
        $this->getFromSuperAdmin('/marketing')->assertOk()
            ->assertSee('Home page screenshots')
            ->assertSee('Find any client by name or phone number.')
            ->assertDontSee('<input type="text"', false)
            ->assertDontSee('<input type="file"', false);
    }

    public function test_operations_and_full_admins_can_open_the_edit_pages(): void
    {
        foreach ([PlatformAdmin::RoleOperations, PlatformAdmin::RoleAdmin] as $role) {
            $this->actingAs(PlatformAdmin::factory()->create(['role' => $role]), 'super_admin');

            $this->getFromSuperAdmin('/marketing/screenshots/section/edit')->assertOk();
            $this->getFromSuperAdmin('/marketing/screenshots/clients/edit')->assertOk()->assertSee('name="order"', false);
            $this->getFromSuperAdmin('/marketing/screenshots/computer/edit')->assertOk()->assertDontSee('name="order"', false);
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth('super_admin')->logout();

        $this->getFromSuperAdmin('/marketing/screenshots/clients/edit')->assertRedirect($this->superAdminUrl('/login'));
        $this->putToSuperAdmin('/marketing/screenshots/section', ['enabled' => '0'])->assertRedirect($this->superAdminUrl('/login'));
        $this->assertDatabaseMissing('platform_settings', ['key' => 'mkt.screenshots.enabled']);
    }

    public function test_unknown_screenshot_is_not_found(): void
    {
        $this->getFromSuperAdmin('/marketing/screenshots/billing/edit')->assertNotFound();
    }

    public function test_admin_can_change_caption_label_and_position(): void
    {
        $this->putToSuperAdmin('/marketing/screenshots/clients', ['caption' => 'Clients at a glance', 'label' => 'All plans', 'order' => 1])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->get('http://salonflow.test/')->assertSeeInOrder(['Clients at a glance', 'All plans', 'See the whole day']);
        $this->assertDatabaseHas('super_admin_activity_logs', ['description' => 'Screenshots: Clients order: 2 -> 1']);
    }

    public function test_admin_can_hide_the_section(): void
    {
        $this->putToSuperAdmin('/marketing/screenshots/section', ['enabled' => '0'])->assertRedirect();

        $this->get('http://salonflow.test/')->assertDontSee('See it in action');
    }

    public function test_admin_can_replace_an_image(): void
    {
        $this->putToSuperAdmin('/marketing/screenshots/clients', ['order' => 2, 'image' => UploadedFile::fake()->image('new.png', 1236, 2676)])
            ->assertSessionHasNoErrors();

        $id = SiteScreenshot::query()->sole()->id;

        $this->get('http://salonflow.test/')->assertSee("/images/screenshots/uploaded/{$id}/large.webp", false);
    }

    public function test_wrong_images_are_rejected_without_changing_anything(): void
    {
        $bad = [
            UploadedFile::fake()->image('landscape.png', 1600, 900),
            UploadedFile::fake()->image('small.png', 300, 600),
            UploadedFile::fake()->image('photo.jpg', 1236, 2676),
        ];

        foreach ($bad as $image) {
            $this->putToSuperAdmin('/marketing/screenshots/clients', ['caption' => 'Changed', 'order' => 2, 'image' => $image])
                ->assertSessionHasErrors('image');
        }

        $this->assertDatabaseCount('site_screenshots', 0);
        $this->assertDatabaseMissing('platform_settings', ['key' => 'mkt.screenshots.clients_caption']);
    }

    public function test_position_and_markup_are_validated(): void
    {
        $this->putToSuperAdmin('/marketing/screenshots/clients', ['order' => 9, 'caption' => '<b>x</b>'])->assertSessionHasErrors(['order', 'caption']);
        $this->putToSuperAdmin('/marketing/screenshots/computer', ['order' => 1])->assertSessionHasErrors('order');
    }
}
