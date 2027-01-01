<script>
    (function () {
        var source = @json(session('signup_source', []));

        document.addEventListener('click', function (event) {
            var link = event.target.closest('a');

            if (!link || link.origin !== location.origin || !/\/(register|pricing)$/.test(link.pathname)) {
                return;
            }

            var target = new URL(link.href);
            Object.keys(source).forEach(function (key) { target.searchParams.set(key, source[key]); });
            link.href = target.toString();
        }, true);
    })();
</script>
