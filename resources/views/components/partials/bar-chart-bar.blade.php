<span class="sfp-mono" style="font-size:10px;color:#16201D">{{ $point['display'] }}</span>
<div title="{{ $point['title'] ?? $point['display'] }}" style="width:100%;background:{{ $color }};border-radius:6px 6px 0 0;height:{{ max(2, ((float) $point['value'] / $peak) * 78) }}%"></div>
<span class="sfp-mono" style="font-size:9.5px;color:#AEBAB7;white-space:nowrap">{{ count($points) > 15 ? substr($point['label'], 0, 2) : $point['label'] }}</span>
