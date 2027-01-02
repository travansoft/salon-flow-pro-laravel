<script>
// The figures come from the server so the screen shows exactly what will be saved.
window.billTotals = function (url, csrfToken, buildPayload) {
    const element = (id) => document.getElementById(id);
    const money = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const discountInput = element('bill-discount');
    const discountButtons = [element('bill-discount-mode-percent'), element('bill-discount-mode-amount')];
    let timer = null;
    let latest = 0;

    function setDiscountLocked(locked) {
        discountInput.disabled = locked;
        discountButtons.forEach((button) => { button.disabled = locked; });
    }

    function show(totals) {
        const value = (key) => totals ? money(totals[key]) : '—';
        const interState = totals !== null && Number(totals.igst_amount) > 0;
        const membership = totals?.membership;

        element('bill-taxable').textContent = value('taxable_amount');
        element('bill-cgst').textContent = value('cgst_amount');
        element('bill-sgst').textContent = value('sgst_amount');
        element('bill-igst').textContent = value('igst_amount');
        element('bill-total').textContent = value('total');
        element('bill-cgst-row').style.display = interState ? 'none' : 'flex';
        element('bill-sgst-row').style.display = interState ? 'none' : 'flex';
        element('bill-igst-row').style.display = interState ? 'flex' : 'none';
        element('bill-discount-row').style.display = totals && Number(totals.discount_amount) > 0 ? 'flex' : 'none';
        element('bill-discount-amount').textContent = '−' + value('discount_amount');

        element('bill-membership-note').style.display = membership ? 'block' : 'none';
        element('bill-membership-note').textContent = membership
            ? `${membership.plan_name} membership: ${Number(membership.percent)}% off included in the discount (${money(membership.amount)}).`
                + (membership.blocks_manual_discount ? ' This plan does not combine with other discounts.' : '')
            : '';
        setDiscountLocked(Boolean(membership?.blocks_manual_discount));
    }

    async function load(request) {
        const payload = buildPayload();
        let totals = null;

        if (payload.items.length === 0) {
            totals = { discount_amount: 0, taxable_amount: 0, cgst_amount: 0, sgst_amount: 0, igst_amount: 0, total: 0, membership: null };
        } else {
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify(payload),
                });
                totals = response.ok ? await response.json() : null;
            } catch (error) {
                totals = null;
            }
        }

        if (request === latest) {
            show(totals);
        }
    }

    return {
        refresh(subtotal) {
            element('bill-subtotal').textContent = money(subtotal);
            clearTimeout(timer);
            const request = ++latest;
            timer = setTimeout(() => load(request), 250);
        },
    };
};
</script>
