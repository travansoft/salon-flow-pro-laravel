<div class="sfp-split-2">
    <div class="sfp-field">
        <label class="sfp-label">Name *</label>
        <input type="text" name="name" class="sfp-input" value="{{ old('name', $plan?->name) }}">
        @error('name')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>

    <div class="sfp-field">
        <label class="sfp-label">Slug *</label>
        <input type="text" name="slug" class="sfp-input" value="{{ old('slug', $plan?->slug) }}" placeholder="e.g. growth">
        @error('slug')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="sfp-split-2">
    <div class="sfp-field">
        <label class="sfp-label">Monthly price (&#8377;) *</label>
        <input type="number" step="0.01" min="0" name="price_monthly" class="sfp-input" value="{{ old('price_monthly', $plan?->price_monthly) }}">
        @error('price_monthly')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>

    <div class="sfp-field">
        <label class="sfp-label">Annual price (&#8377;)</label>
        <input type="number" step="0.01" min="0" name="price_yearly" class="sfp-input" value="{{ old('price_yearly', $plan?->price_yearly) }}">
        @error('price_yearly')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="sfp-split-2">
    <div class="sfp-field">
        <label class="sfp-label">Extra branch price (&#8377;/month)</label>
        <input type="number" step="0.01" min="0" name="extra_branch_price" class="sfp-input" value="{{ old('extra_branch_price', $plan?->extra_branch_price) }}">
        @error('extra_branch_price')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>

    <div class="sfp-field">
        <label class="sfp-label">Sort order</label>
        <input type="number" min="0" name="sort_order" class="sfp-input" value="{{ old('sort_order', $plan?->sort_order ?? 0) }}">
        @error('sort_order')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="sfp-split-2">
    <div class="sfp-field">
        <label class="sfp-label">Max users *</label>
        <input type="number" min="1" name="max_users" class="sfp-input" value="{{ old('max_users', $plan?->max_users) }}">
        @error('max_users')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>

    <div class="sfp-field">
        <label class="sfp-label">Max branches *</label>
        <input type="number" min="1" name="max_branches" class="sfp-input" value="{{ old('max_branches', $plan?->max_branches) }}">
        @error('max_branches')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="sfp-card-title" style="margin-top: 24px;">Features</div>
<div class="sfp-field">
    @foreach ($features as $feature)
        <div class="form-check">
            <input type="checkbox" name="features[]" value="{{ $feature->value }}" class="form-check-input" @checked(in_array($feature->value, old('features', $plan?->features ?? []), true))>
            <label class="form-check-label">{{ $feature->label() }}</label>
        </div>
    @endforeach
    @error('features.*')
        <span class="sfp-invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="sfp-field form-check">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $plan?->is_active ?? true))>
    <label class="form-check-label sfp-label" style="display: inline; text-transform: none; letter-spacing: normal;">Active (available to new subscriptions)</label>
</div>

<div class="sfp-field form-check">
    <input type="hidden" name="is_featured" value="0">
    <input type="checkbox" name="is_featured" value="1" class="form-check-input" @checked(old('is_featured', $plan?->is_featured ?? false))>
    <label class="form-check-label sfp-label" style="display: inline; text-transform: none; letter-spacing: normal;">Mark as most popular (shown on the pricing page; only one plan can be featured)</label>
</div>

<div class="sfp-form-actions">
    <button type="submit" class="sfp-btn-primary">Save</button>
</div>
