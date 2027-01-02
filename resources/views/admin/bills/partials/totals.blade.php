<div style="display:flex;justify-content:space-between;font-size:13.5px;color:#66736F;padding-top:4px">
    <span>Subtotal</span>
    <span id="bill-subtotal" class="sfp-mono">&#8377;0.00</span>
</div>
<div id="bill-membership-note" style="display:none;font-size:12.5px;color:#0E6E5C;padding-top:4px"></div>
<div id="bill-discount-row" style="display:none;justify-content:space-between;font-size:13.5px;color:#A8506B;padding-top:4px">
    <span>Discount</span>
    <span id="bill-discount-amount" class="sfp-mono">&minus;&#8377;0.00</span>
</div>
<div style="display:flex;justify-content:space-between;font-size:13.5px;color:#66736F;padding-top:4px">
    <span>Taxable value</span>
    <span id="bill-taxable" class="sfp-mono">&#8377;0.00</span>
</div>
<div style="font-size:12px;color:#94A19D;padding-top:2px">{{ $pricesIncludeGst ? 'Prices include GST.' : 'GST is added on top of prices.' }}</div>
<div id="bill-cgst-row" style="display:flex;justify-content:space-between;font-size:13.5px;color:#66736F;padding-top:4px">
    <span>CGST</span>
    <span id="bill-cgst" class="sfp-mono">&#8377;0.00</span>
</div>
<div id="bill-sgst-row" style="display:flex;justify-content:space-between;font-size:13.5px;color:#66736F;padding-top:4px">
    <span>SGST</span>
    <span id="bill-sgst" class="sfp-mono">&#8377;0.00</span>
</div>
<div id="bill-igst-row" style="display:none;justify-content:space-between;font-size:13.5px;color:#66736F;padding-top:4px">
    <span>IGST</span>
    <span id="bill-igst" class="sfp-mono">&#8377;0.00</span>
</div>
<div style="display:flex;justify-content:space-between;align-items:baseline;padding-top:16px;margin-top:8px;border-top:1px solid #EDF1F0">
    <span style="font-size:15px">Total</span>
    <span id="bill-total" class="sfp-heading" style="font-size:26px">&#8377;0.00</span>
</div>
