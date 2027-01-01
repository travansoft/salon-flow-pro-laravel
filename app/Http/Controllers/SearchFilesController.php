<?php

namespace App\Http\Controllers;

use App\Services\Marketing\PublicSite;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SearchFilesController extends Controller
{
    private const PublicPages = ['landing', 'pricing', 'about', 'registration.create', 'terms', 'privacy', 'refundPolicy', 'disclaimer'];

    public function __construct(private PublicSite $site) {}

    public function sitemap(): Response
    {
        $urls = array_map(fn (string $name): string => $this->site->url(route($name, [], false)), self::PublicPages);

        return response()
            ->view('public.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(Request $request): Response
    {
        $body = PublicSite::isSandbox($request->getHost())
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nDisallow:\n\nSitemap: {$this->site->url('sitemap.xml')}\n";

        return response($body)->header('Content-Type', 'text/plain');
    }
}
