<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CaptureSignupSource
{
    public const SessionKey = 'signup_source';

    public const Keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'];

    private const MaxLength = 80;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has(self::SessionKey)) {
            return $next($request);
        }

        $source = [];

        foreach (self::Keys as $key) {
            $value = $request->query($key);

            if (is_string($value) && trim($value) !== '') {
                $source[$key] = mb_substr(mb_scrub(trim($value)), 0, self::MaxLength);
            }
        }

        if ($source !== []) {
            $request->session()->put(self::SessionKey, $source);
        }

        return $next($request);
    }
}
