<form action="{{ route('registration.store') }}" method="POST" class="signup-form" novalidate>
    @csrf

    @if ($errors->any())
        <div class="notice notice-error">Please fix the highlighted fields and try again.</div>
    @endif

    @php($selectedSlug = old('plan_slug', $selected_slug))
    @php($payNow = old('pay_now', $pay_now ? '1' : '0') === '1')

    <div class="plan-summary" id="plan-summary">
        <div style="font-size:.85rem;color:var(--brand-muted)">Selected plan</div>
        <div style="font-weight:600"><span id="plan-summary-name"></span> &middot; &#8377;<span id="plan-summary-price"></span> / month <span style="font-weight:400;color:var(--brand-muted)">+ 18% GST</span></div>
    </div>

    <div class="field">
        <label for="plan_slug">Plan</label>
        <select id="plan_slug" name="plan_slug">
            @foreach($plans as $plan)
                <option value="{{ $plan['slug'] }}" data-name="{{ $plan['name'] }}" data-price="{{ number_format($plan['price_monthly']) }}" @selected($selectedSlug === $plan['slug'])>{{ $plan['name'] }} - &#8377;{{ number_format($plan['price_monthly']) }} / month</option>
            @endforeach
        </select>
        @error('plan_slug')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="mode-options">
        @if($trial_days > 0)
            <label><input type="radio" name="pay_now" value="0" @checked(! $payNow)> Start with free trial</label>
        @endif
        <label><input type="radio" name="pay_now" value="1" @checked($payNow)> Pay now</label>
    </div>
    <p class="pay-note" id="pay-note" @if(! $payNow) hidden @endif>No trial: you will pay for the first month after verifying your email.</p>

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
        <span class="field-help">This is your login ID for the web and the Trava Salon app. It is set once at registration and cannot be changed later.</span>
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

    @php($trialLabel = $trial_days > 0 ? "Start your {$trial_days}-day free trial" : 'Create account and pay')
    <button type="submit" class="btn" id="signup-submit" data-trial-label="{{ $trialLabel }}" data-pay-label="Create account and pay">{{ $payNow ? 'Create account and pay' : $trialLabel }}</button>
</form>

<script>
    (function () {
        var select = document.getElementById('plan_slug');
        var radios = document.querySelectorAll('input[name="pay_now"]');
        var note = document.getElementById('pay-note');
        var submit = document.getElementById('signup-submit');
        var salonName = document.getElementById('salon_name');
        var salonId = document.getElementById('salon_id');
        var idEdited = salonId.value !== '';

        function clean(value) {
            return value.toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 30);
        }

        function refresh() {
            var option = select.options[select.selectedIndex];
            var pay = document.querySelector('input[name="pay_now"]:checked');
            var payNow = pay && pay.value === '1';

            document.getElementById('plan-summary-name').textContent = option.dataset.name;
            document.getElementById('plan-summary-price').textContent = option.dataset.price;
            note.hidden = !payNow;
            submit.textContent = payNow ? submit.dataset.payLabel : submit.dataset.trialLabel;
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

        select.addEventListener('change', refresh);
        radios.forEach(function (radio) { radio.addEventListener('change', refresh); });
        refresh();
    })();
</script>
