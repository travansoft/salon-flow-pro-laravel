@php $platformAdmin = auth('super_admin')->user(); @endphp

<div class="sfp-user-menu" data-user-menu>
    <button type="button" class="sfp-avatar-btn" title="Account" aria-haspopup="true" aria-expanded="false" data-user-menu-toggle>{{ strtoupper(substr($platformAdmin->name ?? 'A', 0, 1)) }}</button>
    <div class="sfp-user-menu-panel" hidden>
        <div class="sfp-user-menu-head">
            <div class="sfp-user-menu-name">{{ $platformAdmin->name }}</div>
            <div class="sfp-user-menu-role">{{ $platformAdmin->isOperations() ? 'Operations' : 'Platform administrator' }}</div>
        </div>
        <a href="{{ $superAdminUrl->route('superAdmin.profile.show') }}" class="sfp-user-menu-item">My profile</a>
        <a href="{{ $superAdminUrl->route('superAdmin.profile.password') }}" class="sfp-user-menu-item">Change password</a>
        <form action="{{ $superAdminUrl->route('superAdmin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="sfp-user-menu-item">Logout</button>
        </form>
    </div>
</div>
