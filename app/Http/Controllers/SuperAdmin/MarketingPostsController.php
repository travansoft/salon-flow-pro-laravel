<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\MarketingPostsRequest;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\PostReport;
use Illuminate\View\View;

class MarketingPostsController extends Controller
{
    public function index(MarketingPostsRequest $request, PostReport $report, MarketingSettings $settings): View
    {
        $range = $request->validated();
        $rows = $report->rows($range['from'], $range['to']);

        return view('super-admin.marketing.posts', [
            'from' => $range['from'],
            'to' => $range['to'],
            'rows' => $rows,
            'totals' => $report->totalsByPost($rows),
            'countingVisits' => $settings->enabled('visit_count'),
        ]);
    }
}
