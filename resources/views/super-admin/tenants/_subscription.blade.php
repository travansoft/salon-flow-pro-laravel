<div class="sfp-card">
    <div class="sfp-card-head">
        <div class="sfp-card-title">Subscription</div>
        <div class="sfp-card-actions">
            <button type="button" class="sfp-btn-outline" data-bs-toggle="modal" data-bs-target="#modalExtend">Extend validity</button>
            <button type="button" class="sfp-btn-outline" data-bs-toggle="modal" data-bs-target="#modalValidUntil">Set date</button>
            <button type="button" class="sfp-btn-outline" data-bs-toggle="modal" data-bs-target="#modalPlan">Change plan &amp; price</button>
            <button type="button" class="sfp-btn-outline" data-bs-toggle="modal" data-bs-target="#modalLock">{{ $tenant->subscription_status->value === 'locked' ? 'Unlock' : 'Lock' }}</button>
            <button type="button" class="sfp-btn-primary" data-bs-toggle="modal" data-bs-target="#modalPayment">Record offline payment</button>
        </div>
    </div>

    <div class="sfp-info-grid">
        <div>
            <div class="sfp-info-label">Status</div>
            <div class="sfp-info-value"><span class="sfp-pill {{ $tenant->subscription_status->pill() }}">{{ $tenant->subscription_status->label() }}</span></div>
        </div>
        <div>
            <div class="sfp-info-label">Plan</div>
            <div class="sfp-info-value">{{ $tenant->plan?->name ?? '—' }}</div>
        </div>
        <div>
            <div class="sfp-info-label">Custom price</div>
            <div class="sfp-info-value">{{ $tenant->custom_price !== null ? '₹'.$tenant->custom_price : '—' }}</div>
        </div>
        <div>
            <div class="sfp-info-label">Valid until</div>
            <div class="sfp-info-value">
                @if ($validUntil)
                    {{ $validUntil->format('d M Y') }} ({{ $daysLeft }} {{ Str::plural('day', $daysLeft) }} left)
                @else
                    No expiry
                @endif
            </div>
        </div>
        @if ($tenant->trial_ends_at)
            <div>
                <div class="sfp-info-label">Trial ends</div>
                <div class="sfp-info-value">{{ $tenant->trial_ends_at->format('d M Y') }}</div>
            </div>
        @endif
    </div>
</div>

<div class="sfp-card">
    <div class="sfp-card-title">Payments</div>
    @if ($payments->isEmpty())
        <p class="sfp-empty-note">No payments recorded.</p>
    @else
        <div class="sfp-table-wrap">
            <div class="sfp-table-head-row" style="grid-template-columns: 1fr 1fr 1fr 1.4fr 2fr 1fr;">
                <div>Date</div>
                <div>Amount</div>
                <div>Method</div>
                <div>Reference</div>
                <div>Period covered</div>
                <div>Length</div>
            </div>
            @foreach ($payments as $payment)
                <div class="sfp-table-row" style="grid-template-columns: 1fr 1fr 1fr 1.4fr 2fr 1fr;">
                    <div>{{ $payment->created_at->format('d M Y') }}</div>
                    <div class="sfp-mono">{{ Format::money($payment->amount) }}</div>
                    <div>{{ Format::paymentMethod($payment->method) }}</div>
                    <div>{{ $payment->reference ?? '—' }}</div>
                    <div>{{ $payment->period_start->format('d M Y') }} to {{ $payment->period_end->format('d M Y') }}</div>
                    <div>{{ $payment->period_months }} {{ $payment->period_months === 1 ? 'month' : 'months' }}{{ $payment->period_months === 12 ? ' / yearly' : '' }}</div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="sfp-card">
    <div class="sfp-card-title">Subscription history</div>
    @forelse ($events as $event)
        <div class="sfp-list-row">
            <span>
                <strong style="text-transform: capitalize;">{{ str_replace('_', ' ', $event->type) }}</strong>
                @if ($event->days) <span class="sfp-list-sub">({{ $event->days }} days)</span> @endif
                @if ($event->new_ends_at) <span class="sfp-list-sub">&rarr; {{ $event->new_ends_at->format('d M Y') }}</span> @endif
                @if ($event->reason)<div class="sfp-list-sub">{{ $event->reason }}</div>@endif
            </span>
            <span class="sfp-list-sub" style="text-align: right;">{{ $event->created_at->format(Format::DateTimeFormat) }}<br>{{ $event->actor_name ?? 'System' }}</span>
        </div>
    @empty
        <p class="sfp-empty-note">No events yet.</p>
    @endforelse
</div>

<x-modal id="modalExtend" title="Extend validity">
    <form action="{{ $superAdminUrl->route('superAdmin.tenants.subscription.extend', $tenant) }}" method="POST">
        @csrf
        <input type="hidden" name="_modal" value="modalExtend">
        <div class="sfp-field">
            <label class="sfp-label">Days *</label>
            <input type="number" min="1" name="days" id="extendDays" class="sfp-input" value="{{ old('days') }}">
            <div class="sfp-quick-row">
                @foreach ([7, 14, 30, 90] as $quickDays)
                    <button type="button" class="sfp-btn-outline" onclick="document.getElementById('extendDays').value = {{ $quickDays }}">+{{ $quickDays }} days</button>
                @endforeach
            </div>
        </div>
        <div class="sfp-field">
            <label class="sfp-label">Reason *</label>
            <input type="text" name="reason" class="sfp-input" value="{{ old('reason') }}">
        </div>
        <div class="sfp-form-actions">
            <button type="submit" class="sfp-btn-primary">Extend</button>
        </div>
    </form>
</x-modal>

<x-modal id="modalValidUntil" title="Set valid until">
    <form action="{{ $superAdminUrl->route('superAdmin.tenants.subscription.validUntil', $tenant) }}" method="POST">
        @csrf
        <input type="hidden" name="_modal" value="modalValidUntil">
        <div class="sfp-field">
            <label class="sfp-label">Valid until *</label>
            <input type="date" name="valid_until" class="sfp-input" value="{{ old('valid_until', $validUntil?->format('Y-m-d')) }}">
        </div>
        <div class="sfp-field">
            <label class="sfp-label">Reason *</label>
            <input type="text" name="reason" class="sfp-input" value="{{ old('reason') }}">
        </div>
        <div class="sfp-form-actions">
            <button type="submit" class="sfp-btn-primary">Set date</button>
        </div>
    </form>
</x-modal>

<x-modal id="modalPlan" title="Plan and price">
    <form action="{{ $superAdminUrl->route('superAdmin.tenants.subscription.plan', $tenant) }}" method="POST">
        @csrf
        <input type="hidden" name="_modal" value="modalPlan">
        <div class="sfp-field">
            <label class="sfp-label">Plan</label>
            <select name="plan_id" class="sfp-select">
                <option value="">None</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected((int) old('plan_id', $tenant->plan_id) === $plan->id)>{{ $plan->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sfp-field">
            <label class="sfp-label">Custom price (&#8377;/month)</label>
            <input type="number" step="0.01" min="0" name="custom_price" class="sfp-input" value="{{ old('custom_price', $tenant->custom_price) }}">
        </div>
        <div class="sfp-form-actions">
            <button type="submit" class="sfp-btn-primary">Save plan</button>
        </div>
    </form>
</x-modal>

<x-modal id="modalLock" :title="$tenant->subscription_status->value === 'locked' ? 'Unlock' : 'Lock'">
    <form action="{{ $superAdminUrl->route($tenant->subscription_status->value === 'locked' ? 'superAdmin.tenants.subscription.unlock' : 'superAdmin.tenants.subscription.lock', $tenant) }}" method="POST">
        @csrf
        <input type="hidden" name="_modal" value="modalLock">
        <div class="sfp-field">
            <label class="sfp-label">Reason *</label>
            <input type="text" name="reason" class="sfp-input" value="{{ old('reason') }}">
        </div>
        <div class="sfp-form-actions">
            <button type="submit" class="sfp-btn-primary">{{ $tenant->subscription_status->value === 'locked' ? 'Unlock' : 'Lock' }}</button>
        </div>
    </form>
</x-modal>

<x-modal id="modalPayment" title="Record offline payment" :wide="true">
    <form action="{{ $superAdminUrl->route('superAdmin.tenants.subscription.payment', $tenant) }}" method="POST">
        @csrf
        <input type="hidden" name="_modal" value="modalPayment">
        <div class="sfp-split-2">
            <div class="sfp-field">
                <label class="sfp-label">Amount (&#8377;) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" id="paymentAmount" class="sfp-input" value="{{ old('amount', $paymentAmounts[1] ?? '') }}">
            </div>
            <div class="sfp-field">
                <label class="sfp-label">Months *</label>
                <input type="number" min="1" max="36" name="months" id="paymentMonths" class="sfp-input" value="{{ old('months', 1) }}">
            </div>
        </div>
        <div class="sfp-quick-row" style="margin: -4px 0 14px;">
            @foreach ([1 => '1 month', 3 => '3 months', 6 => '6 months', 12 => '12 months (Yearly)'] as $quickMonths => $quickLabel)
                <button type="button" class="sfp-btn-outline" onclick="document.getElementById('paymentMonths').value = {{ $quickMonths }}; @isset($paymentAmounts[$quickMonths]) document.getElementById('paymentAmount').value = {{ $paymentAmounts[$quickMonths] }}; @endisset">{{ $quickLabel }}</button>
            @endforeach
        </div>
        <div class="sfp-split-2">
            <div class="sfp-field">
                <label class="sfp-label">Method *</label>
                <select name="method" class="sfp-select">
                    @foreach (['upi' => 'UPI', 'bank' => 'Bank transfer', 'cash' => 'Cash', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sfp-field">
                <label class="sfp-label">Reference</label>
                <input type="text" name="reference" class="sfp-input" value="{{ old('reference') }}">
            </div>
        </div>
        <div class="sfp-field">
            <label class="sfp-label">Notes</label>
            <input type="text" name="notes" class="sfp-input" value="{{ old('notes') }}">
        </div>
        <div class="sfp-form-actions">
            <button type="submit" class="sfp-btn-primary">Record payment</button>
        </div>
    </form>
</x-modal>
