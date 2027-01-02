@extends('layouts.super-admin')

@section('title', 'Marketing')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Marketing</h1>
            <p class="sfp-page-subtitle">Website links, analytics and the daily results sheet. Changes apply straight away.</p>
        </div>
        <div>
            <a href="{{ $superAdminUrl->route('superAdmin.marketing.posts') }}" class="sfp-btn-outline">Posts</a>
        </div>
    </div>

    @include('super-admin.marketing.screenshots.card')

    @foreach($groups as $group => $definition)
        <div class="sfp-card">
            <div class="sfp-page-header">
                <div>
                    <div class="sfp-card-title">
                        {{ $definition['title'] }}
                        <span class="sfp-pill {{ $settings->enabled($group) ? 'sfp-pill-green' : 'sfp-pill-neutral' }}">{{ $settings->enabled($group) ? 'On' : 'Off' }}</span>
                    </div>
                    <p class="sfp-list-sub">{{ $definition['help'] }}</p>
                </div>
                <div class="sfp-card-actions">
                    <a href="{{ $superAdminUrl->route('superAdmin.marketing.edit', ['group' => $group]) }}" class="sfp-btn-outline">Edit</a>
                </div>
            </div>

            <div class="sfp-info-grid">
                @foreach($definition['fields'] as $name => $field)
                    <div>
                        <div class="sfp-info-label">{{ $field['label'] }}</div>
                        <div class="sfp-info-value">
                            @if(in_array($field['type'], ['secret', 'key_file']))
                                @if($settings->saved($group, $name))
                                    <span class="sfp-pill sfp-pill-green">Saved</span>
                                    <a href="{{ $superAdminUrl->route('superAdmin.marketing.edit', ['group' => $group]) }}" class="sfp-action-link">Replace</a>
                                    <form action="{{ $superAdminUrl->route('superAdmin.marketing.destroy', ['group' => $group, 'field' => $name]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sfp-btn-link-danger">Remove</button>
                                    </form>
                                @else
                                    <span class="sfp-pill sfp-pill-neutral">Not set</span>
                                @endif
                            @elseif($field['type'] === 'salons')
                                {{ $salons->whereIn('id', json_decode($settings->saved($group, $name) ?? '[]'))->pluck('name')->implode(', ') ?: 'None' }}
                            @elseif($field['type'] === 'time')
                                {{ $settings->syncTime() }}
                            @else
                                {{ $settings->saved($group, $name) ?? '—' }}
                            @endif
                        </div>
                    </div>
                @endforeach

                @if($group === 'sheet' && $settings->serviceAccountEmail())
                    <div>
                        <div class="sfp-info-label">Service account email</div>
                        <div class="sfp-info-value">{{ $settings->serviceAccountEmail() }}</div>
                        <div class="sfp-list-sub">Give this address access to the sheet (Editor), Analytics (Viewer) and Search Console (Restricted).</div>
                    </div>
                @endif
            </div>

            @include('super-admin.marketing.actions', ['group' => $group])
        </div>
    @endforeach
@endsection
