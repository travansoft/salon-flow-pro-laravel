@if ($tenant->launch_offer_at)
    <span class="sfp-pill sfp-pill-purple">{{ in_array($tenant->id, $testSalonIds, true) ? 'Launch offer (test, not counted)' : 'Launch offer' }}</span>
@endif
