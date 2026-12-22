@php
    $restrictStaff = (bool) old('restrict_staff', $service->restrict_staff ?? false);
    $selectedStaff = collect(old('staff_ids', isset($service) ? $service->staff->pluck('id') : []));
@endphp

<div id="eligible-staff-panel" data-service-only>
    <div class="sfp-card-title" style="margin-top: 24px;">Staff</div>
    <p style="color: #66736F; font-size: 13px; margin-top: -8px;">By default any staff member can be billed for this item. Turn this on only if you want to control who can perform or sell it.</p>

    <div class="form-check form-switch">
        <input type="hidden" name="restrict_staff" value="0">
        <input type="checkbox" name="restrict_staff" value="1" id="restrict-staff" class="form-check-input" role="switch" @checked($restrictStaff)>
        <label class="form-check-label" for="restrict-staff">Restrict to specific staff</label>
    </div>

    <div class="sfp-field" id="restrict-staff-list" @if(! $restrictStaff) style="display:none" @endif>
        <div class="d-flex gap-2 mb-2">
            <button type="button" class="sfp-btn-outline" id="staff-select-all">Select all</button>
            <button type="button" class="sfp-btn-outline" id="staff-clear">Clear</button>
        </div>
        @foreach ($staff as $staffMember)
            <div class="form-check">
                <input type="checkbox" name="staff_ids[]" value="{{ $staffMember->id }}" id="staff-{{ $staffMember->id }}" class="form-check-input restrict-staff-option" @checked($selectedStaff->contains($staffMember->id))>
                <label class="form-check-label" for="staff-{{ $staffMember->id }}">{{ $staffMember->name }}</label>
            </div>
        @endforeach
        @error('staff_ids')
            <span class="sfp-invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
</div>

<script>
    (function () {
        var toggle = document.getElementById('restrict-staff');
        var list = document.getElementById('restrict-staff-list');
        var options = function () { return document.querySelectorAll('.restrict-staff-option'); };

        toggle.addEventListener('change', function () {
            list.style.display = toggle.checked ? '' : 'none';
        });
        document.getElementById('staff-select-all').addEventListener('click', function () {
            options().forEach(function (box) { box.checked = true; });
        });
        document.getElementById('staff-clear').addEventListener('click', function () {
            options().forEach(function (box) { box.checked = false; });
        });
    })();
</script>
