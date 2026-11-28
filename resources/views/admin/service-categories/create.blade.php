@extends('layouts.admin')

@section('title', 'Add Category')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Add category</h1>
            <p class="sfp-page-subtitle">New categories are available to pick when creating or editing a service.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $tenantUrl->route('serviceCategories.store') }}" method="POST">
            @csrf

            <div class="sfp-field">
                <label class="sfp-label">Name</label>
                <input type="text" name="name" class="sfp-input" value="{{ old('name') }}" placeholder="e.g. Hair">
                @error('name')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Type</label>
                <select name="type" class="sfp-select">
                    @foreach (\App\Enums\CatalogItemType::cases() as $itemType)
                        <option value="{{ $itemType->value }}" @selected(old('type', 'service') === $itemType->value)>{{ $itemType->label() }}</option>
                    @endforeach
                </select>
                <p style="font-size:12.5px;color:#66736F;margin:6px 0 0">Product categories (e.g. aftercare shampoo) are billed like services but count towards the separate product target.</p>
                @error('type')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $tenantUrl->route('serviceCategories.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
