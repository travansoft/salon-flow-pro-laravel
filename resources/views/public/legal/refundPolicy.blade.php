@extends('public.legal.page')

@section('title', 'Cancellation & Refund Policy')
@section('description', 'How to cancel a Trava Salon subscription and when a payment is refunded.')

@section('legal')
    <p>This policy applies to subscriptions to Trava Salon bought from Travansoft Solutions ("Travansoft", "we", "us").</p>

    <h2>1. Free trial</h2>
    <p>The free trial lets you evaluate the Service before you pay. No payment is taken to start a trial.</p>

    <h2>2. How subscriptions work</h2>
    <ul>
        <li>You buy a subscription for a fixed period (monthly or yearly) and pay in advance online.</li>
        <li>Subscriptions do <strong>not</strong> renew automatically, and we never charge you without a payment you start. There is nothing to cancel to avoid future charges.</li>
        <li>To continue after the period ends, renew from the Subscription page.</li>
    </ul>

    <h2>3. Cancellation</h2>
    <p>You can stop using the Service at any time by not renewing. Your salon keeps full access until the end of the period you have paid for. After that, the account becomes read-only for 30 days, and data is then deleted or anonymised as described in our <a href="{{ route('privacy') }}">Privacy Policy</a>. To close your account earlier, email <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a> from the registered owner email address.</p>

    <h2>4. Refunds</h2>
    <p>Subscription fees are non-refundable once paid, including for unused time in a period, downgrades, or closing your account early.</p>
    <p>We will refund in these cases:</p>
    <ul>
        <li><strong>Duplicate or excess charge:</strong> you were charged more than once, or more than the amount shown at checkout, for the same purchase.</li>
        <li><strong>Payment taken but subscription not activated:</strong> the payment was debited but your validity was not extended, and we cannot resolve it by activating the subscription.</li>
    </ul>

    <h2>5. How to request a refund</h2>
    <ul>
        <li>Email <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a> within 7 days of the payment from the registered owner email address.</li>
        <li>Include your salon name, the order number shown under Subscription &rarr; Online transactions, the amount and the payment date.</li>
        <li>We will verify the payment with our payment gateway and reply with the outcome.</li>
    </ul>

    <h2>6. Refund timing and method</h2>
    <p>Approved refunds are returned to the original payment method through our payment gateway. After approval, refunds usually reach your account within 5 to 7 working days, depending on your bank or payment provider. Gateway fees on a refunded payment are not payable by you in the cases listed above.</p>

    <h2>7. Failed payments</h2>
    <p>If a payment fails and the amount was debited, the payment gateway or your bank normally reverses it automatically within 5 to 7 working days. If it does not, contact us with the order number and we will help you trace it.</p>

    <h2>8. Suspension for misuse</h2>
    <p>If we suspend or terminate an account for breach of our <a href="{{ route('terms') }}">Terms &amp; Conditions</a>, fees already paid are not refunded.</p>

    <h2>9. Contact</h2>
    <p>Travansoft Solutions, Sankar Lane, Sasthamangalam, Thiruvananthapuram, Kerala 695010, India. Email: <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a>. Phone: <a href="{{ $site->supportPhoneLink() }}">{{ $site->supportPhone() }}</a>.</p>
@endsection
