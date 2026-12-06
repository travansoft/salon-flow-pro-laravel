@extends('layouts.admin')

@section('title', 'Choose a plan')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Choose a plan</h1>
            <p class="sfp-page-subtitle">Pick a plan and billing period, then pay online. Your validity is extended instantly.</p>
        </div>
        <a href="{{ $tenantUrl->route('subscription.show') }}" class="sfp-btn-outline"><i class="bi bi-arrow-left"></i> Back to subscription</a>
    </div>

    <div class="sub-layout">
        <div>
            <div class="sfp-card">
                <div class="sub-step"><span class="sub-step-num">1</span> Choose your plan</div>

                @if($yearly_available)
                    <div class="sub-toggle" role="group" aria-label="Billing period">
                        <a href="{{ $tenantUrl->route('subscription.plans', ['plan' => $selected_plan?->slug, 'period' => 'monthly']) }}" class="{{ $billing_period === 'monthly' ? 'active' : '' }}">Monthly</a>
                        <a href="{{ $tenantUrl->route('subscription.plans', ['plan' => $selected_plan?->slug, 'period' => 'yearly']) }}" class="{{ $billing_period === 'yearly' ? 'active' : '' }}">Yearly</a>
                    </div>
                @endif

                <div class="sub-plans">
                    @foreach($plans as $plan)
                        @php($planQuote = $plan_quotes[$plan->id][$billing_period] ?? $plan_quotes[$plan->id]['monthly'])
                        <a href="{{ $tenantUrl->route('subscription.plans', ['plan' => $plan->slug, 'period' => $billing_period]) }}" class="sub-plan {{ $selected_plan?->id === $plan->id ? 'selected' : '' }}" style="text-decoration:none;color:inherit">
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
@endsection
