<p>Hello,</p>

<p>We could not confirm your payment of &#8377;{{ $paymentRequest->amount }} (reference {{ $paymentRequest->utr }}) for {{ $paymentRequest->tenant->name }}.</p>

<p>Reason: {{ $paymentRequest->reject_reason }}</p>

<p>Please check the details and submit the payment again from the Subscription page, or reply to this email for help.</p>

<p>Trava Salon</p>
