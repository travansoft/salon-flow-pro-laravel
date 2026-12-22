<?php

namespace App\Repositories\Eloquent;

use App\Enums\CatalogItemType;
use App\Models\Bill;
use App\Models\BillLineItem;
use App\Repositories\Contracts\BillLineItemRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class BillLineItemRepository implements BillLineItemRepositoryInterface
{
    public function __construct(private BillLineItem $model) {}

    /** @return Collection<int, BillLineItem> */
    public function getPaidBetween(Carbon $from, Carbon $to, ?CatalogItemType $type = null): Collection
    {
        return $this->model
            ->when($type === CatalogItemType::Product, fn (Builder $query) => $query->whereHas('service', fn (Builder $service) => $service->withTrashed()->ofType(CatalogItemType::Product)))
            ->when($type === CatalogItemType::Service, fn (Builder $query) => $query->whereDoesntHave('service', fn (Builder $service) => $service->withTrashed()->ofType(CatalogItemType::Product)))
            ->whereHas('bill', function (Builder $query) use ($from, $to): void {
                $query->where('status', Bill::StatusPaid)
                    ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
            })
            ->with(['bill', 'staffProfile', 'referredByStaffProfile'])
            ->get();
    }

    /**
     * @param  array<int, int>  $branchIds
     * @return Collection<int, BillLineItem>
     */
    public function getHistoryForClient(int $clientId, array $branchIds): Collection
    {
        return $this->model
            ->whereIn('branch_id', $branchIds)
            ->whereHas('bill', fn (Builder $bill) => $bill->where('client_id', $clientId)->where('status', '!=', Bill::StatusVoid))
            ->with([
                'bill',
                'service' => fn ($service) => $service->withTrashed(),
                'staffProfile' => fn ($staff) => $staff->withTrashed(),
            ])
            ->get()
            ->sortByDesc(fn (BillLineItem $line): string => $line->bill->created_at->format('Y-m-d H:i:s').str_pad((string) $line->id, 12, '0', STR_PAD_LEFT))
            ->values();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): BillLineItem
    {
        return $this->model->create($data);
    }

    public function delete(BillLineItem $lineItem): bool
    {
        return (bool) $lineItem->delete();
    }

    /** @param array<string, mixed> $data */
    public function update(BillLineItem $lineItem, array $data): BillLineItem
    {
        $lineItem->update($data);

        return $lineItem;
    }
}
