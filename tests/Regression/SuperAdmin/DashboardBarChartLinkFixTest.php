<?php

namespace Tests\Regression\SuperAdmin;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DashboardBarChartLinkFixTest extends TestCase
{
    public function test_bar_chart_without_urls_still_renders_plain_bars_for_tenant_dashboard(): void
    {
        $html = Blade::render('<x-bar-chart :points="$points" />', [
            'points' => [['label' => 'Mon', 'value' => 10, 'display' => '10']],
        ]);

        $this->assertStringNotContainsString('<a ', $html);
        $this->assertStringContainsString('Mon', $html);
    }

    public function test_bar_chart_wraps_bars_in_links_when_url_is_given(): void
    {
        $html = Blade::render('<x-bar-chart :points="$points" />', [
            'points' => [['label' => 'Nov', 'value' => 10, 'display' => '10', 'url' => 'https://example.test/revenue?month=2026-11']],
        ]);

        $this->assertStringContainsString('href="https://example.test/revenue?month=2026-11"', $html);
    }

    public function test_bar_chart_handles_all_zero_values_without_dividing_by_zero(): void
    {
        $html = Blade::render('<x-bar-chart :points="$points" />', [
            'points' => [['label' => 'Jan', 'value' => 0, 'display' => '0']],
        ]);

        $this->assertStringContainsString('Jan', $html);
    }
}
