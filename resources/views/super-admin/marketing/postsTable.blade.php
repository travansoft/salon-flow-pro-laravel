<div class="sfp-table-wrap">
    <div class="sfp-table-head-row" style="grid-template-columns: {{ $columns }};">
        @if($dated)
            <div>Date</div>
        @endif
        <div>Source</div>
        <div>Campaign</div>
        <div>Content</div>
        <div>Link visits</div>
        <div>Registered</div>
        <div>Verified</div>
        <div>First bill</div>
        <div>Paid</div>
    </div>

    @forelse($lines as $line)
        <div class="sfp-table-row" style="grid-template-columns: {{ $columns }};">
            @if($dated)
                <div>{{ \Illuminate\Support\Carbon::parse($line['date'])->format('d M Y') }}</div>
            @endif
            <div>{{ $line['source'] }}</div>
            <div>{{ $line['campaign'] ?: '—' }}</div>
            <div>{{ $line['content'] ?: '—' }}</div>
            <div>{{ $line['visits'] }}</div>
            <div>{{ $line['registered'] }}</div>
            <div>{{ $line['verified'] }}</div>
            <div>{{ $line['first_bill'] }}</div>
            <div>{{ $line['paid'] }}</div>
        </div>
    @empty
        <p class="sfp-list-sub">Nothing in these dates.</p>
    @endforelse
</div>
