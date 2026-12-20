@props(['name', 'label', 'type' => 'text', 'autocomplete', 'hint' => null, 'value' => null])
@php($inputValue = old($name, $value))

<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="field-control">
        <svg class="auth-field-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            @if ($type === 'password')
                <rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>
            @elseif ($type === 'email')
                <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 7.3 5.8a2 2 0 0 0 2.4 0L20.5 7"/>
            @else
                <circle cx="12" cy="8" r="3.5"/><path d="M5 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1"/>
            @endif
        </svg>
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
            @if ($type !== 'password' && is_string($inputValue)) value="{{ $inputValue }}" @endif
            @if ($errors->has($name)) aria-invalid="true" @endif
            @if ($hint || $errors->has($name)) aria-describedby="{{ trim(($hint ? $name.'-hint ' : '').($errors->has($name) ? $name.'-error' : '')) }}" @endif
            {{ $attributes }} required>
        @if ($type === 'password')
            <button class="password-toggle" type="button" aria-controls="{{ $name }}"
                aria-label="{{ $name === 'password_confirmation' ? 'Hiện mật khẩu xác nhận' : 'Hiện mật khẩu' }}"
                data-hide-label="{{ $name === 'password_confirmation' ? 'Ẩn mật khẩu xác nhận' : 'Ẩn mật khẩu' }}"
                aria-pressed="false" hidden>
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/>
                    <circle cx="12" cy="12" r="2.5"/>
                    <path class="password-toggle-slash" d="m3 3 18 18"/>
                </svg>
            </button>
            @pushOnce('scripts')
                <script src="{{ asset('password-toggle.js') }}" defer></script>
            @endPushOnce
        @endif
    </div>
    @if ($hint)
        <small id="{{ $name }}-hint">{{ $hint }}</small>
    @endif
    @error($name)
        <small class="error" id="{{ $name }}-error" role="alert">{{ $message }}</small>
    @enderror
</div>
