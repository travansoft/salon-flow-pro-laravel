<p>Hello,</p>

<p>We have confirmed your payment of &#8377;{{ $paymentRequest->amount }} (reference {{ $paymentRequest->utr }}) for {{ $paymentRequest->tenant->name }}.</p>

<p>Your subscription has been extended by {{ $paymentRequest->months }} {{ \Illuminate\Support\Str::plural('month', $paymentRequest->months) }}. Thank you.</p>

<p>Trava Salon</p>
