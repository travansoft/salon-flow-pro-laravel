<?php

namespace App\Http\Middleware;

use App\Services\Marketing\CampaignVisitCounter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CountCampaignVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /** Runs after the page has been sent, so counting can neither delay nor break it. */
    public function terminate(Request $request, Response $response): void
    {
        if ($response->getStatusCode() !== 200) {
            return;
        }

        try {
            app(CampaignVisitCounter::class)->count($request);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
