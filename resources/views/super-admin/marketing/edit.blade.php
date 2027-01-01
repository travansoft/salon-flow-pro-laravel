@extends('layouts.super-admin')

@section('title', "Edit {$definition['title']}")

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Edit {{ $definition['title'] }}</h1>
            <p class="sfp-page-subtitle">{{ $definition['help'] }}</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.marketing.update', ['group' => $group]) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings->enabled($group) ? '1' : '0') === '1')>
                    Switched on
                </label>
            </div>

            @foreach($definition['fields'] as $name => $field)
                <div class="sfp-field">
                    <label class="sfp-label" for="{{ $name }}">{{ $field['label'] }}</label>

                    @if($field['type'] === 'textarea')
                        <textarea id="{{ $name }}" name="{{ $name }}" class="sfp-input" rows="3">{{ old($name, $settings->saved($group, $name)) }}</textarea>
                    @elseif($field['type'] === 'secret')
                        <input id="{{ $name }}" type="password" name="{{ $name }}" class="sfp-input" autocomplete="new-password" placeholder="{{ $settings->saved($group, $name) ? 'Saved. Leave empty to keep it' : '' }}">
                    @elseif($field['type'] === 'key_file')
                        <input id="{{ $name }}" type="file" name="{{ $name }}" class="sfp-input" accept=".json,application/json">
                        @if($settings->saved($group, $name))
                            <span class="sfp-list-sub">Saved. Choose a file only to replace it.</span>
                        @endif
                    @elseif($field['type'] === 'salons')
                        @foreach($salons as $salon)
                            <label style="display: block;">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $salon->id }}" @checked(in_array($salon->id, old($name, json_decode($settings->saved($group, $name) ?? '[]', true))))>
                                {{ $salon->name }} ({{ $salon->slug }})
                            </label>
                        @endforeach
                    @elseif($field['type'] === 'time')
                        <input id="{{ $name }}" type="time" name="{{ $name }}" class="sfp-input" value="{{ old($name, $settings->syncTime()) }}">
                    @else
                        <input id="{{ $name }}" type="text" name="{{ $name }}" class="sfp-input" value="{{ old($name, $settings->saved($group, $name)) }}">
                    @endif

                    <span class="sfp-list-sub">{{ $field['help'] }}</span>
                    @error($name)
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            @endforeach

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $superAdminUrl->route('superAdmin.marketing.show') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
