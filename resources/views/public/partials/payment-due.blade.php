<div style="text-align:left;margin:22px 0;padding:18px;border-radius:14px;border:1px solid var(--brand-line)">
    @if($due['quote'] !== null)
        @if($due['quote']['months'] === 12)
            <div style="font-size:.85rem;color:var(--brand-muted)">Amount due for 12 months ({{ $due['tenant']->plan?->name }})</div>
            <div style="font-size:1.6rem;font-weight:700;color:var(--brand-magenta)">&#8377;{{ number_format($due['quote']['amount']) }} <small style="font-size:.9rem;font-weight:400;color:var(--brand-muted)">for 12 months, + {{ $due['gst_percent'] }}% GST</small></div>
        @else
            <div style="font-size:.85rem;color:var(--brand-muted)">Amount due for the first month ({{ $due['tenant']->plan?->name }})</div>
            <div style="font-size:1.6rem;font-weight:700;color:var(--brand-magenta)">&#8377;{{ number_format($due['quote']['amount']) }} <small style="font-size:.9rem;font-weight:400;color:var(--brand-muted)">for the first month, + {{ $due['gst_percent'] }}% GST</small></div>
        @endif
    @endif

    <p style="margin:16px 0 0;font-size:.9rem;color:var(--brand-muted)">Log in to pay securely online with UPI, cards or net banking. Your plan activates as soon as the payment is confirmed.</p>
</div>
