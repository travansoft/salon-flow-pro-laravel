<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Trava Salon</title>
        <meta name="description" content="Trava Salon by Travansoft: billing, appointments, stock and staff for your salon.">
        <link rel="icon" type="image/png" href="{{ asset('images/trava-salon-badge.png') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">

        <style>
            :root {
                --brand-magenta: #9F005D;
                --brand-amber: #F9B122;
                --brand-ink: #2B2B2B;
                --brand-bg: #FBF7F9;
                --brand-muted: #666666;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: radial-gradient(circle at 20% 20%, #F6E7EF 0%, var(--brand-bg) 55%);
                color: var(--brand-ink);
                font-family: 'Outfit', system-ui, sans-serif;
                -webkit-font-smoothing: antialiased;
            }

            .brand {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 2rem;
            }

            .brand-logo {
                width: min(420px, 80vw);
                height: auto;
                margin-bottom: 32px;
            }

            .brand-caption {
                margin: 0;
                font-size: clamp(1.05rem, 2vw, 1.3rem);
                color: var(--brand-muted);
                max-width: 32rem;
                line-height: 1.55;
            }

            .brand-rule {
                width: 56px;
                height: 4px;
                border-radius: 4px;
                background: var(--brand-amber);
                margin: 22px 0;
            }

            .brand-footer {
                margin-top: 36px;
                font-size: .85rem;
                color: var(--brand-magenta);
                letter-spacing: .06em;
                text-transform: uppercase;
            }
        </style>
    </head>
    <body>
        <div class="brand">
            <img class="brand-logo" src="{{ asset('images/trava-salon-logo.png') }}" alt="Trava Salon">
            <div class="brand-rule"></div>
            <p class="brand-caption">Run the floor, not the paperwork. Billing, bookings, stock and staff for your salon, in one place.</p>
            <div class="brand-footer">by Travansoft</div>
        </div>
    </body>
</html>
