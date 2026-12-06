@extends('layouts.super-admin')

@section('title', 'My Profile')

@section('content')
    <div class="sfp-page-header">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div class="sfp-avatar-chip" style="width: 56px; height: 56px; font-size: 22px;">{{ strtoupper(substr($platformAdmin->name, 0, 1)) }}</div>
            <div>
                <h1 class="sfp-page-title">{{ $platformAdmin->name }}</h1>
                <p class="sfp-page-subtitle">Platform administrator &middot; &#64;{{ $platformAdmin->username }}</p>
            </div>
        </div>
        <div class="sfp-card-actions">
            <a href="{{ $superAdminUrl->route('superAdmin.profile.password') }}" class="sfp-btn-outline">Change password</a>
            <a href="{{ $superAdminUrl->route('superAdmin.profile.edit') }}" class="sfp-btn-pill-dark">Edit profile</a>
        </div>
    </div>

    <div class="sfp-stack">
        <div class="sfp-card">
            <div class="sfp-card-title">Account details</div>
            <div class="sfp-info-grid">
                <div>
                    <div class="sfp-info-label">Name</div>
                    <div class="sfp-info-value">{{ $platformAdmin->name }}</div>
                </div>
                <div>
                    <div class="sfp-info-label">Username</div>
                    <div class="sfp-info-value">{{ $platformAdmin->username }}</div>
                </div>
                <div>
                    <div class="sfp-info-label">Email</div>
                    <div class="sfp-info-value">{{ $platformAdmin->email ?? '—' }}</div>
                </div>
                <div>
                    <div class="sfp-info-label">Password</div>
                    <div class="sfp-info-value">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</div>
                </div>
                <div>
                    <div class="sfp-info-label">Member since</div>
                    <div class="sfp-info-value">{{ $platformAdmin->created_at?->format('d M Y') ?? '—' }}</div>
                </div>
                <div>
                    <div class="sfp-info-label">Last updated</div>
                    <div class="sfp-info-value">{{ $platformAdmin->updated_at?->diffForHumans() ?? '—' }}</div>
                </div>
            </div>
        </div>

        <div class="sfp-card">
            <div class="sfp-card-head">
                <div class="sfp-card-title">Your recent activity</div>
                <a href="{{ $superAdminUrl->route('superAdmin.activity.index') }}" class="sfp-action-link">Full activity log</a>
            </div>
            @forelse ($recentActivity as $log)
                <div class="sfp-list-row">
                    <span>{{ $log->description }}</span>
                    <span class="sfp-list-sub">{{ $log->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <p class="sfp-empty-note">No activity recorded yet.</p>
            @endforelse
        </div>
    </div>
@endsection
