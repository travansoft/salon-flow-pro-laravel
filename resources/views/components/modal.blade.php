@props(['id', 'title', 'wide' => false])

<div class="modal" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog {{ $wide ? 'modal-dialog-wide' : '' }}">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                @if (old('_modal') === $id && $errors->any())
                    <div class="sfp-alert-error">
                        @foreach ($errors->all() as $message)
                            <div>{{ $message }}</div>
                        @endforeach
                    </div>
                @endif

                {{ $slot }}
            </div>
        </div>
    </div>
</div>
