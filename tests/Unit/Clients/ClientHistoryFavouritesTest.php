<?php

namespace Tests\Unit\Clients;

use App\Repositories\Contracts\BillLineItemRepositoryInterface;
use App\Services\BranchContext;
use App\Services\ClientHistoryService;
use Mockery;
use PHPUnit\Framework\TestCase;

class ClientHistoryFavouritesTest extends TestCase
{
    private function service(): ClientHistoryService
    {
        return new ClientHistoryService(Mockery::mock(BillLineItemRepositoryInterface::class), new BranchContext);
    }

    /** @return array<string, mixed> */
    private function row(string $name, ?int $id = 1): array
    {
        return ['service_id' => $id, 'service_name' => $name];
    }

    public function test_service_needs_three_visits_to_be_a_favourite(): void
    {
        $history = collect([$this->row('Haircut'), $this->row('Haircut'), $this->row('Facial', 2)]);

        $this->assertCount(0, $this->service()->favouritesFrom($history));
    }

    public function test_only_top_two_favourites_are_returned(): void
    {
        $history = collect([
            ...array_fill(0, 5, $this->row('Haircut')),
            ...array_fill(0, 4, $this->row('Facial', 2)),
            ...array_fill(0, 3, $this->row('Spa', 3)),
        ]);

        $favourites = $this->service()->favouritesFrom($history);

        $this->assertSame(['Haircut', 'Facial'], $favourites->pluck('name')->all());
        $this->assertSame(5, $favourites->first()['count']);
    }
}
