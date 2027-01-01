@extends('layouts.owner')

@section('title', 'Thông báo đơn hàng')
@section('meta_description', 'Theo dõi thông báo xác nhận đơn, vận chuyển, hủy đơn và cộng điểm thưởng tại Tiệm Thiết Yếu.')

@section('content')
<div class="wrap notify-page">
    <a class="notify-back-link" href="{{ route('home') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 12H5m6 6-6-6 6-6" />
        </svg>
        <span>Quay lại cửa hàng</span>
    </a>

    <header class="notify-header">
        <div class="notify-header-copy">
            <h1>Thông báo đơn hàng</h1>
            <p>Cập nhật tự động khi đặt đơn, thay đổi trạng thái vận chuyển, duyệt hủy hoặc cộng điểm thưởng.</p>
        </div>
        @if ($unreadCount > 0)
            <form class="notify-readall-form" method="post" action="{{ route('notifications.read_all') }}">
                @csrf
                <button type="submit" class="button button-outline">
                    Đánh dấu tất cả đã đọc ({{ $unreadCount }})
                </button>
            </form>
        @endif
    </header>

    <nav class="notify-toolbar" aria-label="Lọc thông báo">
        <div class="notify-tabs">
            <a
                href="{{ route('notifications.index') }}"
                class="notify-tab @if($filter === 'all') is-active @endif"
                @if($filter === 'all') aria-current="page" @endif
            >
                <span>Tất cả</span>
                <span class="notify-tab-count">{{ $totalCount }}</span>
            </a>
            <a
                href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                class="notify-tab @if($filter === 'unread') is-active @endif"
                @if($filter === 'unread') aria-current="page" @endif
            >
                <span>Chưa đọc</span>
                <span class="notify-tab-count">{{ $unreadCount }}</span>
            </a>
        </div>
    </nav>

    @if ($notifications->isEmpty())
        <section class="notify-empty" aria-label="Chưa có thông báo">
            <span class="notify-empty-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                </svg>
            </span>
            @if ($filter === 'unread')
                <h2>Bạn đã đọc hết thông báo</h2>
                <p>Không còn thông báo nào chưa đọc. Bạn vẫn có thể xem lại toàn bộ lịch sử đơn hàng.</p>
                <div class="notify-empty-actions">
                    <a class="button button-primary" href="{{ route('notifications.index') }}">Xem tất cả thông báo</a>
                    <a class="button button-outline" href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
                </div>
            @else
                <h2>Chưa có thông báo nào</h2>
                <p>Khi bạn đặt đơn hàng mới, cửa hàng sẽ gửi cập nhật trạng thái ngay tại đây.</p>
                <div class="notify-empty-actions">
                    <a class="button button-primary" href="{{ route('home') }}#san-pham">Khám phá sản phẩm</a>
                    <a class="button button-outline" href="{{ route('orders.index') }}">Xem đơn mua</a>
                </div>
            @endif
        </section>
    @else
        <ul class="notify-list">
            @foreach ($notifications as $item)
                @php
                    $isUnread = $item->isUnread();
                    $tone = $item->tone();
                    $safeUrl = $item->safeActionUrl();
                @endphp
                <li class="notify-card @if($isUnread) is-unread @endif">
                    <span class="notify-icon is-{{ $tone }}" aria-hidden="true">
                        @if ($tone === 'success')
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9" />
                                <path d="m8.5 12.5 2.3 2.3 4.7-4.8" />
                            </svg>
                        @elseif ($tone === 'danger')
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 8v4m0 4h.01" />
                            </svg>
                        @elseif ($tone === 'accent')
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z" />
                                <circle cx="7.5" cy="17.5" r="1.5" />
                                <circle cx="17.5" cy="17.5" r="1.5" />
                            </svg>
                        @else
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                            </svg>
                        @endif
                    </span>

                    <div class="notify-body">
                        <div class="notify-title-row">
                            <h2>{{ $item->title }}</h2>
                            @if ($isUnread)
                                <span class="notify-pill">Mới</span>
                            @endif
                        </div>
                        <p class="notify-text">{{ $item->body }}</p>
                        <p class="notify-meta">{{ $item->formattedCreatedAt() }}</p>
                    </div>

                    <div class="notify-actions">
                        @if ($safeUrl !== null)
                            @if ($isUnread)
                                <form method="post" action="{{ route('notifications.read', $item->id) }}">
                                    @csrf
                                    <input type="hidden" name="open" value="1">
                                    <button type="submit" class="button button-primary button-sm">Xem đơn hàng</button>
                                </form>
                            @else
                                <a class="button button-outline button-sm" href="{{ $safeUrl }}">Xem đơn hàng</a>
                            @endif
                        @endif

                        @if ($isUnread)
                            <form method="post" action="{{ route('notifications.read', $item->id) }}">
                                @csrf
                                <button type="submit" class="button button-outline button-sm">Đã đọc</button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="notify-pagination">
            <x-pagination :paginator="$notifications" label="Phân trang thông báo" unit="thông báo" />
        </div>
    @endif
</div>
@endsection
