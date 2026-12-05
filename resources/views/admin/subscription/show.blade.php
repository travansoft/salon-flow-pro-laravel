@extends('layouts.admin')

@section('title', 'Subscription')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Subscription</h1>
            <p class="sfp-page-subtitle">Your plan, validity and payments. Choose a plan and pay online to renew instantly.</p>
        </div>
    </div>

    @if($returned_transaction)
        @if($returned_transaction->status === \App\Enums\GatewayTransactionStatus::Success)
            <div class="sfp-alert-success">Payment of &#8377;{{ number_format($returned_transaction->amount, 2) }} received. Your validity has been extended. Order {{ $returned_transaction->order_id }}.</div>
        @elseif($returned_transaction->status === \App\Enums\GatewayTransactionStatus::Failed)
            <div class="sfp-alert-error">Payment failed{{ $returned_transaction->response_message ? ': '.$returned_transaction->response_message : '' }}. Nothing was charged to you for order {{ $returned_transaction->order_id }}; please try again.</div>
        @else
            <div class="sfp-alert-success" style="background:#FFF6E0;color:#7A5200">Your payment (order {{ $returned_transaction->order_id }}) is still being confirmed. Use "Check status" in the list below in a moment.</div>
        @endif
    @endif

    <div class="sub-stats">
        <div class="sub-stat">
            <div class="sub-stat-label">Current plan</div>
            <div class="sub-stat-value">{{ $summary['plan']['name'] ?? 'No plan' }}</div>
        </div>
        <div class="sub-stat">
            <div class="sub-stat-label">Status</div>
            <div class="sub-stat-value">
                @if($summary['locked'])
                    <span class="sfp-pill sfp-pill-red">Expired</span>
                @else
                    <span class="sfp-pill sfp-pill-green">{{ $tenant->subscription_status->label() }}</span>
                @endif
            </div>
        </div>
        <div class="sub-stat">
            <div class="sub-stat-label">Valid until</div>
            <div class="sub-stat-value">{{ $valid_until ? $valid_until->format('d M Y') : 'No expiry' }}</div>
        </div>
        <div class="sub-stat">
            <div class="sub-stat-label">Days left</div>
            <div class="sub-stat-value">
                @if($summary['days_left'] !== null && ! $summary['locked'])
                    {{ $summary['days_left'] }} {{ $summary['days_left'] === 1 ? 'day' : 'days' }}
                @else
                    &mdash;
                @endif
            </div>
        </div>
    </div>

    <div class="sub-layout">
        <div>
            <div class="sfp-card">
                <div class="sub-step"><span class="sub-step-num">1</span> Choose your plan</div>

                @if($yearly_available)
                    <div class="sub-toggle" role="group" aria-label="Billing period">
                        <a href="{{ $tenantUrl->route('subscription.show', ['plan' => $selected_plan?->slug, 'period' => 'monthly']) }}" class="{{ $billing_period === 'monthly' ? 'active' : '' }}">Monthly</a>
                        <a href="{{ $tenantUrl->route('subscription.show', ['plan' => $selected_plan?->slug, 'period' => 'yearly']) }}" class="{{ $billing_period === 'yearly' ? 'active' : '' }}">Yearly</a>
                    </div>
                @endif

                <div class="sub-plans">
                    @foreach($plans as $plan)
                        @php($planQuote = $plan_quotes[$plan->id][$billing_period] ?? $plan_quotes[$plan->id]['monthly'])
                        <a href="{{ $tenantUrl->route('subscription.show', ['plan' => $plan->slug, 'period' => $billing_period]) }}" class="sub-plan {{ $selected_plan?->id === $plan->id ? 'selected' : '' }}" style="text-decoration:none;color:inherit">
                            <i class="bi bi-check-circle-fill sub-plan-check"></i>
                            <div class="sub-plan-name">
                                <span>{{ $plan->name }}</span>
                                @if($plan->is_featured)
                                    <span class="sub-plan-badge">Most popular</span>
                                @endif
                            </div>
                            <div class="sub-plan-price">&#8377;{{ number_format($planQuote['base']) }}</div>
                            <div class="sub-plan-per">per {{ $planQuote['period'] === 'yearly' ? 'year' : 'month' }} + {{ $gst_percent }}% GST</div>
                            <div class="sub-plan-note">
                                @if($planQuote['period'] === 'yearly' && $planQuote['saving'] > 0)
                                    Save &#8377;{{ number_format($planQuote['saving']) }} a year
                                @endif
                            </div>
                            @if($tenant->plan_id === $plan->id)
                                <span class="sfp-pill sfp-pill-green" style="margin-top:8px">Your plan</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <aside class="sub-aside">
            <div class="sfp-card">
                <h2 class="sfp-card-title">Pay online</h2>

                @if($selected_quote)
                    <div class="sub-summary-row"><span>Plan</span><strong>{{ $selected_plan->name }}</strong></div>
                    <div class="sub-summary-row"><span>Billing</span><strong>{{ $selected_quote['period'] === 'yearly' ? 'Yearly (12 months)' : 'Monthly (1 month)' }}</strong></div>
                    <div class="sub-summary-row"><span>Amount</span><span>&#8377;{{ number_format($selected_quote['base'], 2) }}</span></div>
                    <div class="sub-summary-row"><span>GST ({{ $gst_percent }}%)</span><span>&#8377;{{ number_format($selected_quote['gst'], 2) }}</span></div>
                    <div class="sub-summary-row sub-summary-total"><span>Total payable</span><strong>&#8377;{{ number_format($selected_quote['total'], 2) }}</strong></div>

                    @can('subscription.manage')
                        @if($gateways->isEmpty())
                            <p style="margin-top:14px;color:#94A19D;font-size:13.5px">Online payment is not available right now. Please contact support.</p>
                        @else
                            <form action="{{ $tenantUrl->route('subscription.checkout') }}" method="POST" style="margin-top:14px">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $selected_plan->id }}">
                                <input type="hidden" name="period" value="{{ $selected_quote['period'] }}">

                                @if($gateways->count() > 1)
                                    <div class="sfp-field">
                                        <label class="sfp-label">Pay with</label>
                                        @foreach($gateways as $gateway)
                                            <div class="form-check">
                                                <input type="radio" name="gateway" value="{{ $gateway->code }}" id="gw-{{ $gateway->code }}" class="form-check-input" @checked($loop->first)>
                                                <label for="gw-{{ $gateway->code }}" class="form-check-label">{{ $gateway->name }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <input type="hidden" name="gateway" value="{{ $gateways->first()->code }}">
                                @endif

                                <button type="submit" class="sfp-btn-primary sub-submit">Pay &#8377;{{ number_format($selected_quote['total'], 2) }}</button>
                                <div class="sub-summary-hint">You will be taken to {{ $gateways->count() === 1 ? $gateways->first()->name : 'the payment gateway' }} to complete the payment securely.</div>
                            </form>
                        @endif
                    @endcan
                @else
                    <p style="color:#94A19D">No plans are available right now.</p>
                @endif
            </div>
        </aside>
    </div>

    <h2 class="sfp-card-title" style="margin-top:28px">Online payments</h2>
    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:1.2fr 1.6fr 1fr 1fr 1fr 1.2fr">
            <span>Date</span>
            <span>Order</span>
            <span>Amount</span>
            <span>Mode</span>
            <span>Status</span>
            <span></span>
        </div>
        @forelse($transactions as $transaction)
            <div class="sfp-table-row" style="grid-template-columns:1.2fr 1.6fr 1fr 1fr 1fr 1.2fr">
                <span style="font-size:13.5px">{{ $transaction->created_at->format('d M Y, H:i') }}</span>
                <span class="sfp-mono" style="font-size:12.5px">{{ $transaction->order_id }}</span>
                <span style="font-size:13.5px">&#8377;{{ number_format($transaction->amount, 2) }}<br><small class="text-muted">{{ $transaction->plan?->name }} / {{ $transaction->months }} {{ $transaction->months === 1 ? 'month' : 'months' }}</small></span>
                <span style="font-size:13.5px">{{ $transaction->payment_mode ?? '—' }}</span>
                <span>
                    <span class="sfp-pill {{ $transaction->status->pill() }}">{{ $transaction->status->label() }}</span>
                    @if((float) $transaction->refunded_amount > 0)
                        <br><small class="text-muted">Refunded &#8377;{{ number_format($transaction->refunded_amount, 2) }}</small>
                    @endif
                </span>
                <span>
                    @can('subscription.manage')
                        @if(! $transaction->isSuccessful())
                            <form action="{{ $tenantUrl->route('subscription.transactions.refresh', ['transactionId' => $transaction->id]) }}" method="POST">
                                @csrf
                                <button type="submit" class="sfp-btn-outline">Check status</button>
                            </form>
                        @endif
                    @endcan
                </span>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns:1fr">
                <span style="color:#94A19D;font-size:13.5px">No online payments yet.</span>
            </div>
        @endforelse
    </div>

    <h2 class="sfp-card-title" style="margin-top:28px">Payment history</h2>
    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:1fr 1fr 1fr 1.5fr 1.5fr">
            <span>Recorded</span>
            <span>Amount</span>
            <span>Method</span>
            <span>Reference</span>
            <span>Period</span>
        </div>
        @forelse($payments as $payment)
            <div class="sfp-table-row" style="grid-template-columns:1fr 1fr 1fr 1.5fr 1.5fr">
                <span style="font-size:13.5px">{{ $payment->created_at->format('d M Y') }}</span>
                <span style="font-size:13.5px">&#8377;{{ number_format($payment->amount, 2) }}</span>
                <span style="font-size:13.5px">{{ strtoupper($payment->method) }}</span>
                <span class="sfp-mono" style="font-size:13px">{{ $payment->reference ?? '—' }}</span>
                <span style="font-size:13px">{{ $payment->period_start?->format('d M Y') }} to {{ $payment->period_end?->format('d M Y') }}</span>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns:1fr">
                <span style="color:#94A19D;font-size:13.5px">No confirmed payments yet.</span>
            </div>
        @endforelse
    </div>
@endsection
