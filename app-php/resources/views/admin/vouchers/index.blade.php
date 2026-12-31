@extends('layouts.owner')

@section('title', 'Quản lý mã giảm giá')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
@endpush

@section('content')
    @php
        $baseParams = array_filter([
            'q' => $search !== '' ? $search : null,
            'type' => $typeFilter !== 'all' ? $typeFilter : null,
        ], fn ($v) => $v !== null);
        $hasFilters = $search !== '' || $statusFilter !== 'all' || $typeFilter !== 'all';
    @endphp

    <x-admin-shell :voucher-count="$totalCount">
        <section aria-label="Danh sách mã giảm giá">
            <div class="admin-header products-heading">
                <h1>Mã giảm giá</h1>
                <a class="button" href="{{ route('admin.vouchers.create') }}">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14"/>
                        <path d="M5 12h14"/>
                    </svg>
                    Thêm mã giảm giá
                </a>
            </div>

            <x-admin-data-table
                id="vouchers-table"
                :search-action="route('admin.vouchers.index')"
                :search-value="$search"
                search-placeholder="Tìm mã hoặc tên chương trình..."
                search-input-id="voucher-search"
                search-label="Tìm mã hoặc tên chương trình"
                :reset-url="route('admin.vouchers.index')"
                :has-server-filters="$hasFilters"
                :empty="$vouchers->isEmpty()"
            >
                <x-slot:tabs>
                    <nav class="filter-tabs" aria-label="Lọc mã giảm giá theo trạng thái">
                        <a
                            class="filter-tab"
                            href="{{ route('admin.vouchers.index', $baseParams) }}"
                            @if ($statusFilter === 'all') aria-current="page" @endif
                        >
                            <span>Tất cả</span>
                            <span class="filter-count">{{ number_format($counts['all'], 0, ',', '.') }}</span>
                        </a>
                        <a
                            class="filter-tab"
                            href="{{ route('admin.vouchers.index', array_merge($baseParams, ['status' => 'active'])) }}"
                            @if ($statusFilter === 'active') aria-current="page" @endif
                        >
                            <span>Đang hoạt động</span>
                            <span class="filter-count">{{ number_format($counts['active'], 0, ',', '.') }}</span>
                        </a>
                        <a
                            class="filter-tab"
                            href="{{ route('admin.vouchers.index', array_merge($baseParams, ['status' => 'expired'])) }}"
                            @if ($statusFilter === 'expired') aria-current="page" @endif
                        >
                            <span>Hết hạn</span>
                            <span class="filter-count">{{ number_format($counts['expired'], 0, ',', '.') }}</span>
                        </a>
                        <a
                            class="filter-tab"
                            href="{{ route('admin.vouchers.index', array_merge($baseParams, ['status' => 'inactive'])) }}"
                            @if ($statusFilter === 'inactive') aria-current="page" @endif
                        >
                            <span>Tạm tắt</span>
                            <span class="filter-count">{{ number_format($counts['inactive'], 0, ',', '.') }}</span>
                        </a>
                    </nav>
                </x-slot:tabs>

                <x-slot:searchHidden>
                    @if ($statusFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif
                    @if ($typeFilter !== 'all')
                        <input type="hidden" name="type" value="{{ $typeFilter }}">
                    @endif
                </x-slot:searchHidden>

                <x-slot:emptyState>
                    <div class="empty-state">
                        @if ($totalCount === 0)
                            <h2>Chưa có mã giảm giá nào</h2>
                            <p class="muted">Tạo mã giảm theo phần trăm, số tiền cố định hoặc miễn phí vận chuyển cho khách hàng.</p>
                            <a class="button" href="{{ route('admin.vouchers.create') }}">Thêm mã giảm giá</a>
                        @else
                            <h2>Không tìm thấy mã giảm giá phù hợp</h2>
                            <p class="muted">Hãy thử điều chỉnh từ khóa hoặc bộ lọc trạng thái.</p>
                            <a class="button button-outline" href="{{ route('admin.vouchers.index') }}">Xem tất cả</a>
                        @endif
                    </div>
                </x-slot:emptyState>

                <x-slot:head>
                    <th scope="col">Mã</th>
                    <th scope="col">Chương trình & Ưu đãi</th>
                    <th scope="col">Điều kiện</th>
                    <th scope="col" class="col-num">Lượt dùng</th>
                    <th scope="col">Thời gian áp dụng</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col" class="col-actions">Thao tác</th>
                </x-slot:head>

                <x-slot:body>
                    @foreach ($vouchers as $voucher)
                        @php($stateKey = $voucher->statusKey())
                        <tr @class(['row-hidden' => ! $voucher->is_active])>
                            <td class="col-code">
                                <span class="stock-code">{{ $voucher->code }}</span>
                            </td>
                            <td class="col-name">
                                <strong>{{ $voucher->name }}</strong>
                                <div class="muted" style="font-size:.86rem;">{{ $voucher->benefitLabel() }}</div>
                            </td>
                            <td>
                                <div>{{ $voucher->conditionLabel() }}</div>
                                @if ($voucher->per_user_limit !== null)
                                    <small class="muted">Tối đa {{ $voucher->per_user_limit }} lượt/khách</small>
                                @else
                                    <small class="muted">Không giới hạn/khách</small>
                                @endif
                            </td>
                            <td class="col-num">{{ $voucher->formattedUsage() }}</td>
                            <td>
                                <span style="font-size:.88rem;">{{ $voucher->formattedPeriod() }}</span>
                            </td>
                            <td class="col-status">
                                <span @class([
                                    'status-badge',
                                    'status-active' => $stateKey === 'active',
                                    'status-hidden' => $stateKey !== 'active',
                                ])>
                                    <span class="status-dot" aria-hidden="true"></span>
                                    {{ $voucher->statusLabel() }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a
                                        class="adt-row-icon-btn adt-row-edit"
                                        href="{{ route('admin.vouchers.edit', $voucher) }}"
                                        title="Sửa {{ $voucher->code }}"
                                        aria-label="Sửa {{ $voucher->code }}"
                                    >
                                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                                        </svg>
                                        <span class="sr-only">Sửa</span>
                                    </a>

                                    <form class="inline-action" method="POST" action="{{ route('admin.vouchers.toggle', $voucher) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            class="adt-row-icon-btn {{ $voucher->is_active ? 'adt-row-hide' : 'adt-row-unhide' }}"
                                            type="submit"
                                            title="{{ $voucher->is_active ? 'Tạm tắt' : 'Kích hoạt' }} {{ $voucher->code }}"
                                            aria-label="{{ $voucher->is_active ? 'Tạm tắt' : 'Kích hoạt' }} {{ $voucher->code }}"
                                        >
                                            @if ($voucher->is_active)
                                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="6" y="4" width="4" height="16"/>
                                                    <rect x="14" y="4" width="4" height="16"/>
                                                </svg>
                                            @else
                                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polygon points="5 3 19 12 5 21 5 3"/>
                                                </svg>
                                            @endif
                                            <span class="sr-only">{{ $voucher->is_active ? 'Tạm tắt' : 'Kích hoạt' }}</span>
                                        </button>
                                    </form>

                                    @if ($voucher->used_count === 0)
                                        <form class="inline-action" method="POST" action="{{ route('admin.vouchers.destroy', $voucher) }}" onsubmit="return confirm('Xóa mã giảm giá {{ $voucher->code }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                class="adt-row-icon-btn adt-row-hide"
                                                type="submit"
                                                title="Xóa {{ $voucher->code }}"
                                                aria-label="Xóa {{ $voucher->code }}"
                                            >
                                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M3 6h18"/>
                                                    <path d="M8 6V4h8v2"/>
                                                    <path d="M19 6l-1 14H6L5 6"/>
                                                </svg>
                                                <span class="sr-only">Xóa</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>

                <x-slot:footer>
                    <x-pagination :paginator="$vouchers" label="Phân trang mã giảm giá" unit="mã giảm giá" />
                </x-slot:footer>
            </x-admin-data-table>
        </section>
    </x-admin-shell>
@endsection
