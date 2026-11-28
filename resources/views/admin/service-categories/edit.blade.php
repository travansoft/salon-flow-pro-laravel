@extends('layouts.admin')

@section('title', 'Edit Category')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Edit {{ $category->name }}</h1>
            <p class="sfp-page-subtitle">Renaming a category updates it everywhere it's used.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $tenantUrl->route('serviceCategories.update', $category) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">Name</label>
                <input type="text" name="name" class="sfp-input" value="{{ old('name', $category->name) }}">
                @error('name')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Type</label>
                <select name="type" class="sfp-select">
                    @foreach (\App\Enums\CatalogItemType::cases() as $itemType)
                        <option value="{{ $itemType->value }}" @selected(old('type', $category->type->value) === $itemType->value)>{{ $itemType->label() }}</option>
                    @endforeach
                </select>
                <p style="font-size:12.5px;color:#66736F;margin:6px 0 0">Product categories (e.g. aftercare shampoo) are billed like services but count towards the separate product target.</p>
                @error('type')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field" style="display:flex;align-items:center;gap:10px;margin-bottom:18px">
                <input type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $category->is_active))>
                <label class="sfp-label" for="is_active" style="margin-bottom:0">Active</label>
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $tenantUrl->route('serviceCategories.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
