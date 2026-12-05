<?php

namespace App\Models;

use App\Enums\GatewayTransactionStatus;
use Database\Factories\GatewayTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id',
    'plan_id',
    'initiated_by',
    'subscription_payment_id',
    'gateway',
    'order_id',
    'status',
    'period',
    'months',
    'amount',
    'gst_amount',
    'refunded_amount',
    'currency',
    'gateway_txn_id',
    'bank_txn_id',
    'payment_mode',
    'response_code',
    'response_message',
    'gateway_token',
    'raw_response',
    'last_checked_at',
    'paid_at',
])]
class GatewayTransaction extends Model
{
    /** @use HasFactory<GatewayTransactionFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => GatewayTransactionStatus::class,
            'amount' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'gateway_token' => 'encrypted',
            'raw_response' => 'array',
            'last_checked_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /** @return Attribute<float, never> */
    protected function refundableAmount(): Attribute
    {
        return Attribute::get(fn (): float => max(0, round((float) $this->amount - (float) $this->refunded_amount, 2)));
    }

    public function isSuccessful(): bool
    {
        return $this->status === GatewayTransactionStatus::Success;
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return BelongsTo<User, $this> */
    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    /** @return BelongsTo<SubscriptionPayment, $this> */
    public function subscriptionPayment(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPayment::class);
    }

    /** @return HasMany<GatewayRefund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(GatewayRefund::class);
    }
}
