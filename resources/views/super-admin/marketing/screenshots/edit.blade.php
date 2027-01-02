@extends('layouts.super-admin')

@section('title', "Edit {$screenshot['slot']->title()}")

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Edit {{ $screenshot['slot']->title() }}</h1>
            <p class="sfp-page-subtitle">Use sample data only: anyone can see this image.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.screenshots.update', ['slot' => $screenshot['slot']->value]) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label" for="caption">Caption</label>
                <input id="caption" type="text" name="caption" class="sfp-input" maxlength="200" value="{{ old('caption', $screenshot['caption']) }}">
                <span class="sfp-list-sub">Empty uses the standard caption.</span>
                @error('caption')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label" for="label">Plan label</label>
                <input id="label" type="text" name="label" class="sfp-input" maxlength="60" value="{{ old('label', $screenshot['label']) }}">
                <span class="sfp-list-sub">For example: Growth plan and above. Empty shows no label.</span>
                @error('label')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            @if(! $screenshot['slot']->isComputer())
                <div class="sfp-field">
                    <label class="sfp-label" for="order">Position</label>
                    <select id="order" name="order" class="sfp-input">
                        @foreach($positions as $position)
                            <option value="{{ $position }}" @selected((int) old('order', $screenshot['order']) === $position)>{{ $position }}</option>
                        @endforeach
                    </select>
                    <span class="sfp-list-sub">The other phone screens move to make room.</span>
                    @error('order')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            <div class="sfp-field">
                <label class="sfp-label" for="image">Replace image</label>
                <input id="image" type="file" name="image" class="sfp-input" accept="image/png">
                <span class="sfp-list-sub">PNG up to 1 MB, {{ $screenshot['slot']->isComputer() ? 'landscape, 1600 to 4000 pixels wide' : 'portrait, 800 to 2000 pixels wide' }}. Leave empty to keep the current image.</span>
                @error('image')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $superAdminUrl->route('superAdmin.marketing.show') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
