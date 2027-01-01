<div id="consent-banner" class="consent-banner" role="dialog" aria-label="Cookie consent" hidden>
    <p>{{ $analytics['text'] }} <a href="{{ $analytics['policy_url'] }}">Privacy policy</a></p>
    <div>
        <button type="button" class="btn" data-consent="accepted">{{ $analytics['accept_label'] }}</button>
        <button type="button" class="btn btn-outline" data-consent="rejected">{{ $analytics['reject_label'] }}</button>
    </div>
</div>
<script>
    (function () {
        var ids = { ga: @json($analytics['ga']), clarity: @json($analytics['clarity']) };
        var serverEvents = @json(session('analytics_events', []));
        var storageKey = 'trava_consent';
        var loaded = false;

        function addScript(src) {
            var script = document.createElement('script');
            script.async = true;
            script.src = src;
            document.head.appendChild(script);
        }

        // Only campaign parameters are kept, so nothing else in an address is ever sent.
        function cleanAddress() {
            var kept = new URLSearchParams();
            new URLSearchParams(location.search).forEach(function (value, key) {
                if (key.indexOf('utm_') === 0) {
                    kept.set(key, value);
                }
            });
            var query = kept.toString();

            return location.origin + location.pathname + (query ? '?' + query : '');
        }

        function track(name, params) {
            if (loaded && ids.ga) {
                window.gtag('event', name, params);
            }
        }

        function load() {
            loaded = true;

            if (ids.ga) {
                window.dataLayer = window.dataLayer || [];
                window.gtag = function () { window.dataLayer.push(arguments); };
                window.gtag('js', new Date());
                window.gtag('config', ids.ga, { page_location: cleanAddress() });
                addScript('https://www.googletagmanager.com/gtag/js?id=' + ids.ga);
            }

            if (ids.clarity) {
                window.clarity = window.clarity || function () { (window.clarity.q = window.clarity.q || []).push(arguments); };
                window.clarity('consent');
                addScript('https://www.clarity.ms/tag/' + ids.clarity);
            }

            serverEvents.forEach(function (event) { track(event.name, event.params); });
        }

        var banner = document.getElementById('consent-banner');
        var choice = null;
        try { choice = localStorage.getItem(storageKey); } catch (error) {}

        if (choice === 'accepted') {
            load();
        } else if (choice !== 'rejected') {
            banner.hidden = false;
        }

        banner.querySelectorAll('[data-consent]').forEach(function (button) {
            button.addEventListener('click', function () {
                banner.hidden = true;
                try { localStorage.setItem(storageKey, button.dataset.consent); } catch (error) {}

                if (button.dataset.consent === 'accepted') {
                    load();
                }
            });
        });

        document.addEventListener('click', function (event) {
            var link = event.target.closest('a');

            if (!link) {
                return;
            }

            if (link.dataset.event === 'trial_click') {
                track('trial_click', { position: link.dataset.position, plan: link.dataset.plan || 'none' });
            }

            if (link.dataset.event === 'buy_click') {
                track('buy_click', { plan: link.dataset.plan, billing: new URL(link.href).searchParams.get('billing') || 'monthly' });
            }

            var href = link.getAttribute('href') || '';
            var method = href.indexOf('tel:') === 0 ? 'phone'
                : href.indexOf('mailto:') === 0 ? 'email'
                : href.indexOf('https://wa.me/') === 0 ? 'whatsapp'
                : null;

            if (method) {
                track('contact_click', { method: method });
            }
        });
    })();
</script>
