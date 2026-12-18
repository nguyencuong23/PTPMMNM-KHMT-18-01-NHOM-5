@props(['message', 'error' => false])

<div class="toast-slot" data-toast>
    <div @class(['toast', 'toast-error' => $error])>
        <p role="{{ $error ? 'alert' : 'status' }}">{{ $message }}</p>
        <button class="toast-close" type="button" aria-label="Đóng thông báo" data-toast-close hidden></button>
    </div>
</div>

@once('toast-script')
    <script src="{{ asset('toast.js') }}" defer></script>
@endonce
