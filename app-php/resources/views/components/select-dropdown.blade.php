@props([
    'id' => null,
    'name' => null,
    'value' => '',
    'options' => [],
    'searchable' => false,
    'searchPlaceholder' => 'Tìm kiếm...',
    'searchLabel' => 'Tìm kiếm lựa chọn',
    'listLabel' => 'Danh sách lựa chọn',
    'emptyText' => 'Không tìm thấy lựa chọn phù hợp.',
    'invalid' => false,
    'describedBy' => null,
    'autofocus' => false,
    'inputAttrs' => [],
])

@php
    $normalizedValue = (string) ($value ?? '');
    $selectedOption = collect($options)->first(
        fn (array $opt): bool => (string) ($opt['value'] ?? '') === $normalizedValue
    ) ?? ($options[0] ?? ['value' => '', 'label' => '']);
    $selectedLabel = (string) ($selectedOption['label'] ?? '');
@endphp

<div data-category-picker {{ $attributes->class(['cat-select']) }}>
    <input
        type="hidden"
        @if ($id) id="{{ $id }}" @endif
        @if ($name) name="{{ $name }}" @endif
        value="{{ $normalizedValue }}"
        data-category-value
        @foreach ($inputAttrs as $attr => $attrValue)
            {{ $attr }}="{{ $attrValue }}"
        @endforeach
    >
    <button
        type="button"
        @if ($id) id="{{ $id }}_trigger" @endif
        class="cat-select-trigger"
        aria-haspopup="listbox"
        aria-expanded="false"
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($autofocus) autofocus @endif
        data-category-trigger
    >
        <span data-category-label>{{ $selectedLabel }}</span>
        <svg class="cat-select-chevron" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m6 9 6 6 6-6"/>
        </svg>
    </button>
    <div class="cat-select-menu" data-category-menu hidden>
        @if ($searchable)
            <div class="cat-select-search-wrap">
                <input
                    type="search"
                    class="cat-select-search"
                    autocomplete="off"
                    placeholder="{{ $searchPlaceholder }}"
                    aria-label="{{ $searchLabel }}"
                    data-category-search
                >
            </div>
        @endif
        <ul class="cat-select-list" role="listbox" aria-label="{{ $listLabel }}" data-category-list>
            @foreach ($options as $option)
                @php
                    $optValue = (string) ($option['value'] ?? '');
                    $optLabel = (string) ($option['label'] ?? '');
                    $optSearch = (string) ($option['search'] ?? mb_strtolower($optLabel, 'UTF-8'));
                    $isSelected = $optValue === $normalizedValue;
                @endphp
                <li
                    role="option"
                    class="cat-select-option"
                    data-category-option
                    data-value="{{ $optValue }}"
                    data-label="{{ $optLabel }}"
                    data-search="{{ $optSearch }}"
                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                >
                    <span>{{ $optLabel }}</span>
                    <span class="cat-select-check" aria-hidden="true">✓</span>
                </li>
            @endforeach
        </ul>
        @if ($searchable)
            <p class="cat-select-empty" data-category-empty hidden>{{ $emptyText }}</p>
        @endif
    </div>
</div>
