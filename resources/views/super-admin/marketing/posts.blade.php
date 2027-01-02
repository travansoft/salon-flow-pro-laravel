@extends('layouts.super-admin')

@section('title', 'Posts')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Posts</h1>
            <p class="sfp-page-subtitle">Link visits and sign-ups for each promotion post. Test salons are left out of the sign-ups.</p>
            @if(! $countingVisits)
                <p class="sfp-page-subtitle">Link visits are not being counted. Switch on Link visit count in Marketing.</p>
            @endif
        </div>
        <div>
            <a href="{{ $superAdminUrl->route('superAdmin.marketing.show') }}" class="sfp-btn-outline">Back to Marketing</a>
        </div>
    </div>

    <form action="{{ $superAdminUrl->route('superAdmin.marketing.posts') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
        <input type="date" name="from" class="sfp-input" style="max-width: 170px;" aria-label="From" value="{{ $from }}">
        <input type="date" name="to" class="sfp-input" style="max-width: 170px;" aria-label="To" value="{{ $to }}">
        <button type="submit" class="sfp-btn-outline">Filter</button>
    </form>

    @error('to')
        <p class="sfp-invalid-feedback">{{ $message }}</p>
    @enderror

    <div class="sfp-card">
        <div class="sfp-card-title">Total per post</div>
        @include('super-admin.marketing.postsTable', ['lines' => $totals, 'dated' => false, 'columns' => '1.2fr 1.4fr 2fr repeat(5, 0.8fr)'])
    </div>

    <div class="sfp-card">
        <div class="sfp-card-title">By date</div>
        @include('super-admin.marketing.postsTable', ['lines' => $rows, 'dated' => true, 'columns' => '1fr 1.2fr 1.4fr 2fr repeat(5, 0.8fr)'])
    </div>
@endsection
