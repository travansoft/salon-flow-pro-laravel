@extends('public.legal.page')

@section('title', 'Disclaimer')
@section('description', 'Limits of the information and service provided by Trava Salon.')

@section('legal')
    <p>Trava Salon (the "Service") is a software product of Travansoft Solutions ("Travansoft", "we", "us"). By using this website or the Service you accept this Disclaimer.</p>

    <h2>General information only</h2>
    <p>Content on this website, including feature descriptions, screenshots, examples and pricing, is provided for general information and may change without notice. It is not professional, legal, tax or accounting advice.</p>

    <h2>Service provided "as is"</h2>
    <p>We work to keep the Service reliable, but we do not guarantee that it will be uninterrupted, error-free or free of data loss. Features are provided "as is" and "as available", without warranties of any kind, to the extent permitted by law. Scheduled maintenance, third-party outages and events beyond our control may affect availability.</p>

    <h2>Billing, GST and reports</h2>
    <p>Bills, GST calculations, incentive figures and reports are generated from the information your salon enters. Your salon is responsible for checking that this information, the applicable tax rates and the resulting invoices are correct and comply with the law. Travansoft is not responsible for tax filings or business decisions made using the Service.</p>

    <h2>Your clients' data and messages</h2>
    <p>Each salon is responsible for the personal data of its own clients, for obtaining any consent needed to contact them (including reminders and promotional messages), and for the content it records in the Service.</p>

    <h2>Payments</h2>
    <p>Online subscription payments are processed by third-party payment gateways such as Paytm. Travansoft does not store card, UPI or bank credentials. Gateway availability, processing times and charges are controlled by the gateway and your bank.</p>

    <h2>Third-party links and services</h2>
    <p>This website may link to third-party sites, and the Service may rely on third-party providers (for example payment, email and hosting providers). We are not responsible for their content, availability or practices.</p>

    <h2>Limitation of liability</h2>
    <p>To the extent permitted by law, Travansoft is not liable for indirect, incidental, special or consequential losses, including loss of profit, revenue, goodwill or data. Our total liability is limited as set out in our <a href="{{ route('terms') }}">Terms &amp; Conditions</a>.</p>

    <h2>Contact</h2>
    <p>Questions about this Disclaimer: <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a>.</p>
@endsection
