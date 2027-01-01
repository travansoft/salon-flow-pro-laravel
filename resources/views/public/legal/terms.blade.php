@extends('public.legal.page')

@section('title', 'Terms & Conditions')
@section('description', 'The terms that apply when you use Trava Salon.')

@section('legal')
    <p>These Terms &amp; Conditions ("Terms") govern your use of Trava Salon (the "Service"), provided by Travansoft Solutions, Sankar Lane, Sasthamangalam, Thiruvananthapuram, Kerala 695010, India ("Travansoft", "we", "us"). By registering a salon or using the Service you agree to these Terms on behalf of yourself and the business you represent ("you", "the salon").</p>

    <h2>1. The Service</h2>
    <p>Trava Salon is a subscription software service for salon management, including appointments, billing, clients, staff, inventory and reports. Features depend on the plan you choose.</p>

    <h2>2. Accounts</h2>
    <ul>
        <li>You must give accurate registration details and keep them up to date.</li>
        <li>You are responsible for all activity under your salon's account, including users you create. Keep usernames and passwords confidential and tell us promptly of any unauthorised use.</li>
        <li>You must have authority to bind the business you register.</li>
    </ul>

    <h2>3. Free trial</h2>
    <p>Where offered, a free trial lets you evaluate the Service for a limited period. One trial is available per business. Creating multiple accounts to obtain repeated trials is not permitted, and we may suspend such accounts. When the trial ends, you need a paid plan to keep making changes; your data stays available in read-only mode as described in section 8.</p>

    <h2>4. Plans, fees and taxes</h2>
    <ul>
        <li>Fees are shown on the <a href="{{ route('pricing') }}">pricing page</a> in Indian rupees and are exclusive of GST, which is added at the applicable rate and shown at checkout.</li>
        <li>Subscriptions are bought for a fixed period (monthly or yearly) and paid in advance through our online payment gateway.</li>
        <li>Subscriptions do not renew automatically and we do not charge you without a payment you initiate. To continue after a period ends, you renew from the Subscription page.</li>
        <li>We may change prices or plan features. Changes apply from your next purchase and do not affect a period you have already paid for.</li>
        <li>Fees are non-refundable except as set out in our <a href="{{ route('refundPolicy') }}">Cancellation &amp; Refund Policy</a>.</li>
    </ul>

    <h2>5. Acceptable use</h2>
    <p>You agree not to:</p>
    <ul>
        <li>use the Service for anything unlawful, fraudulent or misleading;</li>
        <li>attempt to access other salons' data, probe or disrupt the Service, or bypass security, plan limits or usage controls;</li>
        <li>copy, resell, sublicense, reverse engineer or build a competing product from the Service;</li>
        <li>upload malicious code, or send spam or unlawful communications through the Service;</li>
        <li>use automated means (scraping, bots) except through interfaces we provide.</li>
    </ul>

    <h2>6. Your data</h2>
    <p>You own the data you enter ("Salon Data"). You give us permission to host, process and back it up solely to provide and support the Service. You are responsible for the lawfulness of Salon Data, including having consent to hold and contact your clients. How we handle personal data is described in our <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>

    <h2>7. Availability and support</h2>
    <p>We aim for reliable service but do not guarantee uninterrupted or error-free operation. We may carry out maintenance and updates. Support is provided by email at <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a> during business days.</p>

    <h2>8. Expiry, suspension and termination</h2>
    <ul>
        <li><strong>Expiry.</strong> When a paid period or trial ends without renewal, the salon moves to read-only access. You can view and export data but not make changes until you renew.</li>
        <li><strong>Retention.</strong> Salon Data is retained for 30 days after expiry. If the subscription is not renewed in that time, the data is deleted or anonymised. You may ask for an export before then.</li>
        <li><strong>By you.</strong> You may stop using the Service at any time by not renewing, or ask us in writing to close your account.</li>
        <li><strong>By us.</strong> We may suspend or terminate access immediately if you materially breach these Terms, misuse the Service, or fail to pay, or if required by law. Fees already paid are not refunded in that case.</li>
    </ul>

    <h2>9. Intellectual property</h2>
    <p>The Service, its software, design and trademarks belong to Travansoft and its licensors. We grant you a limited, non-exclusive, non-transferable right to use the Service during an active subscription or trial. No other rights are granted.</p>

    <h2>10. Disclaimer of warranties</h2>
    <p>The Service is provided "as is" and "as available". To the extent permitted by law, we disclaim all warranties, express or implied, including merchantability, fitness for a particular purpose and non-infringement. See also our <a href="{{ route('disclaimer') }}">Disclaimer</a>.</p>

    <h2>11. Limitation of liability</h2>
    <p>To the extent permitted by law, Travansoft is not liable for indirect, incidental, special or consequential losses, or for loss of profit, revenue, goodwill or data. Our total liability for any claim arising from the Service is limited to the fees you paid for the Service in the 3 months before the event giving rise to the claim. Nothing in these Terms excludes liability that cannot be excluded by law.</p>

    <h2>12. Indemnity</h2>
    <p>You agree to indemnify Travansoft against claims, losses and reasonable costs arising from your breach of these Terms, your unlawful use of the Service, or Salon Data that infringes the rights of others.</p>

    <h2>13. Changes to these Terms</h2>
    <p>We may update these Terms. The updated version is published on this page with a new "last updated" date. Continued use of the Service after a change means you accept it. For material changes we will make reasonable efforts to notify account owners by email.</p>

    <h2>14. Governing law and jurisdiction</h2>
    <p>These Terms are governed by the laws of India. The courts at Thiruvananthapuram, Kerala have exclusive jurisdiction over any dispute arising from them, subject to applicable law.</p>

    <h2>15. Contact</h2>
    <p>Travansoft Solutions, Sankar Lane, Sasthamangalam, Thiruvananthapuram, Kerala 695010, India. Email: <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a>. Phone: <a href="{{ $site->supportPhoneLink() }}">{{ $site->supportPhone() }}</a>.</p>
@endsection
