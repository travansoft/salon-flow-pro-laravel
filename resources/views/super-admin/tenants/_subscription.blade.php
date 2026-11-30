<div class="sfp-card">
    <div class="sfp-card-title">Subscription</div>

    <p>
        <strong>Status:</strong>
        <span class="sfp-pill {{ $tenant->subscription_status->value === 'locked' ? 'sfp-pill-red' : 'sfp-pill-blue' }}">{{ $tenant->subscription_status->label() }}</span>
    </p>
    <p><strong>Plan:</strong> {{ $tenant->plan?->name ?? '—' }}</p>
    <p><strong>Custom price:</strong> {{ $tenant->custom_price !== null ? '₹'.$tenant->custom_price : '—' }}</p>
    <p><strong>Valid until:</strong>
        @if ($validUntil)
            {{ $validUntil->format('d M Y') }} ({{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left)
        @else
            No expiry
        @endif
    </p>

    <div class="sfp-card-title" style="margin-top: 24px;">Extend validity</div>
    <form action="{{ $superAdminUrl->route('superAdmin.tenants.subscription.extend', $tenant) }}" method="POST" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
        @csrf
        <div class="sfp-field">
            <label class="sfp-label">Days</label>
            <input type="number" min="1" name="days" id="extendDays" class="sfp-input" style="width: 100px;" value="{{ old('days') }}">
            @error('days')
                <span class="sfp-invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
        <div class="sfp-field" style="flex: 1; min-width: 220px;">
            <label class="sfp-label">Reason *</label>
            <input type="text" name="reason" class="sfp-input" value="{{ old('reason') }}">
            @error('reason')
                <span class="sfp-invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
        <button type="submit" class="sfp-btn-primary">Extend</button>
    </form>
    <div style="display: flex; gap: 8px; margin-bottom: 16px;">
        @foreach ([7, 14, 30, 90] as $quickDays)
            <button type="button" class="sfp-btn-outline" onclick="document.getElementById('extendDays').value = {{ $quickDays }}">+{{ $quickDays }} days</button>
        @endforeach
    </div>

    <form action="{{ $superAdminUrl->route('superAdmin.tenants.subscription.validUntil', $tenant) }}" method="POST" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
        @csrf
        <div class="sfp-field">
            <label class="sfp-label">Set valid until</label>
            <input type="date" name="valid_until" class="sfp-input" value="{{ old('valid_until') }}">
            @error('valid_until')
                <span class="sfp-invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
        <div class="sfp-field" style="flex: 1; min-width: 220px;">
            <label class="sfp-label">Reason *</label>
            <input type="text" name="reason" class="sfp-input">
        </div>
        <button type="submit" class="sfp-btn-outline">Set date</button>
    </form>

    <div class="sfp-card-title" style="margin-top: 24px;">Plan and price</div>
    <form action="{{ $superAdminUrl->route('superAdmin.tenants.subscription.plan', $tenant) }}" method="POST" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
        @csrf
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
            @error('custom_price')
                <span class="sfp-invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
        <button type="submit" class="sfp-btn-outline">Save plan</button>
    </form>

    <div class="sfp-card-title" style="margin-top: 24px;">{{ $tenant->subscription_status->value === 'locked' ? 'Unlock' : 'Lock' }}</div>
    <form action="{{ $superAdminUrl->route($tenant->subscription_status->value === 'locked' ? 'superAdmin.tenants.subscription.unlock' : 'superAdmin.tenants.subscription.lock', $tenant) }}" method="POST" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
        @csrf
        <div class="sfp-field" style="flex: 1; min-width: 220px;">
            <label class="sfp-label">Reason *</label>
            <input type="text" name="reason" class="sfp-input">
        </div>
        <button type="submit" class="sfp-btn-outline">{{ $tenant->subscription_status->value === 'locked' ? 'Unlock' : 'Lock' }}</button>
    </form>

    <div class="sfp-card-title" style="margin-top: 24px;">Record offline payment</div>
    <form action="{{ $superAdminUrl->route('superAdmin.tenants.subscription.payment', $tenant) }}" method="POST">
        @csrf
        <div class="sfp-split-2">
            <div class="sfp-field">
                <label class="sfp-label">Amount (&#8377;) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" id="paymentAmount" class="sfp-input" value="{{ old('amount', $paymentAmounts[1] ?? '') }}">
                @error('amount')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
            <div class="sfp-field">
                <label class="sfp-label">Months *</label>
                <input type="number" min="1" max="36" name="months" id="paymentMonths" class="sfp-input" value="{{ old('months', 1) }}">
                <div style="display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap;">
                    @foreach ([1 => '1 month', 3 => '3 months', 6 => '6 months', 12 => '12 months (Yearly)'] as $quickMonths => $quickLabel)
                        <button type="button" class="sfp-btn-outline" onclick="document.getElementById('paymentMonths').value = {{ $quickMonths }}; @isset($paymentAmounts[$quickMonths]) document.getElementById('paymentAmount').value = {{ $paymentAmounts[$quickMonths] }}; @endisset">{{ $quickLabel }}</button>
                    @endforeach
                </div>
                @error('months')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>
        <div class="sfp-split-2">
            <div class="sfp-field">
                <label class="sfp-label">Method *</label>
                <select name="method" class="sfp-select">
                    @foreach (['upi' => 'UPI', 'bank' => 'Bank transfer', 'cash' => 'Cash', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('method')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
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
        <button type="submit" class="sfp-btn-primary">Record payment</button>
    </form>
</div>

<div class="sfp-card">
    <div class="sfp-card-title">Payments</div>
    @forelse ($payments as $payment)
        <p>{{ $payment->created_at->format('d M Y') }} &middot; &#8377;{{ $payment->amount }} &middot; {{ strtoupper($payment->method) }} &middot; {{ $payment->reference ?? '—' }} &middot; {{ $payment->period_start->format('d M Y') }} to {{ $payment->period_end->format('d M Y') }} &middot; {{ $payment->period_months }} {{ $payment->period_months === 1 ? 'month' : 'months' }}{{ $payment->period_months === 12 ? ' / yearly' : '' }}</p>
    @empty
        <p style="color: #94A19D;">No payments recorded.</p>
    @endforelse
</div>

<div class="sfp-card">
    <div class="sfp-card-title">Subscription history</div>
    @forelse ($events as $event)
        <p>
            {{ $event->created_at->format('d M Y, H:i') }} &middot; <strong>{{ str_replace('_', ' ', $event->type) }}</strong>
            @if ($event->days) ({{ $event->days }} days) @endif
            @if ($event->new_ends_at) &rarr; {{ $event->new_ends_at->format('d M Y') }} @endif
            @if ($event->reason) &middot; {{ $event->reason }} @endif
            &middot; {{ $event->actor_name ?? 'System' }}
        </p>
    @empty
        <p style="color: #94A19D;">No events yet.</p>
    @endforelse
</div>
