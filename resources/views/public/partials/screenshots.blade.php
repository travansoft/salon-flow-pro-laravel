<section class="section" id="screenshots" aria-labelledby="screenshots-title">
    <h2 id="screenshots-title" class="section-title">See it in action</h2>
    <p class="section-lede">The app on a phone, and the same salon on a computer.</p>

    <ul class="shots-track" id="shots-track" tabindex="0" aria-label="Phone screens">
        @foreach($phoneScreenshots as $screenshot)
            <li class="shot">
                <figure>
                    @include('public.partials.screenshot', ['screenshot' => $screenshot])
                    <figcaption>
                        {{ $screenshot['caption'] }}
                        @if($screenshot['label'] !== '')
                            <span class="shot-label">{{ $screenshot['label'] }}</span>
                        @endif
                    </figcaption>
                </figure>
            </li>
        @endforeach
    </ul>

    <div class="shots-controls">
        <button type="button" data-slide="-1" aria-label="Previous screen">&#8249;</button>
        <span id="shots-position" aria-live="polite">1 of {{ $phoneScreenshots->count() }}</span>
        <button type="button" data-slide="1" aria-label="Next screen">&#8250;</button>
    </div>

    <figure class="shot-computer">
        @include('public.partials.screenshot', ['screenshot' => $computerScreenshot])
        <figcaption>
            {{ $computerScreenshot['caption'] }}
            @if($computerScreenshot['label'] !== '')
                <span class="shot-label">{{ $computerScreenshot['label'] }}</span>
            @endif
        </figcaption>
    </figure>

    <p class="shots-note">Screens show sample data.</p>

    <div class="hero-actions">
        <a class="btn" href="{{ route('registration.create') }}" @if($trial_days > 0) data-event="trial_click" data-position="screenshots" @endif >{{ $trial_days > 0 ? 'Start free trial' : 'Get started' }}</a>
    </div>
</section>
