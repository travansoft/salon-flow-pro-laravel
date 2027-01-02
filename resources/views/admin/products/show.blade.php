@extends('layouts.admin')

@section('title', $product->name)

@section('content')
    @php
        $isLowStock = $product->quantity_on_hand <= $product->reorder_level;
    @endphp

    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">{{ $product->name }}</h1>
            <p class="sfp-page-subtitle">
                {{ $product->category?->name ?: 'Uncategorised' }}
                @if ($product->sku)
                    &middot; SKU <span class="sfp-mono">{{ $product->sku }}</span>
                @endif
            </p>
        </div>
    </div>

    <div class="sfp-card" style="margin-bottom:16px">
        <div style="display:flex;align-items:center;gap:28px;flex-wrap:wrap">
            <div>
                <div class="sfp-label" style="margin-bottom:6px">On hand</div>
                <div class="sfp-mono" style="font-size:20px">
                    <span class="sfp-stock-dot {{ $isLowStock ? 'sfp-stock-dot-low' : '' }}"></span>{{ Format::quantity($product->quantity_on_hand, $product->unit) }}
                </div>
            </div>
            <div>
                <div class="sfp-label" style="margin-bottom:6px">Reorder at</div>
                <div class="sfp-mono" style="font-size:20px">{{ Format::quantity($product->reorder_level, $product->unit) }}</div>
            </div>
            <div>
                <div class="sfp-label" style="margin-bottom:6px">Status</div>
                @if ($product->is_active)
                    <span class="sfp-pill sfp-pill-green">Active</span>
                @else
                    <span class="sfp-pill sfp-pill-neutral">Disabled</span>
                @endif
            </div>
        </div>
    </div>

    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:16px">
        @can('inventory.edit')
            <button type="button" class="sfp-btn-outline" data-bs-toggle="modal" data-bs-target="#stockCountModal">Adjust count</button>
            <button type="button" class="sfp-btn-outline" data-bs-toggle="modal" data-bs-target="#stockAdjustmentModal">Write off / manual adjust</button>
        @endcan
        @can('inventory.create')
            <a href="{{ $tenantUrl->route('stockPurchases.create') }}?product={{ $product->id }}" class="sfp-btn-outline">Record a purchase</a>
        @endcan
        @can('inventory.edit')
            <a href="{{ $tenantUrl->route('products.edit', $product) }}" class="sfp-btn-outline">Edit product</a>
        @endcan
    </div>

    @can('inventory.edit')
        @php
            $countHasErrors = $errors->has('counted_quantity');
            $adjustHasErrors = $errors->hasAny(['type', 'quantity_delta', 'reason']);
        @endphp

        <div class="modal {{ $countHasErrors ? 'show' : '' }}" id="stockCountModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ $tenantUrl->route('products.stockCounts.store', $product) }}" method="POST">
                        @csrf

                        <div class="modal-header">
                            <h5 class="modal-title">Adjust count</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body">
                            <p style="font-size:13px;color:#66736F;margin:0 0 12px">Stock used in bills is only an estimate. Enter what is actually on the shelf and the system figure is reset to it. A count never counts as a purchase.</p>

                            <div class="sfp-field">
                                <label class="sfp-label">Counted quantity ({{ $product->unit }})</label>
                                <input type="number" step="0.01" min="0" name="counted_quantity" class="sfp-input" value="{{ old('counted_quantity') }}">
                                @error('counted_quantity')
                                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="sfp-btn-outline" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="sfp-btn-primary">Save count</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal {{ $adjustHasErrors ? 'show' : '' }}" id="stockAdjustmentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ $tenantUrl->route('products.stockAdjustments.store', $product) }}" method="POST">
                        @csrf

                        <div class="modal-header">
                            <h5 class="modal-title">Write off or adjust stock</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body">
                            <div class="sfp-split-2">
                                <div class="sfp-field">
                                    <label class="sfp-label">Type</label>
                                    <select name="type" class="sfp-select">
                                        <option value="expired" @selected(old('type') === 'expired')>Write off: expired</option>
                                        <option value="damaged" @selected(old('type') === 'damaged')>Write off: damaged</option>
                                        <option value="manual" @selected(old('type') === 'manual')>Manual adjustment (+ / -)</option>
                                    </select>
                                    @error('type')
                                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="sfp-field">
                                    <label class="sfp-label">Quantity</label>
                                    <input type="number" step="0.01" name="quantity_delta" class="sfp-input" value="{{ old('quantity_delta') }}" placeholder="Write-off: positive amount. Manual: e.g. -5 or 10">
                                    @error('quantity_delta')
                                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="sfp-field">
                                <label class="sfp-label">Reason</label>
                                <input type="text" name="reason" class="sfp-input" value="{{ old('reason') }}" placeholder="Required for manual adjustments">
                                @error('reason')
                                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="sfp-btn-outline" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="sfp-btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <h2 class="sfp-card-title">Stock history</h2>
    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:1fr 1.4fr 1.6fr 1fr 1fr">
            <span>Change</span>
            <span>Type</span>
            <span>Reason</span>
            <span>By</span>
            <span>Date</span>
        </div>
        @forelse ($product->stockAdjustments()->latest('id')->get() as $adjustment)
            <div class="sfp-table-row" style="grid-template-columns:1fr 1.4fr 1.6fr 1fr 1fr">
                <span class="sfp-mono" style="font-size:13px">{{ $adjustment->quantity_delta > 0 ? '+' : '' }}{{ Format::quantity($adjustment->quantity_delta, $product->unit) }}</span>
                <span style="font-size:13.5px">{{ $adjustment->type->label() }}</span>
                <span style="font-size:13.5px;color:#66736F">{{ $adjustment->reason }}</span>
                <span style="font-size:13.5px;color:#66736F">{{ $adjustment->adjustedBy?->name ?? '—' }}</span>
                <span style="font-size:13.5px;color:#66736F">{{ $adjustment->created_at->format(Format::DateTimeFormat) }}</span>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns:1fr">
                <span style="color:#94A19D;font-size:13.5px">No stock movements recorded.</span>
            </div>
        @endforelse
    </div>
@endsection
