<?php

namespace App\Services\Marketing\Clients;

use App\Exceptions\MarketingApiException;
use App\Services\Marketing\MarketingFields;
use App\Services\Marketing\MarketingSettings;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Service account calls to Google, without a client library.
 *
 * @see https://developers.google.com/identity/protocols/oauth2/service-account
 */
class GoogleApi
{
    public const AnalyticsScope = 'https://www.googleapis.com/auth/analytics.readonly';

    public const SearchConsoleScope = 'https://www.googleapis.com/auth/webmasters.readonly';

    public const SheetsScope = 'https://www.googleapis.com/auth/spreadsheets';

    private const Timeout = 30;

    public function __construct(private MarketingSettings $settings) {}

    /**
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    public function send(string $method, string $url, string $scope, ?array $body = null): array
    {
        $response = Http::withToken($this->accessToken($scope))
            ->timeout(self::Timeout)
            ->acceptJson()
            ->send($method, $url, $body === null ? [] : ['json' => $body]);

        return $this->decode($response);
    }

    private function accessToken(string $scope): string
    {
        $account = $this->settings->serviceAccount();

        if ($account === null) {
            throw new MarketingApiException('Upload the service account JSON key under Results sheet first.');
        }

        $issuedAt = now()->getTimestamp();
        $unsigned = $this->encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$this->encode([
            'iss' => $account['client_email'],
            'scope' => $scope,
            'aud' => MarketingFields::GoogleTokenUri,
            'iat' => $issuedAt,
            'exp' => $issuedAt + 3600,
        ]);

        if (! @openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new MarketingApiException('The private key in the service account file could not be used.');
        }

        $response = Http::asForm()->timeout(self::Timeout)->post(MarketingFields::GoogleTokenUri, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $unsigned.'.'.$this->base64Url($signature),
        ]);

        return (string) ($this->decode($response)['access_token'] ?? '');
    }

    /** @return array<string, mixed> */
    private function decode(Response $response): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }

        $message = $response->json('error.message') ?? $response->json('error_description') ?? 'no details given';

        throw new MarketingApiException("Google answered {$response->status()}: {$message}");
    }

    /** @param array<string, mixed> $data */
    private function encode(array $data): string
    {
        return $this->base64Url(json_encode($data, JSON_UNESCAPED_SLASHES));
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
