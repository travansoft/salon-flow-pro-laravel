@extends('layouts.admin')

@section('title', 'Incentive Progress')

@section('content')
    @php($isService = $type === \App\Enums\CatalogItemType::Service)
    @php($columns = $isService ? '1.1fr 110px 130px 1.4fr 110px 130px 110px 100px 120px' : '1.1fr 130px 150px 1.6fr 140px')

    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">{{ $isService ? 'Incentive progress' : 'Product target progress' }}</h1>
            <p class="sfp-page-subtitle">
                {{ $month->format('F Y') }}. Credit comes from paid bills, including GST, net of discount.
                Referred services are shared {{ Format::number($settings->servicing_share_percent, 0) }}% servicing / {{ Format::number($settings->referring_share_percent, 0) }}% referring.
            </p>
        </div>
        <form method="GET" class="sfp-row">
            <input type="hidden" name="type" value="{{ $type->value }}">
            <input type="month" name="month" class="sfp-input" value="{{ $month->format('Y-m') }}">
            <button type="submit" class="sfp-btn-primary">Show</button>
        </form>
    </div>

    @include('admin.incentive._nav')

    <div class="sfp-row" style="margin-bottom:14px">
        @foreach (\App\Enums\CatalogItemType::cases() as $itemType)
            <a href="{{ $tenantUrl->route('incentiveProgress.index') }}?{{ http_build_query(['month' => $month->format('Y-m'), 'type' => $itemType->value]) }}" class="{{ $type === $itemType ? 'sfp-btn-pill-dark' : 'sfp-btn-outline' }}">{{ $itemType->label() }}</a>
        @endforeach
    </div>

    @if ($isService)
    <div class="sfp-card" style="margin-bottom:14px">
        <div class="sfp-row" style="flex-wrap:wrap;gap:28px;font-size:13px;color:#66736F">
            <span>Incentive accrued till now <strong class="sfp-mono" style="color:#1F2A27">{{ Format::money((float) $totalIncentive) }}</strong></span>
            <span>Bonus <strong class="sfp-mono" style="color:#1F2A27">{{ Format::money((float) $totalBonus) }}</strong></span>
            <span>Total accrued <strong class="sfp-mono" style="color:#1F2A27">{{ Format::money((float) $totalAccrued) }}</strong></span>
        </div>
    </div>

    <div class="sfp-card" style="margin-bottom:14px">
        <div class="sfp-row" style="flex-wrap:wrap;gap:18px;font-size:13px;color:#66736F">
            <strong style="color:#1F2A27">Slabs</strong>
            @forelse ($slabs as $slab)
                <span>{{ Format::number($slab->min_achievement_percent, 0) }}% achieved &rarr; <strong class="sfp-mono">{{ Format::number($slab->incentive_percent) }}%</strong></span>
            @empty
                <span>No slabs configured.</span>
            @endforelse
        </div>
    </div>

    @endif

    <div class="sfp-table-wrap" style="margin-bottom:18px">
        <div class="sfp-table-head-row" style="grid-template-columns:1.1fr 1fr 1fr 1fr 1fr">
            <span>Staff</span>
            <span>Service target</span>
            <span>Service achieved</span>
            <span>Product target</span>
            <span>Product achieved</span>
        </div>

        @foreach ($serviceProgress as $staffId => $serviceRow)
            @php($productRow = $productProgress->get($staffId))
            <div class="sfp-table-row" style="grid-template-columns:1.1fr 1fr 1fr 1fr 1fr">
                <span>{{ $serviceRow['staff']->name }}</span>
                <span class="sfp-mono">{{ $serviceRow['target'] !== null ? Format::money((float) $serviceRow['target']) : 'Not set' }}</span>
                <span class="sfp-mono">{{ Format::money((float) $serviceRow['achieved']) }}@if($serviceRow['achievementPercent'] !== null) <span style="color:#94A19D">({{ Format::number((float) $serviceRow['achievementPercent'], 0) }}%)</span>@endif</span>
                <span class="sfp-mono">{{ $productRow && $productRow['target'] !== null ? Format::money((float) $productRow['target']) : 'Not set' }}</span>
                <span class="sfp-mono">{{ Format::money((float) ($productRow['achieved'] ?? 0)) }}@if($productRow && $productRow['achievementPercent'] !== null) <span style="color:#94A19D">({{ Format::number((float) $productRow['achievementPercent'], 0) }}%)</span>@endif</span>
            </div>
        @endforeach
    </div>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:{{ $columns }}">
            <span>Staff</span>
            <span>Target</span>
            <span>Achieved</span>
            <span>Progress</span>
            @unless ($isService)
            <span>Incentive ({{ Format::number($settings->product_incentive_percent, 0) }}%)</span>
            @endunless
            @if ($isService)
            <span>Slab</span>
            <span>To next slab</span>
            <span>Incentive accrued</span>
            <span>Bonus</span>
            <span>Total accrued</span>
            @endif
        </div>

        @forelse ($progress as $row)
            <div class="sfp-table-row" style="grid-template-columns:{{ $columns }}">
                <a href="{{ $tenantUrl->route('incentiveProgress.show', $row['staff']) }}?month={{ $month->format('Y-m') }}&amp;type={{ $type->value }}" style="color:#9F005D">{{ $row['staff']->name }}</a>
                <span class="sfp-mono">
                    @if ($row['target'] !== null)
                        {{ Format::money((float) $row['target']) }}
                    @else
                        <span style="color:#94A19D">Not set</span>
                    @endif
                </span>
                <div>
                    <div class="sfp-mono" style="font-weight:600">{{ Format::money((float) $row['achieved']) }}</div>
                    <div style="font-size:11px;color:#94A19D">
                        Own {{ Format::money((float) $row['servicingCredit']) }}
                        &middot; Referral {{ Format::money((float) $row['referralCredit']) }}
                    </div>
                </div>
                <div>
                    @if ($row['achievementPercent'] !== null)
                        <div class="sfp-progress">
                            <div class="sfp-progress-fill {{ $row['achievementPercent'] >= 100 ? 'sfp-progress-fill-complete' : '' }}" style="width:{{ min(100, $row['achievementPercent'] / $scalePercent * 100) }}%"></div>
                            @foreach ($slabs as $slab)
                                <span class="sfp-progress-marker" style="left:{{ $slab->min_achievement_percent / $scalePercent * 100 }}%"></span>
                            @endforeach
                        </div>
                        <div class="sfp-mono" style="font-size:11.5px;color:#66736F;margin-top:4px">{{ Format::number((float) $row['achievementPercent']) }}%</div>
                    @else
                        <span style="color:#94A19D">&mdash;</span>
                    @endif
                </div>
                @unless ($isService)
                <span class="sfp-mono">{{ Format::money((float) $row['incentive']) }}</span>
                @endunless
                @if ($isService)
                <span class="sfp-mono">
                    @if ($row['slab'])
                        {{ Format::number($row['slab']->incentive_percent) }}%
                    @else
                        &mdash;
                    @endif
                </span>
                <span class="sfp-mono" style="font-size:12.5px">
                    @if ($row['amountToNextSlab'] !== null)
                        {{ Format::money((float) $row['amountToNextSlab']) }}
                        <span style="color:#94A19D">for {{ Format::number($row['nextSlab']->incentive_percent, 0) }}%</span>
                    @else
                        &mdash;
                    @endif
                </span>
                <span class="sfp-mono">{{ Format::money((float) $row['incentive']) }}</span>
                @if (bccomp((string) $row['bonus'], '0', 2) !== 0)
                    <a href="{{ $tenantUrl->route('staffBonuses.index') }}?month={{ $month->format('Y-m') }}&amp;staff_profile_id={{ $row['staff']->id }}" class="sfp-mono" style="color:#9F005D">{{ Format::money((float) $row['bonus']) }}</a>
                @else
                    <span class="sfp-mono">{{ Format::money((float) $row['bonus']) }}</span>
                @endif
                <span class="sfp-mono" style="font-weight:600">{{ Format::money((float) $row['totalEarned']) }}</span>
                @endif
            </div>
        @empty
            <div class="sfp-table-row">
                <span style="color:#66736F">No staff to show.</span>
            </div>
        @endforelse
    </div>
@endsection
