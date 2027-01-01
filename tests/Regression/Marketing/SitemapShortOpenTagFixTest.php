<?php

namespace Tests\Regression\Marketing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SitemapShortOpenTagFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_views_no_longer_break_when_short_open_tag_is_on(): void
    {
        foreach (File::allFiles(resource_path('views')) as $view) {
            $this->assertDoesNotMatchRegularExpression('/<\?(?!php|=)/', $view->getContents(), $view->getRelativePathname());
        }
    }

    public function test_sitemap_still_starts_with_the_xml_declaration(): void
    {
        $response = $this->get('http://'.config('tenancy.main_domain').'/sitemap.xml');

        $response->assertOk();
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $response->getContent());
    }
}
