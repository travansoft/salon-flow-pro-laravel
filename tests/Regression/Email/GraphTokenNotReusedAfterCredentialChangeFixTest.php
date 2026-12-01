<?php

namespace Tests\Regression\Email;

use App\Mail\Transport\GraphTransport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class GraphTokenNotReusedAfterCredentialChangeFixTest extends TestCase
{
    private function email(): Email
    {
        return (new Email)->from('noreply@example.com')->to(new Address('owner@example.com'))->subject('Hi')->text('Body');
    }

    public function test_new_secret_fetches_a_fresh_token_instead_of_reusing_the_old_cached_one(): void
    {
        Cache::flush();
        Http::fake([
            'login.microsoftonline.com/*' => Http::sequence()
                ->push(['access_token' => 'old-token', 'expires_in' => 3600])
                ->push(['access_token' => 'new-token', 'expires_in' => 3600]),
            'graph.microsoft.com/*' => Http::response('', 202),
        ]);

        $base = ['tenant_id' => 't', 'client_id' => 'c', 'sender' => 'noreply@example.com'];

        (new GraphTransport([...$base, 'client_secret' => 'old-secret']))->send($this->email());
        (new GraphTransport([...$base, 'client_secret' => 'new-secret']))->send($this->email());

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer new-token'));
    }
}
