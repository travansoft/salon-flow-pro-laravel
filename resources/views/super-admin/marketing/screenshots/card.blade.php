<div class="sfp-card">
    <div class="sfp-page-header">
        <div>
            <div class="sfp-card-title">
                Home page screenshots
                <span class="sfp-pill {{ $screenshotsEnabled ? 'sfp-pill-green' : 'sfp-pill-neutral' }}">{{ $screenshotsEnabled ? 'Shown' : 'Hidden' }}</span>
            </div>
            <p class="sfp-list-sub">The "See it in action" section. The Appointments image is also shown under "Built for your phone".</p>
        </div>
        <div class="sfp-card-actions">
            <a href="{{ $superAdminUrl->route('superAdmin.screenshots.section.edit') }}" class="sfp-btn-outline">Show or hide</a>
        </div>
    </div>

    <div class="sfp-info-grid">
        @foreach($screenshots as $screenshot)
            <div>
                <img src="{{ $screenshot['small'] }}" alt="{{ $screenshot['alt'] }}" width="{{ $screenshot['width'] }}" height="{{ $screenshot['height'] }}" loading="lazy" style="width: {{ $screenshot['slot']->isComputer() ? '200px' : '90px' }}; height: auto;">
                <div class="sfp-info-label">
                    {{ $screenshot['slot']->isComputer() ? $screenshot['slot']->title() : "{$screenshot['order']}. {$screenshot['slot']->title()}" }}
                </div>
                <div class="sfp-info-value">{{ $screenshot['caption'] }}</div>
                <p class="sfp-list-sub">Plan label: {{ $screenshot['label'] ?: 'None' }}</p>
                <a href="{{ $superAdminUrl->route('superAdmin.screenshots.edit', ['slot' => $screenshot['slot']->value]) }}" class="sfp-action-link">Edit {{ $screenshot['slot']->title() }}</a>
            </div>
        @endforeach
    </div>
</div>
