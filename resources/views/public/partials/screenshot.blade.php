<button type="button" class="shot-open {{ $screenshot['slot']->isComputer() ? 'shot-screen' : 'phone-frame' }}" data-full="{{ $screenshot['large'] }}" aria-label="Open larger: {{ $screenshot['slot']->title() }}">
    <picture>
        <source type="image/webp" srcset="{{ $screenshot['small'] }} {{ $screenshot['smallWidth'] }}w, {{ $screenshot['large'] }} {{ $screenshot['largeWidth'] }}w" sizes="{{ $screenshot['slot']->isComputer() ? '(max-width: 1174px) 92vw, 1080px' : '260px' }}">
        <img src="{{ $screenshot['png'] }}" alt="{{ $screenshot['alt'] }}" width="{{ $screenshot['width'] }}" height="{{ $screenshot['height'] }}" loading="lazy" decoding="async">
    </picture>
</button>
