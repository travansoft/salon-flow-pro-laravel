<?php

namespace Tests\Regression\Marketing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HomePageBeforeScreenshotMigrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Code is deployed on push, before migrations are confirmed to have run.
     * The public home page must not depend on the new table.
     */
    public function test_home_page_renders_without_the_screenshots_table(): void
    {
        Schema::drop('site_screenshots');

        $this->get(route('landing'))->assertOk()->assertSee('See it in action');
    }
}
