<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Sign in') }} — Trava Salon</title>
    <link rel="icon" type="image/png" href="{{ asset('images/trava-salon-badge.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            background: #FBF7F9;
            color: #16201D;
            font-family: Outfit, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .brand-font {
            font-family: 'Bricolage Grotesque', Outfit, sans-serif;
        }

        .mono-font {
            font-family: 'IBM Plex Mono', monospace;
        }

        .login-grid {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
        }

        @media (max-width: 860px) {
            .login-grid {
                grid-template-columns: 1fr;
            }

        }

        .login-panel {
            background: #F6E7EF;
            padding: 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        @media (max-width: 860px) {
            .login-panel {
                display: none;
            }
        }

        .login-form-input {
            width: 100%;
            padding: 15px 16px;
            border: 1px solid #E4D8D1;
            border-radius: 14px;
            background: #fff;
            font-size: 15px;
            font-family: inherit;
            margin-bottom: 18px;
            outline: none;
            box-sizing: border-box;
        }

        .login-form-input:focus {
            border-color: #9F005D;
        }

        .login-submit {
            width: 100%;
            border: none;
            background: #9F005D;
            color: #fff;
            padding: 16px;
            border-radius: 14px;
            font-size: 15.5px;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 10px 26px -10px rgba(159, 0, 93, .55);
        }

        .login-submit:hover {
            background: #7A0047;
        }

        .login-label {
            display: block;
            font-size: 12.5px;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: #788582;
            margin-bottom: 8px;
        }

        .login-forgot {
            display: block;
            text-align: right;
            margin: -10px 0 18px;
            font-size: 13.5px;
            color: #9F005D;
            text-decoration: none;
        }

        .login-notice {
            background: #E8F5EC;
            color: #1E6B3A;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 14px;
            margin-bottom: 18px;
        }

        @media (max-width: 480px) {
            .login-grid > div:last-child {
                padding: 32px 20px !important;
            }
        }

        .login-salon-logo {
            max-height: 96px;
            max-width: 240px;
        }

        .login-salon-initial {
            width: 84px;
            height: 84px;
            margin: 0 auto;
            border-radius: 50%;
            background: #F6E7EF;
            color: #9F005D;
            font-size: 36px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-error {
            background: #FBEAEA;
            border: 1px solid #E7B9B9;
            color: #8A2C2C;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 14px;
            margin-bottom: 18px;
        }
    </style>
</head>
<body>
    <div class="login-grid">
        <div class="login-panel">
            <img src="{{ asset('images/trava-salon-logo.png') }}" alt="Trava Salon" style="height:44px;width:auto;align-self:flex-start">
            <div>
                <div class="brand-font" style="font-weight:600;font-size:42px;line-height:1.1;letter-spacing:-.02em;max-width:460px">&ldquo;The diary, the calculator and the sticky notes all went in the bin the same week.&rdquo;</div>
                <div style="font-size:13.5px;color:#9F005D;margin-top:22px">Front desk &middot; 6-chair studio, Chennai</div>
            </div>
            <div class="mono-font" style="font-size:11px;color:#C48AAE">GST-ready &middot; UPI reconciliation &middot; WhatsApp reminders</div>
        </div>

        <div style="display:flex;align-items:center;justify-content:center;padding:48px">
            <div style="width:100%;max-width:392px">
                @if($salon)
                    <div style="text-align:center;margin-bottom:28px">
                        @if($salon->ui_logo)
                            <img src="{{ $salon->ui_logo }}" alt="{{ $salon->name }}" class="login-salon-logo">
                        @else
                            <div class="login-salon-initial brand-font" aria-hidden="true">{{ mb_strtoupper(mb_substr($salon->name, 0, 1)) }}</div>
                        @endif
                        <h1 class="brand-font" style="font-weight:600;font-size:28px;letter-spacing:-.02em;margin:14px 0 4px">{{ $salon->name }}</h1>
                        <a href="{{ route('salonLogin', ['change' => 1]) }}" style="color:#9F005D;font-size:13.5px">{{ __('Not your salon?') }}</a>
                    </div>
                @else
                    <h1 class="brand-font" style="font-weight:600;font-size:36px;letter-spacing:-.02em;margin:0 0 8px">{{ __('Welcome back') }}</h1>
                    <p style="font-size:15px;color:#66736F;margin:0 0 32px">{{ __('Enter your Salon ID to continue.') }}</p>
                @endif

                @if (session('status'))
                    <div class="login-notice">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="login-error">{{ $errors->first() }}</div>
                @endif

                @if($salon)
                    <form method="POST" action="{{ $tenantUrl->route('login.store') }}">
                        @csrf

                        <label for="username" class="login-label">{{ __('Username') }}</label>
                        <input id="username" type="text" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" @if(! old('username')) autofocus @endif class="login-form-input">
                        <a class="login-forgot" href="{{ route('recovery.show') }}">{{ __('Forgot user name?') }}</a>

                        <label for="password" class="login-label">{{ __('Password') }}</label>
                        <input id="password" type="password" name="password" autocomplete="current-password" @if(old('username')) autofocus @endif class="login-form-input">
                        <a class="login-forgot" href="{{ route('recovery.show') }}">{{ __('Forgot password?') }}</a>

                        <button type="submit" class="login-submit" style="margin-top:8px">{{ __('Sign in') }}</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('salonLogin.store') }}">
                        @csrf

                        <label for="salon_id" class="login-label">{{ __('Salon ID') }}</label>
                        <input id="salon_id" type="text" name="salon_id" value="{{ old('salon_id') }}" autocapitalize="none" spellcheck="false" autofocus class="login-form-input">
                        <a class="login-forgot" href="{{ route('recovery.show') }}">{{ __('Forgot salon ID?') }}</a>

                        <button type="submit" class="login-submit" style="margin-top:8px">{{ __('Continue') }}</button>
                    </form>

                    <p style="margin:22px 0 0;text-align:center;font-size:14px;color:#66736F">{{ __('New to Trava Salon?') }} <a href="{{ route('registration.create') }}" style="color:#9F005D">{{ __('Sign up') }}</a></p>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
