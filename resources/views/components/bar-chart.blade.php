@props(['points', 'color' => '#9F005D'])

@php $peak = max(1, ...array_map(fn ($point) => (float) $point['value'], $points)); @endphp

<div style="display:flex;align-items:flex-end;gap:6px;height:200px">
    @foreach ($points as $point)
        @php $barStyle = 'flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end;text-decoration:none'; @endphp

        @if (! empty($point['url']))
            <a href="{{ $point['url'] }}" style="{{ $barStyle }}">
                @include('components.partials.bar-chart-bar')
            </a>
        @else
            <div style="{{ $barStyle }}">
                @include('components.partials.bar-chart-bar')
            </div>
        @endif
    @endforeach
</div>
