<?php

namespace App\Http\Controllers;

use App\Services\PlanCatalogService;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function show(PlanCatalogService $catalog): View
    {
        return view('welcome', ['trial_days' => $catalog->trialDays()]);
    }
}
