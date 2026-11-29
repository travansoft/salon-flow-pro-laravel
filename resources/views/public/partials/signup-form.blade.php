<form action="{{ route('registration.store') }}" method="POST" class="signup-form" novalidate>
    @csrf

    @if ($errors->any())
        <div class="notice notice-error">Please fix the highlighted fields and try again.</div>
    @endif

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

    <button type="submit" class="btn">Start your {{ $trialDays }}-day free trial</button>
</form>
