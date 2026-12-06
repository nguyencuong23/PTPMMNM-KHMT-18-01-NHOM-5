@props(['name', 'label', 'type' => 'text', 'autocomplete', 'hint' => null, 'value' => null])
@php($inputValue = old($name, $value))

<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="field-control">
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
