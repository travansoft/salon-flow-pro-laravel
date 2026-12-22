@php($plan ??= null)

<div class="sfp-split-2">
    <div class="sfp-field">
        <label class="sfp-label">Plan name</label>
        <input type="text" name="name" class="sfp-input" value="{{ old('name', $plan?->name) }}">
        @error('name')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>

    <div class="sfp-field">
        <label class="sfp-label">Fee</label>
        <input type="number" step="0.01" min="0" name="fee" class="sfp-input" value="{{ old('fee', $plan?->fee) }}">
        @error('fee')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="sfp-split-2">
    <div class="sfp-field">
        <label class="sfp-label">Duration (years)</label>
        <input type="number" min="1" max="20" name="duration_years" class="sfp-input" value="{{ old('duration_years', $plan?->duration_years ?? 1) }}">
        @error('duration_years')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>

    <div class="sfp-field">
        <label class="sfp-label">Member discount (%)</label>
        <input type="number" step="0.01" min="0" max="100" name="discount_percent" class="sfp-input" value="{{ old('discount_percent', $plan?->discount_percent) }}">
        @error('discount_percent')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="sfp-field">
    <div class="form-check">
        <input type="checkbox" name="applies_to_products" value="1" id="applies-to-products" class="form-check-input" @checked(old('applies_to_products', $plan?->applies_to_products))>
        <label class="form-check-label" for="applies-to-products">Discount also applies to products</label>
    </div>
    <div class="form-check">
        <input type="checkbox" name="stackable" value="1" id="stackable" class="form-check-input" @checked(old('stackable', $plan?->stackable))>
        <label class="form-check-label" for="stackable">Stacks with a manual bill discount</label>
    </div>
    <div class="form-check">
        <input type="checkbox" name="active" value="1" id="plan-active" class="form-check-input" @checked(old('active', $plan?->active ?? true))>
        <label class="form-check-label" for="plan-active">Active (can be assigned to clients)</label>
    </div>
</div>
