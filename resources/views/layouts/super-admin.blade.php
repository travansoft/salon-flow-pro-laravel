<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super Admin')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/trava-salon-badge.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/styles.css') }}">
    @yield('styles')
</head>
<body class="sfp-body">
    <div class="sfp-shell">
        <div class="sfp-frame">

            <div class="sfp-topbar">
                <div class="sfp-brand">
                    <img src="{{ asset('images/trava-salon-badge.png') }}" alt="Trava Salon" class="sfp-brand-badge">
                    <div class="sfp-brand-text">
                        <div class="sfp-brand-name">Trava Salon — Platform</div>
                    </div>
                </div>
                <div class="sfp-topbar-actions">
                    <x-super-admin-user-menu />
                </div>
            </div>

            <div class="sfp-body-row">
                <nav class="sfp-sidebar">
                    <div class="sfp-sidebar-label">PLATFORM</div>

                    @if(! auth('super_admin')->user()?->isOperations())
                        <a href="{{ $superAdminUrl->route('superAdmin.dashboard') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.dashboard*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Dashboard
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.tenants.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.tenants.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Tenants
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.plans.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.plans.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Plans &amp; pricing
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.paymentTransactions.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.paymentTransactions.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Online payments
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.paymentGateways.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.paymentGateways.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Payment gateways
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.emailSettings.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Email settings
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.accountRecovery.show') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.accountRecovery.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Account recovery
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.roles.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.roles.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Roles
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.platformAdmins.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.platformAdmins.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Admin users
                        </a>

                        <a href="{{ $superAdminUrl->route('superAdmin.activity.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.activity.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Activity log
                        </a>
                    @endif

                    <a href="{{ $superAdminUrl->route('superAdmin.subscriptionSettings.show') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.subscriptionSettings.*') ? 'active' : '' }}">
                        <span class="sfp-nav-bar"></span>Trial settings
                    </a>

                    <a href="{{ $superAdminUrl->route('superAdmin.trials.index') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.trials.*') ? 'active' : '' }}">
                        <span class="sfp-nav-bar"></span>Trials
                    </a>

                    <a href="{{ $superAdminUrl->route('superAdmin.marketing.show') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.marketing.*') ? 'active' : '' }}">
                        <span class="sfp-nav-bar"></span>Marketing
                    </a>

                    <a href="{{ $superAdminUrl->route('superAdmin.profile.show') }}" class="sfp-nav-item {{ request()->routeIs('superAdmin.profile.*') ? 'active' : '' }}">
                        <span class="sfp-nav-bar"></span>My profile
                    </a>

                    <div class="sfp-sidebar-footer">
                        Signed in as <strong>{{ auth('super_admin')->user()->name ?? '—' }}</strong>
                    </div>
                </nav>

                <main class="sfp-content">
                    @if (session('status'))
                        <div class="sfp-alert-success">{{ session('status') }}</div>
                    @endif

                    @foreach (['subscription', 'plan', 'payment_gateway', 'payment_transaction'] as $errorKey)
                        @error($errorKey)
                            <div class="sfp-alert-error">{{ $message }}</div>
                        @enderror
                    @endforeach

                    @yield('content')
                </main>
            </div>

        </div>
    </div>

    <script src="{{ asset('admin-assets/js/scripts.js') }}"></script>
    @yield('scripts')
</body>
</html>
