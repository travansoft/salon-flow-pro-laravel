<?php

namespace App\Http\Controllers;

use App\Enums\ScreenshotSlot;
use App\Services\Marketing\ScreenshotService;
use App\Services\PlanCatalogService;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function show(PlanCatalogService $catalog, ScreenshotService $screenshots): View
    {
        $all = $screenshots->all();

        return view('welcome', [
            ...$catalog->landingListing(),
            'showScreenshots' => $screenshots->sectionEnabled(),
            'phoneScreenshots' => $all->except(ScreenshotSlot::Computer->value),
            'computerScreenshot' => $all->get(ScreenshotSlot::Computer->value),
            'appScreenshot' => $all->get(ScreenshotSlot::Appointments->value),
        ]);
    }
}
