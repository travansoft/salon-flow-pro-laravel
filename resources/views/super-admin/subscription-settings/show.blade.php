@extends('layouts.super-admin')

@section('title', 'Trial settings')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Trial settings</h1>
            <p class="sfp-page-subtitle">How long new salons get to try the product. Online payment gateways are managed under Payment gateways.</p>
        </div>
        <div class="sfp-card-actions">
            <a href="{{ $superAdminUrl->route('superAdmin.subscriptionSettings.edit') }}" class="sfp-btn-pill-dark">Edit settings</a>
        </div>
    </div>

    <div class="sfp-card">
        <div class="sfp-card-title">Free trial</div>
        <div class="sfp-info-grid">
            <div>
                <div class="sfp-info-label">Trial length</div>
                <div class="sfp-info-value">
                    @if ((int) $settings['trial_days'] === 0)
                        <span class="sfp-pill sfp-pill-neutral">Trial disabled</span>
                    @else
                        {{ $settings['trial_days'] }} {{ Str::plural('day', (int) $settings['trial_days']) }}
                    @endif
                </div>
            </div>
            <div>
                <div class="sfp-info-label">Default plan for new trials</div>
                <div class="sfp-info-value">{{ $trialPlan?->name ?? $settings['trial_plan_slug'] ?? '—' }}</div>
            </div>
        </div>
        <p class="sfp-list-sub" style="margin: 16px 0 0;">Changes apply to future signups only.</p>
    </div>
@endsection
