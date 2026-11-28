<?php

namespace Tests\Concerns;

use App\Models\Bill;
use App\Models\BillLineItem;
use App\Models\Service;

/** Requires ActsAsTenant and CreatesIncentiveBills::useTenantAndBranchContext. */
trait CreatesSplitRevenueBills
{
    protected function lineOnBill(?Service $service, string $amount, string $status = Bill::StatusPaid): void
    {
        $bill = Bill::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'status' => $status,
            'total' => $amount,
            'created_at' => now(),
        ]);

        BillLineItem::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'bill_id' => $bill->id,
            'service_id' => $service?->id,
            'line_total' => $amount,
            'discount_amount' => 0,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'igst_amount' => 0,
        ]);
    }
}
