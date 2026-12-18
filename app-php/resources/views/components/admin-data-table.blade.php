@props([
    'id' => 'admin-table',
    'searchAction',
    'searchValue' => '',
    'searchPlaceholder' => 'Tìm kiếm...',
    'searchInputId' => 'table-search',
    'searchLabel' => 'Tìm kiếm',
    'resetUrl',
    'hasServerFilters' => false,
    'templateUrl' => null,
    'importUrl' => null,
    'importModal' => false,
    'importInlineAction' => null,
    'exportUrl' => null,
    'tableClass' => '',
    'empty' => false,
])

@pushOnce('scripts')
    <link rel="stylesheet" href="{{ asset('admin-table.css') }}?v={{ filemtime(public_path('admin-table.css')) }}">
    <script defer src="{{ asset('admin-table.js') }}?v={{ filemtime(public_path('admin-table.js')) }}"></script>
@endPushOnce

<div
    class="admin-panel admin-table-panel adt-panel"
    data-adt-root
    data-adt-id="{{ $id }}"
    data-reset-url="{{ $resetUrl }}"
    data-has-server-filters="{{ $hasServerFilters ? 'true' : 'false' }}"
>
    {{-- Top Tabs / Summary + Icon-Button Action Toolbar --}}
    <div class="adt-toolbar">
        <div class="adt-toolbar-left">
            {{ $tabs ?? '' }}
        </div>

        <div class="adt-toolbar-right">
            <form
                class="adt-search-form"
                method="GET"
                action="{{ $searchAction }}"
                role="search"
                data-search-form
            >
                {{ $searchHidden ?? '' }}
                <div class="adt-search-box">
                    <label class="sr-only" for="{{ $searchInputId }}">{{ $searchLabel }}</label>
                    <svg class="adt-search-ico" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input
                        id="{{ $searchInputId }}"
                        name="q"
                        type="search"
                        value="{{ $searchValue }}"
                        placeholder="{{ $searchPlaceholder }}"
                        autocomplete="off"
                    >
                    <button
                        class="adt-icon-btn adt-btn-search"
                        type="submit"
                        title="Tìm kiếm"
                        aria-label="Tìm kiếm"
                    >
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                    </button>
                </div>
            </form>

            <div class="adt-icon-actions" role="toolbar" aria-label="Công cụ bảng dữ liệu">
                {{-- Clear Filters (Rose/Error color) --}}
                <button
                    type="button"
                    class="adt-icon-btn adt-btn-clear"
                    data-adt-clear
                    data-clear-filters
                    title="Xóa lọc"
                    aria-label="Xóa lọc"
                >
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13.013 3H2l8 9.46V19l4 2v-8.54l.9-1.055"/>
                        <path d="m22 3-5 5"/>
                        <path d="m17 3 5 5"/>
                    </svg>
                    <span class="sr-only">Xóa lọc</span>
                </button>

                {{-- Download Sample Template (Amber color) --}}
                @if ($templateUrl)
                    <a
                        class="adt-icon-btn adt-btn-template"
                        href="{{ $templateUrl }}"
                        title="Tải file Excel import mẫu (.xlsx)"
                        aria-label="Tải file import mẫu"
                    >
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/>
                            <path d="M14 2v6h6"/>
                            <path d="M12 18v-6"/>
                            <path d="m9 15 3 3 3-3"/>
                        </svg>
                    </a>
                @endif

                {{-- Import Excel (Emerald color) --}}
                @if ($importInlineAction)
                    <form
                        class="adt-inline-import"
                        method="POST"
                        action="{{ $importInlineAction }}"
                        enctype="multipart/form-data"
                        data-adt-import-form
                    >
                        @csrf
                        <input
                            type="file"
                            name="file"
                            accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                            class="sr-only"
                            data-adt-import-input
                            aria-label="Chọn tệp Excel hoặc CSV để nhập"
                        >
                        <button
                            type="button"
                            class="adt-icon-btn adt-btn-import"
                            data-adt-import-trigger
                            title="Import từ file Excel / CSV"
                            aria-label="Import Excel"
                        >
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" x2="12" y1="3" y2="15"/>
                            </svg>
                        </button>
                    </form>
                @elseif ($importUrl)
                    <a
                        class="adt-icon-btn adt-btn-import"
                        href="{{ $importUrl }}"
                        @if ($importModal) data-editor @endif
                        title="Import từ file Excel / CSV"
                        aria-label="Import Excel"
                    >
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" x2="12" y1="3" y2="15"/>
                        </svg>
                    </a>
                @endif

                {{-- Export Excel (Deep Emerald / Primary Solid color) --}}
                @if ($exportUrl)
                    <a
                        class="adt-icon-btn adt-btn-export"
                        href="{{ $exportUrl }}"
                        title="Export dữ liệu ra file Excel (.xlsx)"
                        aria-label="Export Excel"
                    >
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" x2="12" y1="15" y2="3"/>
                        </svg>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Live Filter Status Strip --}}
    <div class="adt-filter-banner" data-adt-status hidden>
        <span data-adt-status-text></span>
    </div>

    @if ($empty)
        {{ $emptyState ?? '' }}
    @else
        <div class="table-scroll adt-scroll" {{ $attributes }}>
            <table class="data-table adt-table {{ $tableClass }}" data-adt-table>
                <thead>
                    <tr class="adt-head-row">
                        {{ $head }}
                    </tr>
                    @isset($filters)
                        <tr class="adt-filter-row">
                            {{ $filters }}
                        </tr>
                    @endisset
                </thead>
                <tbody data-adt-tbody>
                    {{ $body }}
                </tbody>
            </table>
        </div>

        <div class="empty-state adt-client-empty" data-adt-empty hidden>
            <h2>Không có dòng nào khớp bộ lọc cột</h2>
            <p class="muted">Hãy thay đổi từ khóa lọc hoặc bấm nút Xóa bộ lọc.</p>
            <button type="button" class="button button-outline" data-adt-clear>Xóa bộ lọc</button>
        </div>

        {{ $footer ?? '' }}
    @endif
</div>
