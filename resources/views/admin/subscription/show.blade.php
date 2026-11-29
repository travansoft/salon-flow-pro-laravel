@extends('layouts.admin')

@section('title', 'Subscription')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Subscription</h1>
            <p class="sfp-page-subtitle">Your plan, validity and payments.</p>
        </div>
    </div>

    <div class="sfp-card">
        <h2 class="sfp-card-title">Current plan</h2>

        <div class="sfp-field">
            <label class="sfp-label">Plan</label>
            <div>{{ $summary['plan']['name'] ?? 'No plan assigned' }}</div>
        </div>

        <div class="sfp-field">
            <label class="sfp-label">Status</label>
            <div>
                @if ($summary['locked'])
                    <span class="sfp-pill sfp-pill-red">Expired</span>
                @else
                    <span class="sfp-pill sfp-pill-green">{{ $tenant->subscription_status->label() }}</span>
                @endif
            </div>
        </div>

        <div class="sfp-field">
            <label class="sfp-label">Valid until</label>
            <div>
                @if ($valid_until)
                    {{ $valid_until->format('d M Y') }}
                    @if ($summary['days_left'] !== null && ! $summary['locked'])
                        ({{ $summary['days_left'] }} {{ $summary['days_left'] === 1 ? 'day' : 'days' }} left)
                    @endif
                @else
                    No expiry
                @endif
            </div>
        </div>

        @if ($monthly_price !== null)
            <div class="sfp-field">
                <label class="sfp-label">Amount due for renewal</label>
                <div>
                    @foreach ($renewal_options as $option)
                        <div>{{ $option['months'] }} {{ $option['months'] === 1 ? 'month' : 'months' }}: <strong>&#8377;{{ number_format($option['amount'], 2) }}</strong></div>
                    @endforeach
                    <div style="color:#94A19D;font-size:13px;margin-top:4px">+{{ $gst_percent }}% GST. Pay the amount shown plus GST, then submit the details below.</div>
                </div>
            </div>
        @endif
    </div>

    <div class="sfp-card" style="margin-top:20px" id="choose-plan">
        <h2 class="sfp-card-title">Choose plan</h2>

        <div class="row g-3">
            @foreach($plans as $plan)
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100 {{ $selected_plan?->id === $plan->id ? 'border-primary' : '' }}">
                        <div class="fw-semibold">{{ $plan->name }}</div>
                        <div class="fs-5">&#8377;{{ number_format($plan_prices[$plan->id] ?? $plan->price_monthly) }} <small class="text-muted">/ month + {{ $gst_percent }}% GST</small></div>
                        @can('subscription.manage')
                            <a href="{{ $tenantUrl->route('subscription.show') }}?plan={{ $plan->slug }}#pay" class="btn btn-sm {{ $selected_plan?->id === $plan->id ? 'btn-primary' : 'btn-outline-primary' }} mt-2">{{ $selected_plan?->id === $plan->id ? 'Selected' : 'Select' }}</a>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>

        @if($selected_plan && $monthly_price !== null)
            <div class="mt-3">
                <strong>Amount due for {{ $selected_plan->name }}:</strong>
                @foreach($renewal_options as $option)
                    <div>{{ $option['months'] }} {{ $option['months'] === 1 ? 'month' : 'months' }}: <strong>&#8377;{{ number_format($option['amount'], 2) }}</strong> <span class="text-muted">+ {{ $gst_percent }}% GST</span></div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <h2 class="sfp-card-title">How to pay</h2>

        <ol style="padding-left:20px">
            <li>Pay by UPI or NEFT to the details below.</li>
            <li>Enter the UTR and upload your receipt in the form further down.</li>
            <li>We verify the payment and activate your account.</li>
        </ol>

        @if (! $instructions['upi']['enabled'] && ! $instructions['bank']['enabled'])
            <p style="color:#94A19D">Payment details are not available yet. Please contact support.</p>
        @endif

        @if ($instructions['upi']['enabled'])
            <div class="sfp-field">
                <label class="sfp-label">UPI</label>
                @if ($instructions['upi']['id'])
                    <div class="sfp-mono">{{ $instructions['upi']['id'] }}</div>
                @endif
                @if ($qr_url)
                    <img src="{{ $qr_url }}" alt="UPI QR code" style="max-width:200px;margin-top:10px;border-radius:8px">
                @endif
            </div>
        @endif

        @if ($instructions['bank']['enabled'])
            <div class="sfp-field">
                <label class="sfp-label">Bank transfer (NEFT / IMPS / RTGS)</label>
                <div>Account holder: {{ $instructions['bank']['holder'] }}</div>
                <div>Account number: <span class="sfp-mono">{{ $instructions['bank']['account_number'] }}</span></div>
                <div>IFSC: <span class="sfp-mono">{{ $instructions['bank']['ifsc'] }}</span></div>
                <div>Bank: {{ $instructions['bank']['bank_name'] }}{{ $instructions['bank']['branch'] ? ', '.$instructions['bank']['branch'] : '' }}</div>
                @if ($instructions['bank']['account_type'])
                    <div>Account type: {{ $instructions['bank']['account_type'] }}</div>
                @endif
            </div>
        @endif

        @if ($instructions['note'])
            <div class="sfp-field">
                <label class="sfp-label">Note</label>
                <div>{{ $instructions['note'] }}</div>
            </div>
        @endif

        <div class="sfp-field">
            <label class="sfp-label">Your Salon ID</label>
            <div class="sfp-mono">{{ $tenant->slug }}</div>
        </div>
    </div>

    @can('subscription.manage')
        <div class="sfp-card" style="margin-top:20px" id="pay">
            <h2 class="sfp-card-title">I have paid</h2>

            <form action="{{ $tenantUrl->route('subscription.paymentRequests.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                @if($selected_plan)
                    <input type="hidden" name="plan_id" value="{{ old('plan_id', $selected_plan->id) }}">
                    <p>Plan: <strong>{{ $selected_plan->name }}</strong></p>
                @endif

                <div class="sfp-field">
                    <label class="sfp-label">Amount paid (&#8377;) *</label>
                    <input type="number" step="0.01" min="1" id="amount-paid" data-monthly="{{ $monthly_price }}" name="amount" value="{{ old('amount', $renewal_options[0]['amount'] ?? '') }}" class="sfp-input">
                    @error('amount')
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
                    <label class="sfp-label">UTR / reference number *</label>
                    <input type="text" name="utr" value="{{ old('utr') }}" maxlength="60" class="sfp-input">
                    @error('utr')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Months paid for *</label>
                    <input type="number" min="1" max="12" id="months-paid" name="months" value="{{ old('months', 1) }}" class="sfp-input">
                    @error('months')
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

                <div class="sfp-form-actions">
                    <button type="submit" class="sfp-btn-primary">Submit payment</button>
                </div>
            </form>
        </div>
    @endcan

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
                <span style="font-size:13.5px">&#8377;{{ number_format($paymentRequest->amount, 2) }}</span>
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
            var months = document.getElementById('months-paid');
            var amount = document.getElementById('amount-paid');

            if (!months || !amount || !amount.dataset.monthly) {
                return;
            }

            months.addEventListener('input', function () {
                var count = parseInt(months.value, 10);

                if (count >= 1 && count <= 12) {
                    amount.value = (parseFloat(amount.dataset.monthly) * count).toFixed(2);
                }
            });
        })();
    </script>
@endsection
