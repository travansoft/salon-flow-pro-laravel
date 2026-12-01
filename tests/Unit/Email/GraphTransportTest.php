<?php

namespace Tests\Unit\Email;

use App\Mail\Transport\GraphTransport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class GraphTransportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    /** @return array<string, string> */
    private function config(array $overrides = []): array
    {
        return array_merge([
            'tenant_id' => 'tenant-1',
            'client_id' => '11111111-1111-1111-1111-111111111111',
            'client_secret' => 's3cret',
            'sender' => 'noreply@example.com',
        ], $overrides);
    }

    private function send(array $config): void
    {
        config(['mail.mailers.graph' => ['transport' => 'graph', ...$config]]);
        Mail::purge();

        Mail::mailer('graph')->raw('Hello there', fn ($message) => $message->to('owner@example.com')->subject('Verify'));
    }

    public function test_it_requests_a_token_then_posts_mime_to_the_sender_mailbox(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'tok-123', 'expires_in' => 3600]),
            'graph.microsoft.com/*' => Http::response('', 202),
        ]);

        $this->send($this->config());

        Http::assertSent(fn ($request) => str_contains($request->url(), 'login.microsoftonline.com/tenant-1/oauth2/v2.0/token')
            && $request['client_id'] === '11111111-1111-1111-1111-111111111111'
            && $request['scope'] === 'https://graph.microsoft.com/.default');

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'graph.microsoft.com/v1.0/users/noreply%40example.com/sendMail')) {
                return false;
            }

            return $request->hasHeader('Authorization', 'Bearer tok-123')
                && $request->hasHeader('Content-Type', 'text/plain')
                && str_contains(base64_decode($request->body()), 'Subject: Verify');
        });
    }

    public function test_token_is_cached_between_sends(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'tok-123', 'expires_in' => 3600]),
            'graph.microsoft.com/*' => Http::response('', 202),
        ]);

        $this->send($this->config());
        $this->send($this->config());

        Http::assertSentCount(3);
    }

    public function test_graph_error_message_is_surfaced(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'graph.microsoft.com/*' => Http::response(['error' => ['message' => 'Access is denied.']], 403),
        ]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Access is denied.');

        $this->send($this->config());
    }

    public function test_sign_in_failure_is_surfaced(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['error_description' => 'Invalid client secret'], 401),
        ]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Invalid client secret');

        $this->send($this->config());
    }

    public function test_missing_sender_is_rejected_without_calling_microsoft(): void
    {
        Http::fake();

        $transport = new GraphTransport($this->config(['sender' => '']));
        $email = (new Email)->from('noreply@example.com')->to('owner@example.com')->subject('Hi')->text('Body');

        try {
            $transport->send($email);
        } catch (TransportException $exception) {
            $this->assertStringContainsString('no sender mailbox', $exception->getMessage());
            Http::assertNothingSent();

            return;
        }

        $this->fail('Expected a transport exception.');
    }
}
