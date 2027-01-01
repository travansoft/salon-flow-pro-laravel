<form action="{{ route('registration.store') }}" method="POST" class="signup-form" data-clarity-mask="True" novalidate>
    @csrf

    @if ($errors->any())
        <div class="notice notice-error">Please fix the highlighted fields and try again.</div>
    @endif

    @php($selectedSlug = old('plan_slug', $selected_slug))
    @php($payNow = old('pay_now', $pay_now ? '1' : '0') === '1')

    @php($chosen = collect($plans)->firstWhere('slug', $selectedSlug) ?? collect($plans)->first())
    @php($payNow = $payNow || $trial_days === 0)

    <input type="hidden" name="plan_slug" value="{{ $chosen['slug'] ?? '' }}">
    <input type="hidden" name="pay_now" value="{{ $payNow ? '1' : '0' }}">

    @php($yearly = old('billing_period', $billing_period) === 'yearly' && ($chosen['price_yearly'] ?? null) !== null)
    <input type="hidden" name="billing_period" value="{{ $yearly ? 'yearly' : 'monthly' }}">

    @if($chosen)
        <div class="plan-summary">
            <div>
                <div style="font-size:.85rem;color:var(--brand-muted)">Your plan</div>
                <div style="font-weight:600">{{ $chosen['name'] }} &middot; @if($yearly)&#8377;{{ number_format($chosen['price_yearly']) }} / year (billed yearly)@else&#8377;{{ number_format($chosen['price_monthly']) }} / month @endif <span style="font-weight:400;color:var(--brand-muted)">+ 18% GST</span></div>
                <div style="font-size:.92rem;color:var(--brand-muted);margin-top:2px">
                    @if($payNow)
                        Your plan starts as soon as your payment is confirmed.
                    @else
                        Free for {{ $trial_days }} days. No payment needed today.
                        @if($launch_offer)
                            Launch offer places go to salons as they confirm their email.@if($standard_trial_days > 0) If they are all taken first, your trial is {{ $standard_trial_days }} days.@endif
                        @endif
                    @endif
                </div>
            </div>
            <a class="plan-change" href="{{ route('pricing') }}">Change plan</a>
        </div>
    @endif
    @error('plan_slug')
        <span class="field-error">{{ $message }}</span>
    @enderror

    <div class="field-row">
        <div class="field">
            <label for="salon_name">Salon name</label>
            <input id="salon_name" type="text" name="salon_name" value="{{ old('salon_name') }}" maxlength="120" required>
            @error('salon_name')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="owner_name">Owner name</label>
            <input id="owner_name" type="text" name="owner_name" value="{{ old('owner_name') }}" maxlength="120" required>
            @error('owner_name')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="field">
        <label for="salon_id">Salon ID</label>
        <input id="salon_id" type="text" name="salon_id" value="{{ old('salon_id') }}" maxlength="30" autocomplete="off" autocapitalize="none" spellcheck="false">
        <span class="field-help">Your Salon ID identifies your salon in the web address and in the Trava Salon app. Choose it carefully, as it cannot be changed later.</span>
        @error('salon_id')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field-row">
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            @error('email')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="phone">Phone</label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" required>
            @error('phone')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="field">
        <label for="username">Username for your login</label>
        <input id="username" type="text" name="username" value="{{ old('username') }}" autocomplete="username" required>
        @error('username')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field-row">
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            @error('password')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
        </div>
    </div>

    <div class="hp-field" aria-hidden="true">
        <label for="website">Leave this field empty</label>
        <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
    </div>

    <button type="submit" class="btn" id="signup-submit">{{ $payNow ? 'Create my account' : "Start my {$trial_days}-day free trial" }}</button>
</form>

<script>
    (function () {
        var salonName = document.getElementById('salon_name');
        var salonId = document.getElementById('salon_id');
        var idEdited = salonId.value !== '';

        function clean(value) {
            return value.toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 30);
        }

        salonName.addEventListener('input', function () {
            if (!idEdited) {
                salonId.value = clean(salonName.value);
            }
        });

        salonId.addEventListener('input', function () {
            idEdited = true;
            salonId.value = clean(salonId.value);
        });
    })();
</script>
