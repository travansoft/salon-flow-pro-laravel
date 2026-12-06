<div class="sfp-card">
    <p style="margin:0 0 12px;color:#66736F">Redirecting you to Paytm to complete the payment&hellip;</p>

    <form id="paytm-redirect-form" action="{{ $action }}" method="POST">
        @foreach($fields as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach

        <noscript>
            <button type="submit" class="sfp-btn-primary">Continue to Paytm</button>
        </noscript>
    </form>

    <script>
        document.getElementById('paytm-redirect-form').submit();
    </script>
</div>
