@extends('public.legal.page')

@section('title', 'Privacy Policy')
@section('updated', '2 January 2027')
@section('description', 'How Trava Salon collects, uses and protects personal data.')

@section('legal')
    <p>This Privacy Policy explains how Travansoft Solutions ("Travansoft", "we", "us") collects and uses personal data through Trava Salon (the "Service") and this website. We handle personal data in line with applicable Indian law, including the Digital Personal Data Protection Act, 2023, as it applies to us.</p>

    <h2>1. Two kinds of data</h2>
    <ul>
        <li><strong>Account and billing data</strong> about the salon owner and users (we decide how this is used).</li>
        <li><strong>Salon Data</strong>: information a salon records about its own clients, staff, appointments, bills and stock. For this, the salon decides what is collected and why; we process it on the salon's behalf to provide the Service.</li>
    </ul>

    <h2>2. Information we collect</h2>
    <ul>
        <li><strong>Registration:</strong> salon and owner name, email address, phone number, salon address and chosen plan.</li>
        <li><strong>Users:</strong> staff names, usernames, roles and hashed passwords (we never store passwords in readable form).</li>
        <li><strong>Salon Data:</strong> client names and contact details, appointments, bills, payments, staff records, inventory and similar information entered by the salon.</li>
        <li><strong>Payments:</strong> order references, amounts, status and gateway transaction identifiers. Card, UPI and bank details are entered on the payment gateway's page and are not stored by us.</li>
        <li><strong>Technical data:</strong> IP address, browser type, device information, session cookies and logs used for security and troubleshooting.</li>
        <li><strong>Communications:</strong> messages you send to support.</li>
        <li><strong>Website visits (only if you accept):</strong> pages viewed, clicks, device and browser type, approximate location and the link that brought you, collected on our public website through Google Analytics and Microsoft Clarity. Clarity also records how a page is used, such as scrolling and clicks; the registration form is hidden from these recordings.</li>
        <li><strong>Campaign source:</strong> if you arrive through a campaign link, we record its campaign labels with your salon account when you register.</li>
        <li><strong>Campaign link counts:</strong> we count how many times each campaign link is opened, as a total only, without cookies and without any detail about the visitor.</li>
    </ul>

    <h2>3. How we use information</h2>
    <ul>
        <li>to create and run your account and provide the Service;</li>
        <li>to take payments, issue invoices and keep billing records;</li>
        <li>to send service messages such as verification, receipts, expiry and security notices;</li>
        <li>to provide support, and to maintain, secure and improve the Service;</li>
        <li>to prevent fraud and misuse, and to meet legal obligations.</li>
    </ul>
    <p>We do not sell personal data, and we do not use Salon Data for advertising.</p>

    <h2>4. Who we share it with</h2>
    <p>We share data only with providers who help us run the Service, under appropriate confidentiality and security obligations: payment gateways (such as Paytm), email delivery providers, and hosting and infrastructure providers. We may also disclose data where required by law or to protect rights, safety and security. If our business is transferred, data may transfer to the new owner under the same protections.</p>

    <p>If you accept analytics on our website, Google and Microsoft receive the website visit data described above and handle it under their own privacy policies. We do not send them names, phone numbers, email addresses or salon data.</p>

    <h2>5. Cookies</h2>
    <p>We use essential cookies to keep you signed in and to secure your session. On our public website, we also use Google Analytics and Microsoft Clarity cookies to understand how visitors use it. These load only if you choose <strong>Accept</strong> on the cookie banner, and are not used inside the salon or admin panels. We remember your choice in your browser; to change it, clear this site's data in your browser settings. We do not use advertising cookies.</p>

    <h2>6. Security</h2>
    <p>We use reasonable safeguards including access controls, separation of each salon's data, encrypted connections and hashed passwords. No system is completely secure, and you must keep your own credentials safe. If we become aware of a breach affecting your data, we will notify you as the law requires.</p>

    <h2>7. Retention</h2>
    <p>We keep Salon Data while your subscription or trial is active. After expiry, data stays available in read-only mode for 30 days and is then deleted or anonymised unless you renew. Billing and transaction records may be retained for longer where tax, accounting or other laws require.</p>

    <h2>8. Your rights</h2>
    <p>Subject to law, you may ask us to access, correct, export or delete your personal data, and to withdraw consent. If you are a client of a salon, please contact that salon first, as it controls your information. To make a request to us, email <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a>; we may need to verify your identity and will respond within a reasonable time.</p>

    <h2>9. Children</h2>
    <p>The Service is intended for businesses and is not directed to children. Salons are responsible for obtaining any required parental consent before recording a child's personal data.</p>

    <h2>10. Changes</h2>
    <p>We may update this policy and will publish the new version here with a revised "last updated" date.</p>

    <h2>11. Grievances and contact</h2>
    <p>For privacy questions or complaints, contact Travansoft Solutions, Sankar Lane, Sasthamangalam, Thiruvananthapuram, Kerala 695010, India, at <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a>. See also our <a href="{{ route('terms') }}">Terms &amp; Conditions</a>.</p>
@endsection
