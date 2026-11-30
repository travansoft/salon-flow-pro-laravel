<?php

namespace App\Http\Controllers;

use App\Services\PlanCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PricingController extends Controller
{
    public function show(Request $request, PlanCatalogService $catalog): View
    {
        $listing = $catalog->pricingListing();

        $billing = $request->query('billing') === 'yearly' && $listing['has_yearly'] ? 'yearly' : 'monthly';

        return view('public.pricing', [...$listing, 'billing' => $billing]);
    }
}
