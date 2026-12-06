<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

class GraphTransport extends AbstractTransport
{
    private const TokenSafetySeconds = 300;

    /** @param array{tenant_id: ?string, client_id: ?string, client_secret: ?string, sender: ?string} $config */
    public function __construct(private array $config)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $sender = (string) ($this->config['sender'] ?? '');

        if ($sender === '') {
            throw new TransportException('Microsoft 365 mail has no sender mailbox. Set the From address.');
        }

        $response = Http::withToken($this->accessToken())
            ->withBody(base64_encode($message->toString()), 'text/plain')
            ->post('https://graph.microsoft.com/v1.0/users/'.rawurlencode($sender).'/sendMail');

        if ($response->failed()) {
            $reason = $response->json('error.message') ?? $response->body();

            throw new TransportException("Microsoft Graph rejected the message ({$response->status()}): {$reason}");
        }
    }

    private function accessToken(): string
    {
        $cacheKey = $this->tokenCacheKey();
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $tenant = rawurlencode((string) ($this->config['tenant_id'] ?? ''));

        $response = Http::asForm()->post("https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token", [
            'grant_type' => 'client_credentials',
            'client_id' => $this->config['client_id'] ?? '',
            'client_secret' => $this->config['client_secret'] ?? '',
            'scope' => 'https://graph.microsoft.com/.default',
        ]);

        if ($response->failed()) {
            $reason = $response->json('error_description') ?? $response->body();

            throw new TransportException("Microsoft sign-in failed ({$response->status()}): {$reason}");
        }

        $token = (string) $response->json('access_token');
        $lifetime = max(60, (int) $response->json('expires_in', 3600) - self::TokenSafetySeconds);

        Cache::put($cacheKey, $token, $lifetime);

        return $token;
    }

    private function tokenCacheKey(): string
    {
        $fingerprint = hash('sha256', implode('|', [
            $this->config['tenant_id'] ?? '',
            $this->config['client_id'] ?? '',
            $this->config['client_secret'] ?? '',
        ]));

        return "graph_mail_token.{$fingerprint}";
    }

    public function __toString(): string
    {
        return 'graph';
    }
}
