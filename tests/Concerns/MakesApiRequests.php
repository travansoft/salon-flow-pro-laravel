<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

trait MakesApiRequests
{
    protected function apiUrl(string $uri): string
    {
        return 'http://mejora.salonflow.test/api/v1'.$uri;
    }

    protected function apiSlugUrl(string $uri): string
    {
        return 'http://salonflow.test/'.$this->tenant->slug.'/api/v1'.$uri;
    }

    protected function actingAsApi(User $user): static
    {
        Sanctum::actingAs($user, ['*']);

        return $this;
    }

    /** @param  array<string, mixed>  $data */
    protected function apiJson(string $method, string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->json($method, $this->apiUrl($uri), $data, $headers);
    }
}
