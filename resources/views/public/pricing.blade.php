@extends('layouts.public')

@section('title', 'Pricing - Trava Salon')
@section('description', 'Trava Salon plans and prices, monthly or yearly, for salons of every size.')

@section('styles')
    .page-head {
        text-align: center;
        padding: 36px 0 8px;
    }

    .page-head h1 {
        font-size: clamp(1.9rem, 4vw, 2.6rem);
        margin: 0 0 10px;
        font-weight: 600;
    }

    .page-head p {
        margin: 0;
        color: var(--brand-muted);
    }

    .section-title {
        text-align: center;
        font-size: 1.7rem;
        margin: 56px 0 8px;
    }

    .plans {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-top: 24px;
    }

    .plan {
        display: flex;
        flex-direction: column;
        position: relative;
    }

    .plan.featured {
        border: 2px solid var(--brand-magenta);
        box-shadow: 0 24px 40px -24px rgba(159, 0, 93, .55);
    }

    .plan .ribbon {
        position: absolute;
        top: -14px;
        left: 50%;
        transform: translateX(-50%);
        background: var(--brand-magenta);
        color: #fff;
        font-size: .8rem;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
        padding: 4px 14px;
        border-radius: 999px;
        white-space: nowrap;
    }

    .plan .caption {
        font-size: .9rem;
        color: var(--brand-muted);
    }

    .plan .saving {
        font-size: .9rem;
        color: #1E6B3A;
        font-weight: 500;
    }

    @media (min-width: 900px) {
        .plan.featured {
            transform: translateY(-8px);
            padding-top: 34px;
            padding-bottom: 34px;
        }
    }

    .billing-toggle {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        margin-top: 28px;
        flex-wrap: wrap;
    }

    .segmented {
        display: inline-flex;
        border: 1px solid var(--brand-magenta);
        border-radius: 999px;
        overflow: hidden;
        background: #fff;
    }

    .segmented a {
        padding: 8px 22px;
        text-decoration: none;
        font-weight: 500;
        color: var(--brand-magenta);
    }

    .segmented a[aria-current="true"] {
        background: var(--brand-magenta);
        color: #fff;
    }

    .save-pill {
        background: var(--brand-amber);
        color: var(--brand-ink);
        font-size: .8rem;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 999px;
    }

    [hidden] {
        display: none !important;
    }

    .plan h3 {
        margin: 0;
        font-size: 1.25rem;
    }

    .plan .price {
        font-size: 2rem;
        font-weight: 700;
        color: var(--brand-magenta);
        margin: 10px 0 2px;
    }

    .plan .price small {
        font-size: .9rem;
        font-weight: 400;
        color: var(--brand-muted);
    }

    .plan ul {
        list-style: none;
        padding: 0;
        margin: 16px 0 0;
    }

    .plan li {
        padding: 5px 0;
        border-top: 1px solid var(--brand-line);
        font-size: .95rem;
    }

    .plan-actions {
        margin-top: auto;
        padding-top: 24px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .plan-actions .btn {
        margin: 0;
        text-align: center;
    }

    .gst-note {
        text-align: center;
        color: var(--brand-muted);
        font-size: .85rem;
        margin-top: 14px;
    }

    .compare-scroll {
        overflow-x: auto;
        margin-top: 24px;
        border: 1px solid var(--brand-line);
        border-radius: 18px;
        background: #fff;
    }

    .compare {
        width: 100%;
        min-width: 560px;
        border-collapse: collapse;
    }

    .compare th,
    .compare td {
        padding: 12px 16px;
        text-align: center;
        border-top: 1px solid var(--brand-line);
    }

    .compare thead th {
        border-top: none;
        color: var(--brand-magenta);
        font-size: 1.05rem;
    }

    .compare th[scope="row"],
    .compare thead th:first-child {
        text-align: left;
        font-weight: 500;
    }

    .compare .yes {
        color: #1E6B3A;
        font-weight: 700;
    }

    .compare .no {
        color: #767676;
    }

    .sr-only {
        position: absolute;
        left: -9999px;
    }

    .faq {
        max-width: 760px;
        margin: 24px auto 0;
    }

    .faq h3 {
        margin: 22px 0 4px;
        font-size: 1.05rem;
    }

    .faq p {
        margin: 0;
        color: var(--brand-muted);
    }
@endsection

@section('content')
    <section class="page-head">
        <h1>Pricing</h1>
        <p>
            @if($trial_days > 0)
                Every plan starts with a {{ $trial_days }}-day free trial, or buy now to start right away.
            @else
                Pick a plan and start right away.
            @endif
        </p>
        @include('public.partials.launch-offer')
    </section>

    <section aria-labelledby="plans-title">
        <h2 id="plans-title" class="section-title">Choose a plan</h2>

        @if($has_yearly)
            <div class="billing-toggle">
                <div class="segmented" role="group" aria-label="Billing period">
                    <a href="{{ route('pricing', ['billing' => 'monthly']) }}" data-billing="monthly" aria-current="{{ $billing === 'monthly' ? 'true' : 'false' }}">Monthly</a>
                    <a href="{{ route('pricing', ['billing' => 'yearly']) }}" data-billing="yearly" aria-current="{{ $billing === 'yearly' ? 'true' : 'false' }}">Yearly</a>
                </div>
                @if($max_savings_percent > 0)
                    <span class="save-pill">Save up to {{ $max_savings_percent }}%</span>
                @endif
            </div>
        @endif

        <div class="plans" id="plans">
            @foreach ($plans as $plan)
                <div class="card plan {{ $plan['is_featured'] ? 'featured' : '' }}">
                    @if($plan['is_featured'])
                        <span class="ribbon">Most popular</span>
                    @endif
                    <h3>{{ $plan['name'] }}</h3>
                    <div data-period="monthly" @if($plan['price_yearly']) data-switchable @endif @if($billing === 'yearly' && $plan['price_yearly']) hidden @endif>
                        <div class="price">&#8377;{{ number_format($plan['price_monthly']) }}<small> / month</small></div>
                    </div>
                    @if ($plan['price_yearly'])
                        <div data-period="yearly" data-switchable @if($billing !== 'yearly') hidden @endif>
                            <div class="price">&#8377;{{ number_format($plan['price_yearly']) }}<small> / year</small></div>
                            <div class="caption">&#8377;{{ number_format($plan['yearly_monthly_equivalent']) }} / month, billed yearly</div>
                            @if($plan['yearly_savings'] > 0)
                                <div class="saving">You save &#8377;{{ number_format($plan['yearly_savings']) }}</div>
                            @endif
                        </div>
                    @endif
                    <ul>
                        @if ($plan['max_users'])
                            <li>Up to {{ $plan['max_users'] }} users</li>
                        @endif
                        @if ($plan['max_branches'])
                            <li>{{ $plan['max_branches'] }} {{ $plan['max_branches'] === 1 ? 'branch' : 'branches' }}</li>
                        @endif
                        @if ($plan['extra_branch_price'])
                            <li>Extra branch &#8377;{{ number_format($plan['extra_branch_price']) }} / month</li>
                        @endif
                        @foreach ($plan['feature_labels'] as $label)
                            <li>{{ $label }}</li>
                        @endforeach
                    </ul>
                    <div class="plan-actions">
                        @if($trial_days > 0)
                            <a class="btn" data-event="trial_click" data-position="pricing_card" data-plan="{{ $plan['slug'] }}" data-plan-link data-href-monthly="{{ route('registration.create', ['plan' => $plan['slug'], 'mode' => 'trial', 'billing' => 'monthly']) }}" data-href-yearly="{{ route('registration.create', ['plan' => $plan['slug'], 'mode' => 'trial', 'billing' => $plan['price_yearly'] ? 'yearly' : 'monthly']) }}" href="{{ route('registration.create', ['plan' => $plan['slug'], 'mode' => 'trial', 'billing' => $billing === 'yearly' && $plan['price_yearly'] ? 'yearly' : 'monthly']) }}">Start {{ $trial_days }}-day free trial</a>
                        @endif
                        <a class="btn {{ $trial_days > 0 ? 'btn-outline' : '' }}" data-event="buy_click" data-plan="{{ $plan['slug'] }}" data-plan-link data-href-monthly="{{ route('registration.create', ['plan' => $plan['slug'], 'mode' => 'pay', 'billing' => 'monthly']) }}" data-href-yearly="{{ route('registration.create', ['plan' => $plan['slug'], 'mode' => 'pay', 'billing' => $plan['price_yearly'] ? 'yearly' : 'monthly']) }}" href="{{ route('registration.create', ['plan' => $plan['slug'], 'mode' => 'pay', 'billing' => $billing === 'yearly' && $plan['price_yearly'] ? 'yearly' : 'monthly']) }}">Buy now</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="gst-note">Prices exclude 18% GST.</div>
    </section>

    <section aria-labelledby="compare-title">
        <h2 id="compare-title" class="section-title">Compare plans</h2>

        <div class="compare-scroll" tabindex="0" role="region" aria-label="Plan comparison table">
            <table class="compare">
                <thead>
                    <tr>
                        <th scope="col">Feature</th>
                        @foreach ($plans as $plan)
                            <th scope="col">{{ $plan['name'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">Price</th>
                        @foreach ($plans as $plan)
                            <td>
                                <span data-period="monthly" @if($plan['price_yearly']) data-switchable @endif @if($billing === 'yearly' && $plan['price_yearly']) hidden @endif>&#8377;{{ number_format($plan['price_monthly']) }} / month</span>
                                @if($plan['price_yearly'])
                                    <span data-period="yearly" data-switchable @if($billing !== 'yearly') hidden @endif>&#8377;{{ number_format($plan['price_yearly']) }} / year</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Users</th>
                        @foreach ($plans as $plan)
                            <td>{{ $plan['max_users'] ? "Up to {$plan['max_users']}" : 'Unlimited' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Branches</th>
                        @foreach ($plans as $plan)
                            <td>{{ $plan['max_branches'] ?: 'Unlimited' }}</td>
                        @endforeach
                    </tr>
                    @foreach ($features as $key => $label)
                        <tr>
                            <th scope="row">{{ $label }}</th>
                            @foreach ($plans as $plan)
                                @if(in_array($key, $plan['features'], true))
                                    <td class="yes"><span aria-hidden="true">&#10003;</span><span class="sr-only">Included</span></td>
                                @else
                                    <td class="no"><span aria-hidden="true">&mdash;</span><span class="sr-only">Not included</span></td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="gst-note">Prices exclude 18% GST.</div>
    </section>

    <section aria-labelledby="faq-title">
        <h2 id="faq-title" class="section-title">Questions</h2>

        <div class="faq">
            <h3>How does the trial work?</h3>
            <p>
                @if($trial_days > 0)
                    Sign up, verify your email and use your plan free for {{ $trial_days }} days. No payment is needed to start.@if($launch_offer && $standard_trial_days > 0) If the launch offer places are all taken before you confirm, your trial is {{ $standard_trial_days }} days.@endif
                @else
                    There is no free trial at the moment. Choose a plan and your account starts once your payment is confirmed.
                @endif
            </p>

            <h3>Can I change plan later?</h3>
            <p>Yes. You can move to a different plan from your salon's subscription page.</p>

            <h3>How do I pay?</h3>
            <p>Online, through our secure payment gateway. You can pay after verifying your email, or from your salon's subscription page.</p>

            <h3>Is there a contract?</h3>
            <p>No. Plans are prepaid, monthly or yearly.</p>

            <h3>Where is my data?</h3>
            <p>Your salon's data is kept separate from every other salon on Trava Salon, and the Android app and web admin always show the same data.</p>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        (function () {
            var toggles = document.querySelectorAll('[data-billing]');

            function show(period) {
                document.querySelectorAll('[data-switchable]').forEach(function (el) {
                    el.hidden = el.dataset.period !== period;
                });
                document.querySelectorAll('[data-plan-link]').forEach(function (el) {
                    el.href = el.dataset['href' + (period === 'yearly' ? 'Yearly' : 'Monthly')];
                });
                toggles.forEach(function (el) {
                    el.setAttribute('aria-current', el.dataset.billing === period ? 'true' : 'false');
                });
            }

            toggles.forEach(function (el) {
                el.addEventListener('click', function (event) {
                    event.preventDefault();
                    show(el.dataset.billing);
                });
            });
        })();
    </script>
@endsection
