<?php

namespace App\Services;

use App\Models\BillLineItem;
use App\Models\Client;
use App\Models\User;
use App\Repositories\Contracts\BillLineItemRepositoryInterface;
use Illuminate\Support\Collection;

class ClientHistoryService
{
    public const FavouriteMinimumVisits = 3;

    public const FavouriteLimit = 2;

    public function __construct(
        private BillLineItemRepositoryInterface $billLineItemRepository,
        private BranchContext $branchContext,
    ) {}

    /**
     * Billed lines for the client across every branch the user can access,
     * newest first, each marked with how its price moved since the client's
     * previous visit for the same service.
     *
     * @return Collection<int, array{
     *     bill_id: int,
     *     bill_no: string,
     *     date: string,
     *     service_id: ?int,
     *     service_name: string,
     *     staff_name: ?string,
     *     unit_price: float,
     *     previous_price: ?float,
     *     price_change: ?string,
     * }>
     */
    public function historyFor(Client $client, User $user): Collection
    {
        $branchIds = $user->branches()->pluck('branches.id')->all();

        if ($branchIds === []) {
            return collect();
        }

        $lines = $this->branchContext->withoutBranchScope(
            fn (): Collection => $this->billLineItemRepository->getHistoryForClient($client->id, $branchIds)
        );

        $previousPrices = [];
        $rows = collect();

        foreach ($lines->reverse() as $line) {
            $name = $line->service?->name ?? $line->description;
            $key = mb_strtolower($name);
            $price = $this->paidUnitPrice($line);
            $previous = $previousPrices[$key] ?? null;
            $previousPrices[$key] = $price;

            $rows->push([
                'bill_id' => $line->bill_id,
                'bill_no' => $line->bill->bill_number,
                'date' => $line->bill->created_at->toDateString(),
                'service_id' => $line->service_id,
                'service_name' => $name,
                'staff_name' => $line->staffProfile?->name,
                'unit_price' => (float) $price,
                'previous_price' => $previous === null ? null : (float) $previous,
                'price_change' => $this->priceChange($previous, $price),
            ]);
        }

        return $rows->reverse()->values();
    }

    /**
     * Services the client keeps coming back for: at least three visits, top two.
     *
     * @param  Collection<int, array<string, mixed>>  $history
     * @return Collection<int, array{service_id: ?int, name: string, count: int}>
     */
    public function favouritesFrom(Collection $history): Collection
    {
        return $history
            ->groupBy(fn (array $row): string => mb_strtolower($row['service_name']))
            ->map(fn (Collection $rows): array => [
                'service_id' => $rows->first()['service_id'],
                'name' => $rows->first()['service_name'],
                'count' => $rows->count(),
            ])
            ->filter(fn (array $favourite): bool => $favourite['count'] >= self::FavouriteMinimumVisits)
            ->sortByDesc('count')
            ->take(self::FavouriteLimit)
            ->values();
    }

    private function paidUnitPrice(BillLineItem $line): string
    {
        $quantity = max((int) $line->quantity, 1);
        $lineValue = $line->bill->prices_include_gst
            ? bcadd((string) $line->line_total, bcadd(bcadd((string) $line->cgst_amount, (string) $line->sgst_amount, 2), (string) $line->igst_amount, 2), 2)
            : (string) $line->line_total;

        return bcdiv($lineValue, (string) $quantity, 2);
    }

    private function priceChange(?string $previous, string $current): ?string
    {
        if ($previous === null) {
            return null;
        }

        return match (bccomp($current, $previous, 2)) {
            1 => 'up',
            -1 => 'down',
            default => null,
        };
    }
}
