<?php

namespace App\Http\Controllers;

use App\Services\PlanCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function show(Request $request, PlanCatalogService $catalog): View
    {
        return view('welcome', $catalog->signupContext($request->string('plan')->value() ?: null, $request->string('mode')->value() ?: null));
    }
}
