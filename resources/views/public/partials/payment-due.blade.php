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

    <h3 style="margin:16px 0 6px;font-size:1rem">How to pay</h3>

    @if(! $due['instructions']['upi']['enabled'] && ! $due['instructions']['bank']['enabled'])
        <p style="color:var(--brand-muted)">Payment details are not available yet. Please contact support.</p>
    @endif

    @if($due['instructions']['upi']['enabled'])
        <div style="margin-bottom:10px">
            <strong>UPI:</strong> {{ $due['instructions']['upi']['id'] }}
            @if($due['qr_url'])
                <div><img src="{{ $due['qr_url'] }}" alt="UPI QR code" style="max-width:180px;margin-top:8px;border-radius:8px"></div>
            @endif
        </div>
    @endif

    @if($due['instructions']['bank']['enabled'])
        <div style="margin-bottom:10px">
            <strong>Bank transfer:</strong><br>
            Account holder: {{ $due['instructions']['bank']['holder'] }}<br>
            Account number: {{ $due['instructions']['bank']['account_number'] }}<br>
            IFSC: {{ $due['instructions']['bank']['ifsc'] }}<br>
            Bank: {{ $due['instructions']['bank']['bank_name'] }}{{ $due['instructions']['bank']['branch'] ? ', '.$due['instructions']['bank']['branch'] : '' }}
        </div>
    @endif

    @if($due['instructions']['note'])
        <p style="font-size:.9rem;color:var(--brand-muted)">{{ $due['instructions']['note'] }}</p>
    @endif
</div>
