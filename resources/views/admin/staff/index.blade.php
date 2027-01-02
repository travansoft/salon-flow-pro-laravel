@extends('layouts.admin')

@section('title', 'Staff')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Staff &amp; roster</h1>
            <p class="sfp-page-subtitle">Approved leave is blocked from booking automatically</p>
        </div>
        <div style="display: flex; gap: 12px;">
            @can('staff.view')
                <a href="{{ $tenantUrl->route('designations.index') }}" class="sfp-btn-outline">Manage designations</a>
            @endcan
            @can('staff.create')
                <a href="{{ $tenantUrl->route('staff.create') }}" class="sfp-btn-pill-dark">+ Add staff</a>
            @endcan
        </div>
    </div>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns: minmax(0,2fr) minmax(0,1.4fr) minmax(0,1.2fr) 170px 90px 240px;">
            <div>Name</div>
            <div>Designation</div>
            <div>Phone</div>
            <div>Access</div>
            <div>Status</div>
            <div></div>
        </div>

        @foreach ($staff as $member)
            <div class="sfp-table-row" style="grid-template-columns: minmax(0,2fr) minmax(0,1.4fr) minmax(0,1.2fr) 170px 90px 240px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div class="sfp-avatar-chip">{{ strtoupper(substr($member->name, 0, 1)) }}</div>
                    <span>{{ $member->name }}</span>
                </div>
                <div>{{ $member->designation?->name ?? '—' }}</div>
                <div>{{ $member->phone }}</div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    @if (! $member->hasLogin())
                        <span class="sfp-pill sfp-pill-neutral">No login</span>
                    @elseif ($member->user->isLoginEnabled())
                        <span class="sfp-pill sfp-pill-blue">Login</span>
                        @can('staff.edit')
                            <form action="{{ $tenantUrl->route('staff.login.disable', $member) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="sfp-btn-link-danger" style="font-size: 12px;">Disable</button>
                            </form>
                        @endcan
                    @else
                        <span class="sfp-pill sfp-pill-amber">Login disabled</span>
                        @can('staff.edit')
                            <form action="{{ $tenantUrl->route('staff.login.enable', $member) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="sfp-btn-link" style="font-size: 12px;">Enable</button>
                            </form>
                        @endcan
                    @endif
                </div>
                <div>
                    @if ($member->is_active)
                        <span class="sfp-pill sfp-pill-green">Active</span>
                    @else
                        <span class="sfp-pill sfp-pill-neutral">Inactive</span>
                    @endif
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a href="{{ $tenantUrl->route('staff.show', $member) }}" class="sfp-btn-outline">View</a>
                    @can('staff.edit')
                        <a href="{{ $tenantUrl->route('staff.edit', $member) }}" class="sfp-btn-outline">Edit</a>
                    @endcan
                    @can('staff.delete')
                        <form action="{{ $tenantUrl->route('staff.destroy', $member) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sfp-btn-link-danger">Remove</button>
                        </form>
                    @endcan
                </div>
            </div>
        @endforeach
    </div>
@endsection
