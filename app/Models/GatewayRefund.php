<?php

namespace App\Models;

use App\Enums\GatewayRefundStatus;
use Database\Factories\GatewayRefundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'gateway_transaction_id',
    'ref_id',
    'gateway_refund_id',
    'amount',
    'status',
    'reason',
    'response_message',
    'initiated_by',
    'raw_response',
    'last_checked_at',
])]
class GatewayRefund extends Model
{
    /** @use HasFactory<GatewayRefundFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => GatewayRefundStatus::class,
            'amount' => 'decimal:2',
            'raw_response' => 'array',
            'last_checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<GatewayTransaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(GatewayTransaction::class, 'gateway_transaction_id');
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
