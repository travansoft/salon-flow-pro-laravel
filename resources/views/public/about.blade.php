@extends('layouts.public')

@section('title', 'About Trava Salon')

@section('styles')
    .about-hero {
        padding: 40px 0 8px;
    }

    .about-eyebrow {
        color: var(--brand-magenta);
        text-transform: uppercase;
        letter-spacing: .12em;
        font-size: .8rem;
        font-weight: 500;
    }

    .about-hero h1 {
        font-size: clamp(2rem, 5vw, 3rem);
        line-height: 1.1;
        letter-spacing: -.02em;
        margin: 12px 0 16px;
        font-weight: 600;
        max-width: 20ch;
    }

    .about-lede {
        font-size: 1.12rem;
        color: var(--brand-muted);
        max-width: 60ch;
        margin: 0;
    }

    .about-section {
        padding: 32px 0 8px;
    }

    .about-section h2 {
        font-size: 1.5rem;
        margin: 0 0 14px;
        letter-spacing: -.01em;
    }

    .about-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
    }

    .about-card {
        background: #fff;
        border: 1px solid var(--brand-line);
        border-radius: 16px;
        padding: 20px;
    }

    .about-card h3 {
        margin: 0 0 6px;
        font-size: 1.05rem;
        color: var(--brand-magenta);
    }

    .about-card p {
        margin: 0;
        color: var(--brand-muted);
        font-size: .95rem;
    }

    .about-kpis {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-top: 20px;
    }

    .about-kpi {
        background: #fff;
        border-radius: 16px;
        border: 1px solid var(--brand-line);
        padding: 18px;
        text-align: center;
    }

    .about-kpi strong {
        display: block;
        font-size: 1.9rem;
        color: var(--brand-magenta);
        line-height: 1.1;
    }

    .about-kpi span {
        font-size: .85rem;
        color: var(--brand-muted);
    }

    .about-company {
        display: grid;
        grid-template-columns: 1.2fr 1fr;
        gap: 24px;
        align-items: start;
    }

    .about-company img {
        height: 40px;
        width: auto;
        margin-bottom: 14px;
        display: block;
    }

    .about-company p {
        margin: 0 0 12px;
    }

    .about-company a {
        color: var(--brand-magenta);
    }

    @media (max-width: 800px) {
        .about-grid,
        .about-kpis {
            grid-template-columns: 1fr 1fr;
        }

        .about-company {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 520px) {
        .about-grid {
            grid-template-columns: 1fr;
        }
    }
@endsection

@section('nav')
    <a href="{{ route('landing') }}#pricing">Pricing</a>
    <a href="{{ route('about') }}">About</a>
    <a href="{{ route('landing') }}#signup">Start free trial</a>
@endsection

@section('content')
    <div class="about-hero">
        <div class="about-eyebrow">About Trava Salon</div>
        <h1>Run the floor, not the paperwork.</h1>
        <p class="about-lede">Trava Salon is one system for the appointment book, the bill, the stock cupboard and the payroll, built for small and growing salons and bridal studios. It works fully from your phone, so no front-desk computer is needed.</p>
    </div>

    <div class="about-section">
        <h2>What you get</h2>
        <div class="about-grid">
            <div class="about-card"><h3>Billing and GST</h3><p>Fast bills with split payments (cash, card, UPI), GST inclusive or additional, shareable receipts, refunds and drafts.</p></div>
            <div class="about-card"><h3>Appointments and walk-ins</h3><p>Day view, staff availability, reminders, a walk-in queue and quick client records.</p></div>
            <div class="about-card"><h3>Services and staff</h3><p>Service menu with combos, staff profiles, leave, targets, incentive slabs and bonuses.</p></div>
            <div class="about-card"><h3>Inventory</h3><p>Products, purchases, stock counts and adjustments, with low-stock alerts.</p></div>
            <div class="about-card"><h3>Reports and expenses</h3><p>Daily sales, day book with cash and UPI split, GST reports and expense tracking.</p></div>
            <div class="about-card"><h3>Multi-branch and bridal</h3><p>Several branches under one account, role-based access, and bridal engagements with advances.</p></div>
        </div>
    </div>

    <div class="about-section">
        <div class="about-company">
            <div>
                <a href="https://travansoft.com/" target="_blank" rel="noopener" aria-label="TravanSoft"><img src="{{ asset('images/travansoft-logo.png') }}" alt="TravanSoft"></a>
                <h2>Built by TravanSoft</h2>
                <p>Founded in 2017, TravanSoft has built a proven track record of delivering complex, large-scale systems for government bodies, municipal corporations and development authorities across Kerala and India.</p>
                <p>Our multidisciplinary team brings deep expertise across modern web and mobile technologies, IoT, AI and blockchain, prioritising timely delivery, clean documentation and long-term partnerships.</p>
                <p><strong>Inspire · Aspire · Innovate</strong></p>
                <p><a href="https://travansoft.com/" target="_blank" rel="noopener">Visit travansoft.com</a></p>
            </div>
            <div class="about-card">
                <h3>Contact</h3>
                <p style="margin-bottom:10px"><strong>TravanSoft Solutions</strong><br>Sankar Lane, Sasthamangalam<br>Thiruvananthapuram, Kerala 695010, India</p>
                <p><a href="tel:+919495356380" style="color:var(--brand-magenta)">+91 94953 56380</a><br><a href="mailto:support@travansoft.com" style="color:var(--brand-magenta)">support@travansoft.com</a><br><a href="https://travansoft.com/" target="_blank" rel="noopener" style="color:var(--brand-magenta)">www.travansoft.com</a></p>
            </div>
        </div>
        <div class="about-kpis">
            <div class="about-kpi"><strong>100+</strong><span>Projects delivered</span></div>
            <div class="about-kpi"><strong>7+</strong><span>Years of practice</span></div>
            <div class="about-kpi"><strong>8</strong><span>National and state awards</span></div>
            <div class="about-kpi"><strong>20+</strong><span>Government clients</span></div>
        </div>
    </div>
@endsection
