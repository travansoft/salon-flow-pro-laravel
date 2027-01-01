<style>
    .tv-footer {
        background: #2B2B2B;
        color: #D8D8D8;
        padding: 48px 24px 28px;
        font-family: 'Outfit', system-ui, sans-serif;
        margin-top: 64px;
    }

    .tv-footer a {
        color: #fff;
        text-decoration: none;
    }

    .tv-footer a:hover {
        color: #F9B122;
    }

    .tv-footer-inner {
        max-width: 1080px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1.4fr 1fr 1fr 1fr;
        gap: 32px;
    }

    .tv-footer h4 {
        margin: 0 0 12px;
        font-size: .8rem;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: #F9B122;
        font-weight: 500;
    }

    .tv-footer p,
    .tv-footer li {
        margin: 0 0 6px;
        font-size: .95rem;
        line-height: 1.55;
    }

    .tv-footer ul {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .tv-footer-brand img {
        height: 34px;
        width: auto;
        display: block;
        margin-bottom: 14px;
    }

    .tv-footer-bottom {
        max-width: 1080px;
        margin: 32px auto 0;
        padding-top: 18px;
        border-top: 1px solid #444;
        font-size: .85rem;
        color: #A8A8A8;
        display: flex;
        flex-wrap: wrap;
        gap: 8px 24px;
        justify-content: space-between;
    }

    @media (max-width: 760px) {
        .tv-footer-inner {
            grid-template-columns: 1fr;
        }
    }
</style>

<footer class="tv-footer">
    <div class="tv-footer-inner">
        <div class="tv-footer-brand">
            <a href="https://travansoft.com/" target="_blank" rel="noopener" aria-label="TravanSoft">
                <img src="{{ asset('images/travansoft-logo-white.png') }}" alt="TravanSoft">
            </a>
            <p>Trava Salon is a product of TravanSoft, a Thiruvananthapuram-based software company delivering reliable digital solutions to businesses and institutions across India since 2017.</p>
        </div>
        <div>
            <h4>Trava Salon</h4>
            <ul>
                <li><a href="{{ route('landing') }}">Home</a></li>
                <li><a href="{{ route('landing') }}#features">Features</a></li>
                <li><a href="{{ route('pricing') }}">Pricing</a></li>
                <li><a href="{{ route('registration.create') }}">{{ $navTrialDays > 0 ? 'Start free trial' : 'Get started' }}</a></li>
                <li><a href="{{ route('about') }}">About</a></li>
                @if($site->playStoreUrl())
                    <li><a href="{{ $site->playStoreUrl() }}" target="_blank" rel="noopener">Get the Android app</a></li>
                @endif
            </ul>
        </div>
        <div>
            <h4>Legal</h4>
            <ul>
                <li><a href="{{ route('disclaimer') }}">Disclaimer</a></li>
                <li><a href="{{ route('terms') }}">Terms &amp; Conditions</a></li>
                <li><a href="{{ route('privacy') }}">Privacy Policy</a></li>
                <li><a href="{{ route('refundPolicy') }}">Cancellation &amp; Refund Policy</a></li>
            </ul>
        </div>
        <div>
            <h4>TravanSoft</h4>
            <ul>
                <li><a href="https://travansoft.com/" target="_blank" rel="noopener">www.travansoft.com</a></li>
                <li><a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a></li>
                <li><a href="{{ $site->supportPhoneLink() }}">{{ $site->supportPhone() }}</a></li>
            </ul>
        </div>
    </div>
    <div class="tv-footer-bottom">
        <span>&copy; {{ now()->year }} TravanSoft Solutions. All rights reserved.</span>
        <span>Sankar Lane, Sasthamangalam, Thiruvananthapuram, Kerala 695010, India</span>
    </div>
</footer>
