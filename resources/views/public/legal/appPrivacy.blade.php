<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Privacy Policy - Trava Salon</title>
        <meta name="description" content="How Trava Salon collects, uses and protects personal data.">
        <link rel="canonical" href="{{ $site->url('privacy-policy') }}">
        <link rel="icon" type="image/png" href="{{ asset('images/trava-salon-badge.png') }}">
        <style>
            body {
                margin: 0 auto;
                max-width: 780px;
                padding: 24px 5vw 48px;
                color: #2B2B2B;
                font-family: system-ui, sans-serif;
                line-height: 1.7;
            }

            img {
                height: 44px;
                width: auto;
            }

            a {
                color: #9F005D;
            }
        </style>
    </head>
    <body>
        <img src="{{ asset('images/trava-salon-logo.png') }}" alt="Trava Salon">
        <h1>Privacy Policy</h1>
        <p>Last updated: 2 January 2027</p>

        @include('public.legal.privacyContent', ['standalone' => true])
    </body>
</html>
