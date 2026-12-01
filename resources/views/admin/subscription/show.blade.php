@extends('layouts.admin')

@section('title', 'Subscription')

@section('content')
    @php($selectedId = (int) old('plan_id', $selected_plan?->id))
    @php($activePeriod = old('period', $billing_period))
    @php($selectedQuotes = $plan_quotes[$selectedId] ?? null)
    @php($summaryQuote = $selectedQuotes === null ? null : ($selectedQuotes[$activePeriod] ?? $selectedQuotes['monthly']))
    @php($selectedName = $plans->firstWhere('id', $selectedId)?->name)

    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Subscription</h1>
            <p class="sfp-page-subtitle">Pick a plan, pay, and share the transaction details. We activate your account after verification.</p>
        </div>
    </div>

    <div class="sub-stats">
        <div class="sub-stat">
            <div class="sub-stat-label">Current plan</div>
            <div class="sub-stat-value">{{ $summary['plan']['name'] ?? 'No plan' }}</div>
        </div>
        <div class="sub-stat">
            <div class="sub-stat-label">Status</div>
            <div class="sub-stat-value">
                @if ($summary['locked'])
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
                @if ($summary['days_left'] !== null && ! $summary['locked'])
                    {{ $summary['days_left'] }} {{ $summary['days_left'] === 1 ? 'day' : 'days' }}
                @else
                    &mdash;
                @endif
            </div>
        </div>
    </div>

    <div class="sub-layout" id="sub-root" data-quotes="{{ json_encode($plan_quotes) }}">
        <div>
            <div class="sfp-card" id="choose-plan">
                <div class="sub-step"><span class="sub-step-num">1</span> Choose your plan</div>

                @if ($yearly_available)
                    <div class="sub-toggle" role="group" aria-label="Billing period">
                        <button type="button" data-period="monthly" class="{{ $activePeriod === 'monthly' ? 'active' : '' }}">Monthly</button>
                        <button type="button" data-period="yearly" class="{{ $activePeriod === 'yearly' ? 'active' : '' }}">Yearly</button>
                    </div>
                @endif

                <div class="sub-plans">
                    @foreach ($plans as $plan)
                        @php($quote = $plan_quotes[$plan->id][$activePeriod] ?? $plan_quotes[$plan->id]['monthly'])
                        <label class="sub-plan {{ $selectedId === $plan->id ? 'selected' : '' }}" data-plan="{{ $plan->id }}">
                            @can('subscription.manage')
                                <input type="radio" name="plan_id" value="{{ $plan->id }}" form="pay-form" @checked($selectedId === $plan->id)>
                            @endcan
                            <i class="bi bi-check-circle-fill sub-plan-check"></i>
                            <div class="sub-plan-name">
                                <span data-name>{{ $plan->name }}</span>
                                @if ($plan->is_featured)
                                    <span class="sub-plan-badge">Most popular</span>
                                @endif
                            </div>
                            <div class="sub-plan-price">&#8377;<span data-price>{{ number_format($quote['base']) }}</span></div>
                            <div class="sub-plan-per">per <span data-per>{{ $quote['period'] === 'yearly' ? 'year' : 'month' }}</span> + {{ $gst_percent }}% GST</div>
                            <div class="sub-plan-note" data-note>
                                @if ($quote['period'] === 'yearly' && $quote['saving'] > 0)
                                    Save &#8377;{{ number_format($quote['saving']) }} a year
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>

                @error('plan_id')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
                @error('period')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-card" style="margin-top:20px">
                <div class="sub-step"><span class="sub-step-num">2</span> Pay the amount shown</div>

                @if (! $instructions['upi']['enabled'] && ! $instructions['bank']['enabled'])
                    <p style="color:#94A19D">Payment details are not available yet. Please contact support.</p>
                @endif

                <div class="sub-pay-grid">
                    @if ($instructions['upi']['enabled'])
                        <div class="sub-pay-box">
                            <div class="sub-pay-box-title">UPI</div>
                            @if ($instructions['upi']['id'])
                                <div class="sfp-mono">{{ $instructions['upi']['id'] }}</div>
                            @endif
                            @if ($qr_url)
                                <img src="{{ $qr_url }}" alt="UPI QR code" style="max-width:180px;margin-top:8px;border-radius:8px">
                            @endif
                        </div>
                    @endif

                    @if ($instructions['bank']['enabled'])
                        <div class="sub-pay-box">
                            <div class="sub-pay-box-title">Bank transfer (NEFT / IMPS / RTGS)</div>
                            <div>Account holder: {{ $instructions['bank']['holder'] }}</div>
                            <div>Account number: <span class="sfp-mono">{{ $instructions['bank']['account_number'] }}</span></div>
                            <div>IFSC: <span class="sfp-mono">{{ $instructions['bank']['ifsc'] }}</span></div>
                            <div>Bank: {{ $instructions['bank']['bank_name'] }}{{ $instructions['bank']['branch'] ? ', '.$instructions['bank']['branch'] : '' }}</div>
                            @if ($instructions['bank']['account_type'])
                                <div>Account type: {{ $instructions['bank']['account_type'] }}</div>
                            @endif
                        </div>
                    @endif
                </div>

                @if ($instructions['note'])
                    <p style="margin:14px 0 0;color:#66736F;font-size:13.5px">{{ $instructions['note'] }}</p>
                @endif

                <p style="margin:14px 0 0;font-size:13.5px">Your Salon ID: <span class="sfp-mono">{{ $tenant->slug }}</span></p>
            </div>

            @can('subscription.manage')
                <div class="sfp-card" style="margin-top:20px" id="pay">
                    <div class="sub-step"><span class="sub-step-num">3</span> Enter your transaction details</div>

                    <form id="pay-form" action="{{ $tenantUrl->route('subscription.paymentRequests.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="period" id="period-input" value="{{ $summaryQuote['period'] ?? 'monthly' }}">

                        <div class="sub-form-grid">
                            <div class="sfp-field">
                                <label class="sfp-label">Payment mode *</label>
                                <select name="mode" class="sfp-select">
                                    @foreach (['upi' => 'UPI', 'neft' => 'NEFT', 'imps' => 'IMPS', 'rtgs' => 'RTGS'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('mode') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('mode')
                                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sfp-field">
                                <label class="sfp-label">Paid on *</label>
                                <input type="date" name="paid_on" value="{{ old('paid_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="sfp-input">
                                @error('paid_on')
                                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="sfp-field">
                            <label class="sfp-label">UTR / transaction reference number *</label>
                            <input type="text" name="utr" value="{{ old('utr') }}" maxlength="60" class="sfp-input">
                            @error('utr')
                                <span class="sfp-invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="sfp-field">
                            <label class="sfp-label">Receipt or screenshot (optional, JPG / PNG / PDF, max 4 MB)</label>
                            <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf" class="sfp-input">
                            @error('receipt')
                                <span class="sfp-invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </form>
                </div>
            @endcan
        </div>

        <aside class="sub-aside">
            <div class="sfp-card">
                <h2 class="sfp-card-title">Order summary</h2>

                @if ($summaryQuote)
                    <div class="sub-summary-row"><span>Plan</span><strong id="sum-plan">{{ $selectedName }}</strong></div>
                    <div class="sub-summary-row"><span>Billing</span><strong id="sum-period">{{ $summaryQuote['period'] === 'yearly' ? 'Yearly (12 months)' : 'Monthly (1 month)' }}</strong></div>
                    <div class="sub-summary-row"><span>Amount</span><span id="sum-base">&#8377;{{ number_format($summaryQuote['base'], 2) }}</span></div>
                    <div class="sub-summary-row"><span>GST ({{ $gst_percent }}%)</span><span id="sum-gst">&#8377;{{ number_format($summaryQuote['gst'], 2) }}</span></div>
                    <div class="sub-summary-row sub-summary-total"><span>Total payable</span><strong id="sum-total">&#8377;{{ number_format($summaryQuote['total'], 2) }}</strong></div>
                @else
                    <p style="color:#94A19D">No plans are available right now.</p>
                @endif

                @can('subscription.manage')
                    <div class="sub-summary-hint">Pay exactly this amount, then submit your transaction details.</div>
                    <button type="submit" form="pay-form" class="sfp-btn-primary sub-submit">Submit payment</button>
                @endcan
            </div>
        </aside>
    </div>

    <h2 class="sfp-card-title" style="margin-top:28px">Payment submissions</h2>
    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:1fr 1fr 1fr 1.2fr 1fr 2fr">
            <span>Submitted</span>
            <span>Amount</span>
            <span>Mode</span>
            <span>Reference</span>
            <span>Status</span>
            <span>Details</span>
        </div>
        @forelse ($requests as $paymentRequest)
            <div class="sfp-table-row" style="grid-template-columns:1fr 1fr 1fr 1.2fr 1fr 2fr">
                <span style="font-size:13.5px">{{ $paymentRequest->created_at->format('d M Y') }}</span>
                <span style="font-size:13.5px">&#8377;{{ number_format($paymentRequest->amount, 2) }}<br><small class="text-muted">{{ $paymentRequest->months }} {{ $paymentRequest->months === 1 ? 'month' : 'months' }}{{ $paymentRequest->months === 12 ? ' / yearly' : '' }}</small></span>
                <span style="font-size:13.5px">{{ strtoupper($paymentRequest->mode) }}</span>
                <span class="sfp-mono" style="font-size:13px">{{ $paymentRequest->utr }}</span>
                <span>
                    @if ($paymentRequest->status === 'approved')
                        <span class="sfp-pill sfp-pill-green">Approved</span>
                    @elseif ($paymentRequest->status === 'rejected')
                        <span class="sfp-pill sfp-pill-red">Rejected</span>
                    @else
                        <span class="sfp-pill sfp-pill-amber">Pending</span>
                    @endif
                </span>
                <span style="font-size:13px">
                    @if ($paymentRequest->status === 'rejected' && $paymentRequest->reject_reason)
                        {{ $paymentRequest->reject_reason }}
                    @endif
                    @if ($paymentRequest->receipt_path)
                        <a href="{{ $tenantUrl->route('subscription.receipts.show', ['paymentRequestId' => $paymentRequest->id]) }}" style="color:#9F005D" target="_blank">Receipt</a>
                    @endif
                </span>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns:1fr">
                <span style="color:#94A19D;font-size:13.5px">No payments submitted yet.</span>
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
        @forelse ($payments as $payment)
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

@section('scripts')
    <script>
        (function () {
            var root = document.getElementById('sub-root');

            if (!root) {
                return;
            }

            var quotes = JSON.parse(root.dataset.quotes);
            var periodInput = document.getElementById('period-input');
            var toggles = root.querySelectorAll('.sub-toggle button');
            var cards = root.querySelectorAll('.sub-plan');
            var period = @json($activePeriod);
            var selected = @json($selectedId ? (string) $selectedId : '');

            function money(value, decimals) {
                return Number(value).toLocaleString('en-IN', {minimumFractionDigits: decimals, maximumFractionDigits: decimals});
            }

            function quoteFor(planId) {
                var plan = quotes[planId];

                if (!plan) {
                    return null;
                }

                return plan[period] || plan.monthly;
            }

            function setText(id, text) {
                var el = document.getElementById(id);

                if (el) {
                    el.textContent = text;
                }
            }

            function render() {
                toggles.forEach(function (button) {
                    button.classList.toggle('active', button.dataset.period === period);
                });

                cards.forEach(function (card) {
                    var quote = quoteFor(card.dataset.plan);

                    card.classList.toggle('selected', card.dataset.plan === selected);
                    card.querySelector('[data-price]').textContent = money(quote.base, 0);
                    card.querySelector('[data-per]').textContent = quote.period === 'yearly' ? 'year' : 'month';
                    card.querySelector('[data-note]').textContent = quote.period === 'yearly' && quote.saving > 0
                        ? 'Save ₹' + money(quote.saving, 0) + ' a year'
                        : '';
                });

                var current = quoteFor(selected);

                if (!current) {
                    return;
                }

                var card = root.querySelector('.sub-plan[data-plan="' + selected + '"]');

                setText('sum-plan', card.querySelector('[data-name]').textContent.trim());
                setText('sum-period', current.period === 'yearly' ? 'Yearly (12 months)' : 'Monthly (1 month)');
                setText('sum-base', '₹' + money(current.base, 2));
                setText('sum-gst', '₹' + money(current.gst, 2));
                setText('sum-total', '₹' + money(current.total, 2));

                if (periodInput) {
                    periodInput.value = current.period;
                }
            }

            toggles.forEach(function (button) {
                button.addEventListener('click', function () {
                    period = button.dataset.period;
                    render();
                });
            });

            cards.forEach(function (card) {
                card.addEventListener('click', function () {
                    selected = card.dataset.plan;
                    render();
                });
            });

            render();
        })();
    </script>
@endsection
