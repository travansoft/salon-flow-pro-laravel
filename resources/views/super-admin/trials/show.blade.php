@extends('layouts.super-admin')

@section('title', $tenant->name)

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">{{ $tenant->name }}</h1>
            <p class="sfp-page-subtitle">{{ $tenant->slug }}</p>
        </div>
        <div class="sfp-card-actions">
            <a href="{{ $superAdminUrl->route('superAdmin.trials.index') }}" class="sfp-btn-outline">&larr; All trials</a>
            @if ($extendable)
                <a href="{{ $superAdminUrl->route('superAdmin.trials.extend.create', $tenant) }}" class="sfp-btn-pill-dark">Extend trial</a>
            @endif
        </div>
    </div>

    <div class="sfp-stack">
        <div class="sfp-card">
            <div class="sfp-card-title">Trial</div>
            <div class="sfp-info-grid">
                <div>
                    <div class="sfp-info-label">Status</div>
                    <div class="sfp-info-value"><span class="sfp-pill {{ $tenant->subscription_status->pill() }}">{{ $tenant->subscription_status->label() }}</span></div>
                </div>
                <div>
                    <div class="sfp-info-label">Trial ends</div>
                    <div class="sfp-info-value">{{ $tenant->trial_ends_at?->format('d M Y') ?? '—' }}</div>
                </div>
                <div>
                    <div class="sfp-info-label">Owner email</div>
                    <div class="sfp-info-value">{{ $tenant->owner_email ?? '—' }}</div>
                </div>
                <div>
                    <div class="sfp-info-label">Launch offer</div>
                    <div class="sfp-info-value">{{ $tenant->launch_offer_at ? 'Yes' : 'No' }}</div>
                </div>
            </div>
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">Extensions</div>
            @forelse ($extensions as $event)
                <div class="sfp-list-row">
                    <span>
                        <strong>{{ $event->days ? "{$event->days} days" : 'Date set' }}</strong>
                        <span class="sfp-list-sub">&rarr; {{ $event->new_ends_at?->format('d M Y') }}</span>
                        <div class="sfp-list-sub">{{ $event->reason }}</div>
                    </span>
                    <span class="sfp-list-sub" style="text-align: right;">{{ $event->created_at->format(Format::DateTimeFormat) }}<br>{{ $event->actor_name ?? 'System' }}</span>
                </div>
            @empty
                <p class="sfp-empty-note">This trial has not been extended.</p>
            @endforelse
        </div>
    </div>
@endsection
