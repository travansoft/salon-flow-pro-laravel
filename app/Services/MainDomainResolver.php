<?php

namespace App\Services;

class MainDomainResolver
{
    /**
     * The main domain this request belongs to. Routes are bound to MAIN_DOMAIN,
     * so when the site is also served on the APP_URL host, that host takes its
     * place for the request and every other host keeps working as before.
     */
    public function resolve(string $host, string $mainDomain, ?string $appHost): string
    {
        if ($appHost === null || $appHost === $mainDomain) {
            return $mainDomain;
        }

        if ($host === $appHost || $host === "admin.{$appHost}") {
            return $appHost;
        }

        // A subdomain of the configured domain stays there, even if APP_URL is one.
        if ($host === $mainDomain || str_ends_with($host, ".{$mainDomain}")) {
            return $mainDomain;
        }

        return str_ends_with($host, ".{$appHost}") ? $appHost : $mainDomain;
    }
}
