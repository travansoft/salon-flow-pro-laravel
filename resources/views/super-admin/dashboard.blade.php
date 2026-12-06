@extends('layouts.super-admin')

@section('title', 'Platform Dashboard')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Platform overview</h1>
            <p class="sfp-page-subtitle">Growth, revenue and conversion across Trava Salon. Click any figure to drill down.</p>
        </div>
        <div class="sfp-period-tabs">
            @foreach ($periods as $key => $option)
                <a href="{{ $superAdminUrl->route('superAdmin.dashboard', ['period' => $key]) }}" class="sfp-period-tab {{ $period === $key ? 'active' : '' }}">{{ $option['label'] }}</a>
            @endforeach
        </div>
    </div>

    <div class="sfp-kpi-grid">
        <a class="sfp-card sfp-kpi" href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['subscription' => 'active']) }}">
            <div class="sfp-label">MRR</div>
            <div class="sfp-heading sfp-kpi-value">&#8377;{{ number_format($mrr) }}</div>
            <div class="sfp-kpi-note">ARR &#8377;{{ number_format($arr) }} &middot; {{ $payingSubscribers }} paying &middot; ARPA &#8377;{{ number_format($arpa) }}</div>
        </a>

        <a class="sfp-card sfp-kpi" href="{{ $superAdminUrl->route('superAdmin.revenue.index') }}">
            <div class="sfp-label">Collected ({{ strtolower($periods[$period]['label']) }})</div>
            <div class="sfp-heading sfp-kpi-value">&#8377;{{ number_format($revenue) }}</div>
            <div class="sfp-kpi-note">
                @if ($revenueChange === null)
                    No prior period to compare
                @else
                    <span class="{{ $revenueChange >= 0 ? 'sfp-delta-up' : 'sfp-delta-down' }}">{{ $revenueChange >= 0 ? '↑' : '↓' }} {{ number_format(abs($revenueChange), 1) }}%</span> vs previous &middot; {{ $payingTenants }} tenants paid
                @endif
            </div>
        </a>

        <a class="sfp-card sfp-kpi" href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">
            <div class="sfp-label">New signups</div>
            <div class="sfp-heading sfp-kpi-value">{{ $signups }}</div>
            <div class="sfp-kpi-note">
                @if ($signupsChange === null)
                    No prior period to compare
                @else
                    <span class="{{ $signupsChange >= 0 ? 'sfp-delta-up' : 'sfp-delta-down' }}">{{ $signupsChange >= 0 ? '↑' : '↓' }} {{ number_format(abs($signupsChange), 1) }}%</span> vs previous
                @endif
            </div>
        </a>

        <a class="sfp-card sfp-kpi" href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['paid' => 1, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">
            <div class="sfp-label">Signup → paid</div>
            <div class="sfp-heading sfp-kpi-value">{{ $conversionRate === null ? '—' : number_format($conversionRate, 1).'%' }}</div>
            <div class="sfp-kpi-note">of this period's signups have paid</div>
        </a>

        <a class="sfp-card sfp-kpi" href="{{ $superAdminUrl->route('superAdmin.tenants.index') }}">
            <div class="sfp-label">Total tenants</div>
            <div class="sfp-heading sfp-kpi-value">{{ $totalTenants }}</div>
            <div class="sfp-kpi-note">{{ $statusCounts['trialing'] ?? 0 }} on trial &middot; {{ ($statusCounts['locked'] ?? 0) + ($statusCounts['canceled'] ?? 0) }} lapsed</div>
        </a>
    </div>

    <div class="sfp-grid-auto">
        <div class="sfp-card">
            <div class="sfp-card-title">Revenue by month <span class="sfp-list-sub">(click a bar for payments)</span></div>
            <x-bar-chart :points="$revenuePoints" />
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">Signups <span class="sfp-list-sub">({{ strtolower($periods[$period]['label']) }}{{ $period === '365d' || $period === '90d' ? ', weekly' : '' }})</span></div>
            <x-bar-chart :points="$signupPoints" color="#2F6849" />
        </div>
    </div>

    <div class="sfp-grid-auto">
        <div class="sfp-card">
            <div class="sfp-card-title">Conversion funnel</div>
            @php $funnelPeak = max(1, $funnel[0]['count']); @endphp
            @foreach ($funnel as $step)
                <a class="sfp-meter-row" href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'paid' => $step['label'] === 'Paid' ? 1 : null]) }}">
                    <div class="sfp-meter-head">
                        <span>{{ $step['label'] }}</span>
                        <span class="sfp-mono">{{ $step['count'] }}@if ($funnel[0]['count'] > 0) &middot; {{ number_format($step['count'] / $funnelPeak * 100) }}%@endif</span>
                    </div>
                    <div class="sfp-meter-track"><div class="sfp-meter-fill" style="width: {{ $step['count'] / $funnelPeak * 100 }}%"></div></div>
                </a>
            @endforeach

            @if (count($signupModes) > 0)
                <div class="sfp-list-sub" style="margin-top: 6px;">
                    Chose:
                    @foreach ($signupModes as $mode => $count)
                        <a href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['signup_mode' => $mode, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="sfp-pill sfp-pill-neutral">{{ $mode === 'pay_now' ? 'Pay now' : 'Free trial' }} {{ $count }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">Tenants by status</div>
            @foreach (\App\Enums\SubscriptionStatus::cases() as $status)
                @php $count = $statusCounts[$status->value] ?? 0; @endphp
                <a class="sfp-meter-row" href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['subscription' => $status->value]) }}">
                    <div class="sfp-meter-head">
                        <span><span class="sfp-pill {{ $status->pill() }}">{{ $status->label() }}</span></span>
                        <span class="sfp-mono">{{ $count }}</span>
                    </div>
                    <div class="sfp-meter-track"><div class="sfp-meter-fill" style="width: {{ $totalTenants > 0 ? $count / $totalTenants * 100 : 0 }}%"></div></div>
                </a>
            @endforeach
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">MRR by plan</div>
            @forelse ($mrrByPlan as $plan)
                <a class="sfp-meter-row" href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['subscription' => 'active', 'plan' => $plan['plan_id']]) }}">
                    <div class="sfp-meter-head">
                        <span>{{ $plan['name'] }} <span class="sfp-list-sub">{{ $plan['count'] }} {{ Str::plural('tenant', $plan['count']) }}</span></span>
                        <span class="sfp-mono">&#8377;{{ number_format($plan['mrr']) }}</span>
                    </div>
                    <div class="sfp-meter-track"><div class="sfp-meter-fill" style="width: {{ $mrr > 0 ? $plan['mrr'] / $mrr * 100 : 0 }}%"></div></div>
                </a>
            @empty
                <p class="sfp-empty-note">No active paid subscriptions yet.</p>
            @endforelse
        </div>
    </div>

    <div class="sfp-grid-auto">
        <div class="sfp-card">
            <div class="sfp-card-title">Hot leads: trials ending in 7 days</div>
            @forelse ($expiringTrials as $tenant)
                <a class="sfp-list-row" href="{{ $superAdminUrl->route('superAdmin.tenants.show', $tenant) }}">
                    <span>{{ $tenant->name }}<div class="sfp-list-sub">{{ $tenant->owner_email ?? $tenant->phone ?? $tenant->subdomain }}</div></span>
                    <span class="sfp-pill sfp-pill-amber">{{ $tenant->trial_ends_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="sfp-empty-note">No trials expiring this week.</p>
            @endforelse
            <a href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['subscription' => 'expiring']) }}" class="sfp-action-link">View all expiring</a>
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">Win-back: locked or past due</div>
            @forelse ($lapsedTenants as $tenant)
                <a class="sfp-list-row" href="{{ $superAdminUrl->route('superAdmin.tenants.show', $tenant) }}">
                    <span>{{ $tenant->name }}<div class="sfp-list-sub">{{ $tenant->plan?->name ?? 'No plan' }} &middot; {{ $tenant->owner_email ?? $tenant->subdomain }}</div></span>
                    <span class="sfp-pill {{ $tenant->subscription_status->pill() }}">{{ $tenant->subscription_status->label() }}</span>
                </a>
            @empty
                <p class="sfp-empty-note">Nobody is locked out right now.</p>
            @endforelse
            <a href="{{ $superAdminUrl->route('superAdmin.tenants.index', ['subscription' => 'locked']) }}" class="sfp-action-link">View all locked</a>
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">Top payers ({{ strtolower($periods[$period]['label']) }})</div>
            @forelse ($topPayers as $payer)
                <a class="sfp-list-row" href="{{ $superAdminUrl->route('superAdmin.tenants.show', $payer['tenant_id']) }}">
                    <span>{{ $payer['name'] }}<div class="sfp-list-sub">{{ $payer['payments'] }} {{ Str::plural('payment', $payer['payments']) }}</div></span>
                    <span class="sfp-mono">&#8377;{{ number_format($payer['amount']) }}</span>
                </a>
            @empty
                <p class="sfp-empty-note">No payments in this period.</p>
            @endforelse
        </div>
    </div>

    <div class="sfp-grid-auto">
        <div class="sfp-card">
            <div class="sfp-card-title">Revenue by plan ({{ strtolower($periods[$period]['label']) }})</div>
            @php $planPeak = max(1, ...array_column($revenueByPlan, 'amount') ?: [1]); @endphp
            @forelse ($revenueByPlan as $row)
                <div class="sfp-meter-row">
                    <div class="sfp-meter-head">
                        <span>{{ $row['name'] }} <span class="sfp-list-sub">{{ $row['payments'] }} {{ Str::plural('payment', $row['payments']) }}</span></span>
                        <span class="sfp-mono">&#8377;{{ number_format($row['amount']) }}</span>
                    </div>
                    <div class="sfp-meter-track"><div class="sfp-meter-fill" style="width: {{ $row['amount'] / $planPeak * 100 }}%"></div></div>
                </div>
            @empty
                <p class="sfp-empty-note">No payments in this period.</p>
            @endforelse
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">Payment methods</div>
            @php $methodPeak = max(1, ...array_column($revenueByMethod, 'amount') ?: [1]); @endphp
            @forelse ($revenueByMethod as $method => $row)
                <div class="sfp-meter-row">
                    <div class="sfp-meter-head">
                        <span style="text-transform: capitalize;">{{ $method }} <span class="sfp-list-sub">{{ $row['payments'] }}</span></span>
                        <span class="sfp-mono">&#8377;{{ number_format($row['amount']) }}</span>
                    </div>
                    <div class="sfp-meter-track"><div class="sfp-meter-fill" style="width: {{ $row['amount'] / $methodPeak * 100 }}%"></div></div>
                </div>
            @empty
                <p class="sfp-empty-note">No payments in this period.</p>
            @endforelse
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">Checkout outcomes</div>
            @foreach (\App\Enums\GatewayTransactionStatus::cases() as $status)
                @if (isset($gatewayOutcomes[$status->value]))
                    <a class="sfp-list-row" href="{{ $superAdminUrl->route('superAdmin.paymentTransactions.index', ['status' => $status->value, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">
                        <span class="sfp-pill {{ $status->pill() }}">{{ $status->label() }}</span>
                        <span class="sfp-mono">{{ $gatewayOutcomes[$status->value] }}</span>
                    </a>
                @endif
            @endforeach
            @if (count($gatewayOutcomes) === 0)
                <p class="sfp-empty-note">No online checkout attempts in this period.</p>
            @endif
        </div>
    </div>

    <div class="sfp-card">
        <div class="sfp-card-title">Latest signups</div>
        @forelse ($recentSignups as $tenant)
            <a class="sfp-list-row" href="{{ $superAdminUrl->route('superAdmin.tenants.show', $tenant) }}">
                <span>{{ $tenant->name }}<div class="sfp-list-sub">{{ $tenant->owner_email ?? $tenant->subdomain }} &middot; {{ $tenant->created_at->diffForHumans() }}</div></span>
                <span class="sfp-pill {{ $tenant->subscription_status->pill() }}">{{ $tenant->subscription_status->label() }}</span>
            </a>
        @empty
            <p class="sfp-empty-note">No tenants yet.</p>
        @endforelse
        <a href="{{ $superAdminUrl->route('superAdmin.tenants.index') }}" class="sfp-action-link">All tenants</a>
    </div>
@endsection
