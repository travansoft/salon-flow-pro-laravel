@extends('layouts.public')

@section('title', 'Trava Salon - Salon billing, bookings and stock from your phone')
@section('description', 'Run your salon from your phone: GST billing, appointments, stock, staff and reports in one app.')

@section('styles')
    .hero {
        text-align: center;
        padding: 40px 0 28px;
    }

    .hero h1 {
        font-size: clamp(2.1rem, 5vw, 3.2rem);
        line-height: 1.1;
        letter-spacing: -.02em;
        margin: 0 0 12px;
        font-weight: 600;
    }

    .hero p {
        margin: 0 auto;
        max-width: 38rem;
        color: var(--brand-muted);
        font-size: 1.15rem;
    }

    .rule {
        width: 56px;
        height: 4px;
        border-radius: 4px;
        background: var(--brand-amber);
        margin: 22px auto;
    }

    .hero-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 12px;
        margin-top: 28px;
    }

    .section {
        padding-top: 64px;
    }

    .section-title {
        text-align: center;
        font-size: clamp(1.5rem, 3vw, 2rem);
        margin: 0 0 8px;
        letter-spacing: -.01em;
    }

    .section-lede {
        text-align: center;
        color: var(--brand-muted);
        max-width: 40rem;
        margin: 0 auto 28px;
    }

    .feature-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
    }

    .feature-card h3 {
        margin: 12px 0 6px;
        font-size: 1.1rem;
    }

    .feature-card p {
        margin: 0;
        color: var(--brand-muted);
        font-size: .95rem;
    }

    .feature-card {
        padding: 22px;
    }

    .icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #F6E7EF;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .icon svg {
        width: 24px;
        height: 24px;
        fill: none;
        stroke: var(--brand-magenta);
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .icon .accent {
        stroke: #B7790A;
    }

    .phone-section {
        display: grid;
        grid-template-columns: 1.2fr 1fr;
        gap: 40px;
        align-items: center;
    }

    .phone-section h2 {
        font-size: clamp(1.5rem, 3vw, 2rem);
        margin: 0 0 12px;
    }

    .phone-section p {
        color: var(--brand-muted);
        margin: 0 0 12px;
    }

    .phone-section ul {
        padding-left: 20px;
        margin: 0;
    }

    .phone-section li {
        margin-bottom: 6px;
    }

    .phone-wrap {
        display: flex;
        justify-content: center;
    }

    /* Lazy loading alone fetches these on first paint: Chrome looks far below the screen. */
    #screenshots {
        content-visibility: auto;
        contain-intrinsic-size: auto 1100px;
    }

    .phone-frame {
        display: block;
        width: 100%;
        max-width: 260px;
        margin: 0 auto;
        padding: 0;
        border: 8px solid var(--brand-ink);
        border-radius: 34px;
        background: var(--brand-ink);
        overflow: hidden;
        cursor: zoom-in;
        box-shadow: 0 30px 50px -28px rgba(159, 0, 93, .5);
    }

    .shot-open img {
        display: block;
        width: 100%;
        height: auto;
    }

    .phone-frame img {
        border-radius: 26px;
    }

    .shot-open:focus-visible,
    .shots-track:focus-visible,
    .shots-controls button:focus-visible,
    .shot-close:focus-visible {
        outline: 3px solid var(--brand-amber);
        outline-offset: 3px;
    }

    .shots-track {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 40px 24px;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .shot {
        flex: 0 0 calc((100% - 48px) / 3);
    }

    .shot figure,
    .shot-computer {
        margin: 0;
        text-align: center;
    }

    .shot figcaption,
    .shot-computer figcaption {
        margin: 16px auto 0;
        max-width: 22rem;
        color: var(--brand-muted);
    }

    .shot-label {
        display: table;
        margin: 8px auto 0;
        padding: 2px 10px;
        border-radius: 999px;
        background: #F6E7EF;
        color: var(--brand-magenta);
        font-size: .8rem;
        font-weight: 600;
    }

    .shots-controls {
        display: none;
    }

    .shot-computer {
        margin-top: 40px;
    }

    .shot-screen {
        display: block;
        width: 100%;
        padding: 0;
        border: 1px solid var(--brand-line);
        border-radius: 18px;
        background: #fff;
        overflow: hidden;
        cursor: zoom-in;
    }

    .shots-note {
        margin: 16px 0 0;
        text-align: center;
        font-size: .85rem;
        color: var(--brand-muted);
    }

    .shot-dialog {
        width: min(440px, 94vw);
        max-height: 94vh;
        padding: 0;
        border: 0;
        border-radius: 16px;
        overflow: hidden;
    }

    .shot-dialog[open] {
        display: flex;
        flex-direction: column;
    }

    .shot-dialog-wide {
        width: min(1600px, 96vw);
        max-width: 96vw;
    }

    .shot-dialog::backdrop {
        background: rgba(43, 43, 43, .8);
    }

    .shot-scroll {
        overflow: auto;
    }

    .shot-dialog img {
        display: block;
        width: 100%;
        height: auto;
    }

    .shot-dialog-wide img {
        min-width: 900px;
    }

    .shot-close {
        flex: none;
        width: 40px;
        height: 40px;
        margin: 8px 8px 8px auto;
        border: 0;
        border-radius: 50%;
        background: var(--brand-ink);
        color: #fff;
        font-size: 1.4rem;
        line-height: 1;
        cursor: pointer;
    }

    .modules {
        columns: 2;
        column-gap: 20px;
    }

    .module {
        break-inside: avoid;
        margin-bottom: 20px;
        padding: 22px;
    }

    .module h3 {
        margin: 0 0 8px;
        font-size: 1.1rem;
        color: var(--brand-magenta);
    }

    .module ul {
        margin: 0;
        padding-left: 20px;
    }

    .module li {
        margin-bottom: 4px;
        font-size: .95rem;
    }

    .steps {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
        counter-reset: step;
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .steps li {
        counter-increment: step;
    }

    .steps li::before {
        content: counter(step);
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: var(--brand-amber);
        color: var(--brand-ink);
        font-weight: 700;
        margin-bottom: 12px;
    }

    .steps h3 {
        margin: 0 0 6px;
        font-size: 1.1rem;
    }

    .steps p {
        margin: 0;
        color: var(--brand-muted);
        font-size: .95rem;
    }

    .audience {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
    }

    .audience h3 {
        margin: 0 0 6px;
        font-size: 1.05rem;
        color: var(--brand-magenta);
    }

    .audience p {
        margin: 0;
        color: var(--brand-muted);
        font-size: .95rem;
    }

    .cta-band {
        margin-top: 72px;
        border-radius: 24px;
        background: var(--brand-magenta);
        color: #fff;
        text-align: center;
        padding: 48px 24px;
    }

    .cta-band h2 {
        margin: 0 0 10px;
        font-size: clamp(1.5rem, 3vw, 2rem);
    }

    .cta-band p {
        margin: 0 auto;
        max-width: 34rem;
        color: #F6E7EF;
    }

    .cta-band .hero-actions .btn {
        background: var(--brand-amber);
        color: var(--brand-ink);
        box-shadow: none;
    }

    .cta-band .hero-actions .btn-outline {
        background: transparent;
        color: #fff;
        border: 1px solid #fff;
    }

    @media (max-width: 900px) {
        .feature-grid,
        .audience {
            grid-template-columns: 1fr 1fr;
        }

        .phone-section {
            grid-template-columns: 1fr;
        }

        .steps {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {
        .shots-track {
            flex-wrap: nowrap;
            justify-content: flex-start;
            gap: 0;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scrollbar-width: none;
        }

        .shot {
            flex: 0 0 100%;
            padding: 0 8px 4px;
            scroll-snap-align: start;
            scroll-snap-stop: always;
        }

        .shots-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-top: 16px;
        }

        .shots-controls button {
            width: 44px;
            height: 44px;
            border: 1px solid var(--brand-magenta);
            border-radius: 50%;
            background: #fff;
            color: var(--brand-magenta);
            font-size: 1.5rem;
            line-height: 1;
            cursor: pointer;
        }

        .feature-grid,
        .audience {
            grid-template-columns: 1fr;
        }

        .modules {
            columns: 1;
        }
    }
@endsection

@section('content')
    <section class="hero">
        <h1>Run the floor, not the paperwork.</h1>
        <div class="rule"></div>
        <p>Billing, bookings, stock and staff for your salon, all in one place. Everything runs from your phone, so you do not need a front-desk PC.</p>
        @include('public.partials.launch-offer')
        <div class="hero-actions">
            <a class="btn" href="{{ route('registration.create') }}" @if($trial_days > 0) data-event="trial_click" data-position="hero" @endif >{{ $trial_days > 0 ? 'Start free trial' : 'Get started' }}</a>
            <a class="btn btn-outline" href="{{ route('pricing') }}">See pricing</a>
        </div>
    </section>

    <section class="section" id="features" aria-labelledby="features-title">
        <h2 id="features-title" class="section-title">Everything your salon needs</h2>
        <p class="section-lede">From the first booking to the day-end cash count, in one system.</p>

        <div class="feature-grid">
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path class="accent" d="M9 8h6M9 12h6"/></svg></div>
                <h3>Fast billing with GST</h3>
                <p>Bill services, products and combos in seconds, with GST inclusive or additional and a clear GST breakup.</p>
            </div>
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path class="accent" d="M3 10h18M8 3v4M16 3v4"/></svg></div>
                <h3>Appointments and walk-ins</h3>
                <p>See the day at a glance, check staff availability and assign walk-ins from a live queue.</p>
            </div>
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path class="accent" d="M17 5.5a3 3 0 0 1 0 5.5M18.5 14.5c1.8.7 3 2.5 3 5.5"/></svg></div>
                <h3>Client book</h3>
                <p>Search any client, see their visit history and call or chat with them straight from the app.</p>
            </div>
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.5 7.5L20 18M8.5 16.5L20 6"/></svg></div>
                <h3>Services and combos</h3>
                <p>Keep your whole menu with categories, combos, GST rates and the products each service uses.</p>
            </div>
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/><path class="accent" d="M19 3v4M17 5h4"/></svg></div>
                <h3>Staff, targets and incentives</h3>
                <p>Credit staff on every bill, track leave, and reward targets with slabs, referrals and bonuses.</p>
            </div>
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4z"/><path d="M3 7v10l9 4 9-4V7"/><path class="accent" d="M12 11v10"/></svg></div>
                <h3>Inventory that updates itself</h3>
                <p>Stock is used automatically when you bill, with purchases, counts and low-stock alerts.</p>
            </div>
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/><path class="accent" d="M13 8l4-4 3 3"/></svg></div>
                <h3>Reports and day book</h3>
                <p>Revenue, footfall, average bill, GST and a day book with cash and UPI opening and closing.</p>
            </div>
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 11h18"/><path class="accent" d="M7 15h4"/></svg></div>
                <h3>Expenses</h3>
                <p>Record expenses with GST split and recurring entries, and see where the money goes.</p>
            </div>
            <div class="card feature-card">
                <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.5-7 10-7 10z"/><path class="accent" d="M9 11h6"/></svg></div>
                <h3>Bridal bookings and branches</h3>
                <p>Track bridal events with advance and balance, and run many branches with a branch switcher.</p>
            </div>
        </div>
    </section>

    @if($showScreenshots)
        @include('public.partials.screenshots')
    @endif

    <section class="section" aria-labelledby="phone-title">
        <div class="phone-section">
            <div>
                <h2 id="phone-title">Built for your phone</h2>
                <p>Trava Salon has an Android app that works alongside the web admin, with the same data on both. Owners and front desk run the salon from the phone in their hand.</p>
                <ul>
                    <li>Billing, bookings, stock and reports from the phone</li>
                    <li>No front-desk computer or special hardware needed</li>
                    <li>Share a receipt with the client right from the bill</li>
                    <li>Each team member gets their own login and access</li>
                </ul>
            </div>
            <div class="phone-wrap">
                @include('public.partials.screenshot', ['screenshot' => $appScreenshot])
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="modules-title">
        <h2 id="modules-title" class="section-title">What you can do, module by module</h2>
        <p class="section-lede">The detail behind the highlights.</p>

        <div class="modules">
            <div class="card module">
                <h3>Billing</h3>
                <ul>
                    <li>Quick bills for services, products and combos</li>
                    <li>Staff credited on every line</li>
                    <li>Split payments across cash, card and UPI</li>
                    <li>GST inclusive or additional, with GST breakup</li>
                    <li>Discounts, drafts you can resume and payment on balance</li>
                    <li>Refunds, cancellations and backfilling old bills</li>
                    <li>GST rate correction tool and shareable receipts</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Appointments</h3>
                <ul>
                    <li>Day view of every booking</li>
                    <li>Book with a client and staff member, with availability check</li>
                    <li>Reschedule, cancel or mark no-show</li>
                    <li>Repeat no-show clients are flagged</li>
                    <li>Configurable time slots</li>
                    <li>Walk-in queue you can assign to staff</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Clients</h3>
                <ul>
                    <li>Searchable client book</li>
                    <li>Visit history for every client</li>
                    <li>Call and WhatsApp chat shortcuts from the app</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Services</h3>
                <ul>
                    <li>Catalogue with categories</li>
                    <li>Services and products as separate item types</li>
                    <li>Combo services</li>
                    <li>GST rate and HSN/SAC code per item</li>
                    <li>Price history</li>
                    <li>Products consumed by each service</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Staff</h3>
                <ul>
                    <li>Staff profiles and designations</li>
                    <li>Leave requests and approval</li>
                    <li>Separate login per person with role-based access</li>
                    <li>Services each person performs</li>
                    <li>Roles: Owner, Manager, Front desk and custom roles</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Incentives</h3>
                <ul>
                    <li>Monthly targets per staff member</li>
                    <li>Commission slabs</li>
                    <li>Referral credit split</li>
                    <li>Bonuses</li>
                    <li>Progress view for each person</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Inventory</h3>
                <ul>
                    <li>Products and categories</li>
                    <li>Stock purchases and stock counts</li>
                    <li>Adjustments with reasons</li>
                    <li>Low-stock alerts</li>
                    <li>Automatic stock use from bills</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Expenses</h3>
                <ul>
                    <li>Expense categories</li>
                    <li>GST split on expenses</li>
                    <li>Recurring expenses</li>
                    <li>Expense summaries</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Reports</h3>
                <ul>
                    <li>Dashboard: revenue, bills, footfall, average bill and pending payments</li>
                    <li>Payment mix, top staff and top services</li>
                    <li>Day book with cash and UPI opening and closing</li>
                    <li>Sales summary, GST report and expense summary</li>
                    <li>Consolidated report across branches</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Bridal</h3>
                <ul>
                    <li>Engagements with event date and venue</li>
                    <li>Trial date, advance and balance</li>
                    <li>Bills attached to the engagement</li>
                    <li>Staff credits</li>
                </ul>
            </div>
            <div class="card module">
                <h3>Branches and access</h3>
                <ul>
                    <li>Multiple branches with a branch switcher</li>
                    <li>Role-based permissions for every user</li>
                    <li>Android app and web admin on the same data</li>
                    <li>Every salon's data kept separate</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="how-title">
        <h2 id="how-title" class="section-title">How it works</h2>
        <p class="section-lede">Be up and running the same day.</p>

        <ol class="steps">
            <li>
                <h3>Sign up and verify your email</h3>
                <p>Create your salon account and confirm your email address.</p>
            </li>
            <li>
                <h3>Add services, staff and products</h3>
                <p>Set up your menu, your team and your stock.</p>
            </li>
            <li>
                <h3>Start billing and booking</h3>
                <p>Take appointments and bill clients from your phone.</p>
            </li>
        </ol>
    </section>

    <section class="section" aria-labelledby="who-title">
        <h2 id="who-title" class="section-title">Who it is for</h2>
        <p class="section-lede">Built for salons of every size.</p>

        <div class="audience">
            <div class="card">
                <h3>Salons</h3>
                <p>Hair and grooming salons that want fast billing and a tidy appointment book.</p>
            </div>
            <div class="card">
                <h3>Beauty parlours and spas</h3>
                <p>Service menus, combos and stock that is used up as you bill.</p>
            </div>
            <div class="card">
                <h3>Bridal studios</h3>
                <p>Bridal engagements with advance, balance and staff credits.</p>
            </div>
            <div class="card">
                <h3>Multi-branch chains</h3>
                <p>Many branches under one account, with consolidated reports.</p>
            </div>
        </div>
    </section>

    <section class="cta-band" aria-labelledby="cta-title">
        <h2 id="cta-title">{{ $trial_days > 0 ? "Start your {$trial_days}-day free trial" : 'Get started with Trava Salon' }}</h2>
        <p>Set up your salon in minutes and run it from your phone.</p>
        <div class="hero-actions">
            <a class="btn" href="{{ route('registration.create') }}" @if($trial_days > 0) data-event="trial_click" data-position="bottom" @endif >{{ $trial_days > 0 ? 'Start free trial' : 'Get started' }}</a>
            <a class="btn btn-outline" href="{{ route('pricing') }}">View plans</a>
        </div>
    </section>
@endsection

@section('scripts')
    @include('public.partials.screenshot-viewer')
@endsection
