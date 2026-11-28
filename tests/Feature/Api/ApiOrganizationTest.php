<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ApiOrganizationTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    public function test_organization_details_are_public_for_a_valid_code(): void
    {
        $this->tenant->update(['ui_logo' => 'data:image/png;base64,AAAA']);

        $response = $this->getJson($this->apiSlugUrl('/organization'));

        $response->assertOk()
            ->assertExactJson([
                'name' => $this->tenant->name,
                'slug' => $this->tenant->slug,
                'logo' => 'data:image/png;base64,AAAA',
            ]);
    }

    public function test_unknown_code_is_not_found(): void
    {
        $response = $this->getJson('http://salonflow.test/no-such-salon/api/v1/organization');

        $response->assertNotFound();
    }

    public function test_inactive_organization_is_not_found(): void
    {
        $this->tenant->update(['is_active' => false]);

        $response = $this->getJson($this->apiSlugUrl('/organization'));

        $response->assertNotFound();
    }

    public function test_organization_details_work_on_the_subdomain(): void
    {
        $response = $this->getJson($this->apiUrl('/organization'));

        $response->assertOk()->assertJsonPath('slug', $this->tenant->slug);
    }
}
