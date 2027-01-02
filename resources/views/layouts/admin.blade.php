<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Trava Salon')</title>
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
                    @if ($tenant->ui_logo ?? null)
                        <img src="{{ $tenant->ui_logo }}" alt="{{ $tenant->name }}" class="sfp-brand-logo">
                    @else
                        <img src="{{ asset('images/trava-salon-badge.png') }}" alt="Trava Salon" class="sfp-brand-badge">
                    @endif
                    <div class="sfp-brand-text">
                        <div class="sfp-brand-name">{{ $tenant->name ?? 'Trava Salon' }}</div>
                    </div>
                </div>
                <div class="sfp-topbar-actions">
                    @if (auth()->user()->branches()->count() > 1)
                        <x-branch-switcher :branches="auth()->user()->branches" :current="$currentBranch ?? null" />
                    @endif
                    @can('billing.create')
                        <a href="{{ $tenantUrl->route('bills.create') }}" class="sfp-btn-dark">+ New bill</a>
                    @endcan
                    @can('appointments.create')
                        <a href="{{ $tenantUrl->route('appointments.create') }}" class="sfp-btn-dark">+ New appointment</a>
                    @endcan
                    <x-user-menu :tenant-url="$tenantUrl" />
                </div>
            </div>

            <div class="sfp-body-row">
                <nav class="sfp-sidebar">
                    <div class="sfp-sidebar-label">STUDIO</div>

                    <a href="{{ $tenantUrl->route('tenant.dashboard') }}" class="sfp-nav-item {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }}">
                        <span class="sfp-nav-bar"></span>Dashboard
                    </a>

                    @can('billing.view')
                        <a href="{{ $tenantUrl->route('bills.index') }}" class="sfp-nav-item {{ request()->routeIs('bills.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Billing
                        </a>
                    @endcan

                    @can('expenses.view')
                        <a href="{{ $tenantUrl->route('expenses.index') }}" class="sfp-nav-item {{ request()->routeIs('expenses.*') || request()->routeIs('expenseCategories.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Expenses
                        </a>
                    @endcan

                    @can('services.view')
                        <a href="{{ $tenantUrl->route('services.index') }}" class="sfp-nav-item {{ request()->routeIs('services.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Services
                        </a>
                    @endcan

                    @can('staff.view')
                        <a href="{{ $tenantUrl->route('staff.index') }}" class="sfp-nav-item {{ request()->routeIs('staff.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Staff &amp; roster
                        </a>
                    @endcan

                    @can('clients.view')
                        <a href="{{ $tenantUrl->route('clients.index') }}" class="sfp-nav-item {{ request()->routeIs('clients.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Clients
                        </a>
                    @endcan

                    @can('memberships.view')
                        <a href="{{ $tenantUrl->route('memberships.index') }}" class="sfp-nav-item {{ request()->routeIs('memberships.*') || request()->routeIs('membershipPlans.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Memberships
                        </a>
                    @endcan

                    @can('appointments.view')
                        <a href="{{ $tenantUrl->route('appointments.index') }}" class="sfp-nav-item {{ request()->routeIs('appointments.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Appointments
                        </a>
                        <a href="{{ $tenantUrl->route('walkIns.index') }}" class="sfp-nav-item {{ request()->routeIs('walkIns.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Walk-ins
                        </a>
                        <a href="{{ $tenantUrl->route('bridalEngagements.index') }}" class="sfp-nav-item {{ request()->routeIs('bridalEngagements.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Bridal &amp; events
                        </a>
                    @endcan

                    @can('inventory.view')
                        <x-nav-group label="Inventory" :active="request()->routeIs('products.*', 'productCategories.*', 'stockPurchases.*', 'lowStockReport.*')">
                            <a href="{{ $tenantUrl->route('products.index') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('products.*') || request()->routeIs('productCategories.*') ? 'active' : '' }}">
                                Products
                            </a>
                            <a href="{{ $tenantUrl->route('stockPurchases.index') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('stockPurchases.*') ? 'active' : '' }}">
                                Purchases
                            </a>
                            <a href="{{ $tenantUrl->route('lowStockReport.index') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('lowStockReport.*') ? 'active' : '' }}">
                                Low stock
                            </a>
                        </x-nav-group>
                    @endcan

                    @can('dashboard.view')
                        <x-nav-group label="Reports" :active="request()->routeIs('reports.*')">
                            <a href="{{ $tenantUrl->route('reports.index') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('reports.index', 'reports.consolidated') ? 'active' : '' }}">
                                Sales summary
                            </a>
                            <a href="{{ $tenantUrl->route('reports.dayBook') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('reports.dayBook') ? 'active' : '' }}">
                                Day book
                            </a>
                            <a href="{{ $tenantUrl->route('reports.expenseSummary') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('reports.expenseSummary') ? 'active' : '' }}">
                                Expense summary
                            </a>
                            <a href="{{ $tenantUrl->route('reports.gst') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('reports.gst') ? 'active' : '' }}">
                                GST report
                            </a>
                            <a href="{{ $tenantUrl->route('reports.targetTracker') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('reports.targetTracker') ? 'active' : '' }}">
                                Target tracker
                            </a>
                        </x-nav-group>
                    @endcan

                    @can('incentives.view')
                        <a href="{{ $tenantUrl->route('incentiveProgress.index') }}" class="sfp-nav-item {{ request()->routeIs('incentiveProgress.*') || request()->routeIs('staffTargets.*') || request()->routeIs('incentiveSettings.*') || request()->routeIs('incentiveSlabs.*') || request()->routeIs('staffBonuses.*') ? 'active' : '' }}">
                            <span class="sfp-nav-bar"></span>Incentive
                        </a>
                    @endcan

                    @canany(['settings.view', 'users.view', 'roles.view', 'subscription.view'])
                        <x-nav-group label="Administration" :active="request()->routeIs('settings.*', 'users.*', 'roles.*', 'subscription.*')">
                            @can('subscription.view')
                                <a href="{{ $tenantUrl->route('subscription.show') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('subscription.*') ? 'active' : '' }}">
                                    Subscription
                                </a>
                            @endcan
                            @can('settings.view')
                                <a href="{{ $tenantUrl->route('settings.edit') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                                    Settings
                                </a>
                            @endcan
                            @can('users.view')
                                <a href="{{ $tenantUrl->route('users.index') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                    Users
                                </a>
                            @endcan
                            @can('roles.view')
                                <a href="{{ $tenantUrl->route('roles.index') }}" class="sfp-nav-item sfp-nav-child {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                                    Roles
                                </a>
                            @endcan
                        </x-nav-group>
                    @endcanany

                    <div class="sfp-sidebar-footer">
                        Role: <strong>{{ auth()->user()->getRoleNames()->first() ?? '—' }}</strong>
                    </div>
                </nav>

                <main class="sfp-content">
                    @if (session('impersonator_platform_admin_name'))
                        <div class="sfp-alert-success" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                            <span>Viewing as <strong>{{ auth()->user()->name }}</strong> — impersonated by {{ session('impersonator_platform_admin_name') }}.</span>
                            <form action="{{ $tenantUrl->route('impersonation.stop') }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="sfp-btn-outline">Return to admin</button>
                            </form>
                        </div>
                    @endif

                    @if ($subscriptionBanner ?? null)
                        @if ($subscriptionBanner['kind'] === 'locked')
                            <div class="sfp-alert-error" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                                <span>Your subscription has expired. Your data is read-only until you renew.</span>
                                @can('subscription.view')
                                    <a href="{{ $tenantUrl->route('subscription.show') }}" class="sfp-btn-outline">Renew now</a>
                                @endcan
                            </div>
                        @else
                            <div class="sfp-alert-success" style="display:flex;align-items:center;justify-content:space-between;gap:12px;background:#FFF6E0;color:#7A5200;">
                                <span>{{ $subscriptionBanner['kind'] === 'trial' ? 'Free trial' : 'Subscription' }}: {{ $subscriptionBanner['days_left'] }} {{ $subscriptionBanner['days_left'] === 1 ? 'day' : 'days' }} left.</span>
                                @can('subscription.view')
                                    <a href="{{ $tenantUrl->route('subscription.show') }}" class="sfp-btn-outline">View plan</a>
                                @endcan
                            </div>
                        @endif
                    @endif

                    @if ($ownerEmailUnconfirmed ?? false)
                        <div class="sfp-alert-success" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:#FFF6E0;color:#7A5200;">
                            <span>Confirm your email so you can get back into your account if you forget your login.</span>
                            <a href="{{ $tenantUrl->route('profile.show') }}" class="sfp-btn-outline">Confirm email</a>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="sfp-alert-error">{{ session('error') }}</div>
                    @endif

                    @if (session('status'))
                        <div class="sfp-alert-success">{{ session('status') }}</div>
                    @endif

                    @if (session('no_branch_assigned'))
                        <div class="sfp-alert-error">Your account has no branch assigned, so no data can be shown. Contact your administrator to assign a branch.</div>
                    @endif

                    @yield('content')
                </main>
            </div>

        </div>
    </div>

    <script src="{{ asset('admin-assets/js/scripts.js') }}"></script>
    @yield('scripts')
</body>
</html>
