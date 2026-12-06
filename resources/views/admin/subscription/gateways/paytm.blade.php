<div class="sfp-card">
    <p id="checkout-status" style="margin:0 0 12px;color:#66736F">Opening the secure Paytm payment window&hellip;</p>
    <button type="button" id="reopen-checkout" class="sfp-btn-primary" style="display:none">Open payment window</button>
</div>

    <script>
        function startPaytmCheckout() {
            var status = document.getElementById('checkout-status');
            var reopen = document.getElementById('reopen-checkout');
            var config = {
                root: '',
                flow: 'DEFAULT',
                data: {
                    orderId: @json($order_id),
                    token: @json($token),
                    tokenType: 'TXN_TOKEN',
                    amount: @json($amount)
                },
                handler: {
                    notifyMerchant: function (eventName) {
                        if (eventName === 'APP_CLOSED') {
                            status.textContent = 'Checking your payment status…';
                            document.getElementById('return-form').submit();
                        }
                    }
                }
            };

            if (!window.Paytm || !window.Paytm.CheckoutJS) {
                status.textContent = 'The payment window could not be loaded. Please go back and try again.';
                return;
            }

            function open() {
                window.Paytm.CheckoutJS.init(config).then(function () {
                    window.Paytm.CheckoutJS.invoke();
                    reopen.style.display = 'inline-block';
                }).catch(function () {
                    status.textContent = 'The payment window could not be opened. Please go back and try again.';
                });
            }

            reopen.addEventListener('click', open);
            window.Paytm.CheckoutJS.onLoad(open);
        }
    </script>
    <script src="{{ $script_url }}" crossorigin="anonymous" onload="startPaytmCheckout()"></script>
