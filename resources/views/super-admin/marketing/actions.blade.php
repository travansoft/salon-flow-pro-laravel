@if(in_array($group, ['ga4', 'search_console', 'clarity', 'sheet']))
    <div class="sfp-form-actions">
        <form action="{{ $superAdminUrl->route('superAdmin.marketing.test', ['target' => $group]) }}" method="POST">
            @csrf
            <button type="submit" class="sfp-btn-outline">Test connection</button>
        </form>

        @if($group === 'sheet')
            <form action="{{ $superAdminUrl->route('superAdmin.marketing.sync') }}" method="POST">
                @csrf
                <button type="submit" class="sfp-btn-primary">Sync now</button>
            </form>
        @endif
    </div>

    @if($group === 'clarity')
        <p class="sfp-list-sub">Each test uses one of the 10 requests Clarity allows per day.</p>
    @endif

    @if($group === 'sheet')
        <div class="sfp-info-label">Last sync</div>
        @if($lastRun)
            <div class="sfp-info-value">{{ $lastRun['at'] }} (India time)</div>
            @foreach($lastRun['results'] as $source => $result)
                <p class="sfp-list-sub">
                    <span class="sfp-pill {{ $result['ok'] ? 'sfp-pill-green' : 'sfp-pill-red' }}">{{ $source }}</span>
                    {{ $result['message'] }}
                </p>
            @endforeach
        @else
            <div class="sfp-info-value">Never</div>
        @endif
    @endif
@endif
