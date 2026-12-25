@extends('layouts.owner')
@section('title', 'Gợi ý mua cùng · Trong hóa đơn')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
@endpush

@section('content')
    <x-admin-shell>
        <h1>Gợi ý mua cùng · Trong hóa đơn</h1>
        <section class="training-summary live-pairs">
            <svg aria-hidden="true" viewBox="0 0 180 110" fill="none" stroke="var(--color-primary-deep)" stroke-width="3" stroke-linejoin="round">
                <g transform="rotate(-12 55 55)">
                    <path d="M20 31 55 15l35 16v48L55 95 20 79z" fill="var(--color-accent-hover)"/>
                    <path d="m20 31 35 16 35-16M55 47v48M38 23l35 16v15"/>
                </g>
                <g transform="rotate(12 125 55)">
                    <path d="M90 31l35-16 35 16v48l-35 16-35-16z" fill="var(--color-tint-border)"/>
                    <path d="m90 31 35 16 35-16m-35 16v48m-17-72 35 16v15"/>
                </g>
                <circle cx="90" cy="55" r="17" fill="var(--color-surface)"/>
                <path d="M81 55h18m-9-9v18"/>
            </svg>
            <h2>Gợi ý đang dùng</h2>
            @if ($stats === null)
                <p role="alert">Chưa tải được các sản phẩm mua cùng. Nếu thử lại vẫn gặp lỗi, hãy báo quản trị viên kiểm tra kết nối. <a class="button button-outline" href="{{ request()->fullUrl() }}">Thử lại</a></p>
            @elseif ($stats)
                <p><strong>{{ number_format($stats['invoices'], 0, ',', '.') }} hóa đơn</strong> · <strong>{{ number_format($stats['pairs'], 0, ',', '.') }} cặp sản phẩm</strong></p>
                <p class="muted">{{ $sources[$stats['source']] ?? $stats['source'] }}
                    @if (!empty($stats['until'])) đến hết {{ \Carbon\Carbon::parse($stats['until'])->format('d/m/Y') }} @endif
                    · Cập nhật lúc {{ \Carbon\Carbon::parse($stats['updated_at'])->tz('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}
                </p>
            @else
                <p class="muted">Chưa tính gợi ý. Hãy chọn nguồn hóa đơn bên dưới để bắt đầu.</p>
            @endif
        </section>
        <form class="admin-panel training" method="post" action="{{ route('admin.recommendations.train') }}">
            @csrf
            <h2>Dữ liệu tính gợi ý</h2>
            <p>Kết quả mới sẽ thay thế gợi ý trong giỏ hàng của mọi khách hàng.</p>
            @if ($active)
                <div class="training-progress">
                    <p id="training-stage" role="status">{{ $active['evaluate'] ? 'Đang đánh giá…' : 'Đang tính lại gợi ý…' }}</p>
                    <progress aria-labelledby="training-stage"></progress>
                    <p class="muted" id="training-hint">Bạn có thể rời trang và quay lại xem tiến trình.</p>
                </div>
            @endif
            <fieldset class="training-fields" @disabled($active)>
                <div class="field">
                    <label for="source">Nguồn hóa đơn</label>
                    <select id="source" name="source" required @error('source') aria-invalid="true" aria-describedby="source-error" @enderror>
                        @foreach ($sources as $key => $label)
                            <option value="{{ $key }}" @selected(($active['source'] ?? old('source', $stats['source'] ?? 'all')) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('source')<small class="error" id="source-error">{{ $message }}</small>@enderror
                </div>
                <div class="field">
                    <label for="until">Đến hết ngày (tùy chọn)</label>
                    <input type="date" name="until" id="until" value="{{ $active ? ($active['until'] ?? '') : old('until', $stats['until'] ?? '') }}" aria-describedby="date-note @error('until') date-error @enderror" @error('until') aria-invalid="true" @enderror>
                    @error('until')<small class="error" id="date-error">{{ $message }}</small>@enderror
                </div>
                <button class="button" type="submit">{{ $active && !$active['evaluate'] ? 'Đang tính lại gợi ý…' : 'Tính lại gợi ý' }}</button>
            </fieldset>
            <p class="muted" id="date-note">Để trống để dùng mọi ngày. Chọn ngày nếu muốn giữ các hóa đơn mới hơn để kiểm thử.</p>
        </form>
        @if ($stats)
            <section class="admin-panel training-summary" id="evaluation">
                <h2>Đánh giá gợi ý</h2>
                @if (empty($stats['until']) || empty($stats['run_id']))
                    <p>Chọn ngày cuối và tính lại gợi ý để dành hóa đơn mới hơn cho kiểm thử.</p>
                @else
                    <p>Che một món trong mỗi hóa đơn cùng nguồn sau {{ \Carbon\Carbon::parse($stats['until'])->format('d/m/Y') }}. So sánh tỷ lệ tìm lại trong 3 gợi ý với 3 món bán chạy theo số lượng.</p>
                    @if ($evaluation)
                        <dl>
                            @foreach (['hits' => 'Thường mua cùng', 'baseline' => 'Bán chạy nhất'] as $key => $label)
                                <dt>{{ $label }}</dt>
                                <dd><strong>{{ number_format(100 * $evaluation[$key] / $evaluation['tested'], 2, ',', '.') }}%</strong> · {{ $evaluation[$key] }}/{{ $evaluation['tested'] }} hóa đơn</dd>
                            @endforeach
                        </dl>
                        <p class="muted">Bỏ qua {{ $evaluation['skipped'] }} hóa đơn chỉ có một mã hàng.</p>
                    @endif
                    <form method="post" action="{{ route('admin.recommendations.evaluate') }}">
                        @csrf
                        <input type="hidden" name="run_id" value="{{ $stats['run_id'] }}">
                        <button class="button button-outline" @disabled($active)>{{ !empty($active['evaluate']) ? 'Đang đánh giá…' : 'Đánh giá gợi ý' }}</button>
                    </form>
                @endif
            </section>
            <section class="pair-list" id="pairs" aria-labelledby="pair-title">
                <h2 id="pair-title">Các cặp mua cùng</h2>
                @if (empty($stats['evidence']))
                    <p>Bộ gợi ý cũ chưa lưu mã hóa đơn. Hãy tính lại để xem căn cứ.</p>
                @else
                    <form class="pair-search" method="get" action="{{ route('admin.recommendations.index') }}#pairs">
                        <div class="field">
                            <label for="code">Mã sản phẩm</label>
                            <input id="code" name="code" maxlength="32" value="{{ $code }}" required>
                        </div>
                        <button class="button button-outline">Tìm cặp</button>
                        @if ($code !== '')
                            <a class="invoice-code-link" href="{{ route('admin.recommendations.index') }}#pairs">Xóa lọc</a>
                        @endif
                    </form>
                    @forelse ($pairs as $pair)
                        <a class="pair-row" href="{{ route('admin.recommendations.show', ['first' => $pair['first'], 'second' => $pair['second'], 'page' => $pairs->currentPage(), 'code' => $code]) }}">
                            @foreach ([$pair['first'], $pair['second']] as $sku)
                                <span><strong>{{ $names[$sku] ?? 'Chưa có trong danh mục' }}</strong><small class="muted">{{ $sku }}</small></span>
                            @endforeach
                            <span>{{ number_format($pair['count'], 0, ',', '.') }} hóa đơn <span aria-hidden="true">→</span></span>
                        </a>
                    @empty
                        <p class="muted">{{ $code !== '' ? 'Không có cặp nào với mã sản phẩm này.' : 'Chưa có hai sản phẩm nào được mua cùng.' }}</p>
                    @endforelse
                    <x-pagination :paginator="$pairs" unit="cặp" />
                @endif
            </section>
        @endif
    </x-admin-shell>
    @if ($active)
        <script>
            const stage = document.querySelector('#training-stage');
            const bar = document.querySelector('.training-progress progress');
            const hint = document.querySelector('#training-hint');
            const labels = {
                queued: 'Đang chờ xử lý…',
                loading: 'Đang lấy danh sách hóa đơn…',
                reading: 'Đang đọc hóa đơn',
                training: @js($active['evaluate'] ? 'Đang đánh giá trên tập thử…' : 'Đang tính gợi ý…'),
                counting: 'Đang tính các cặp mua cùng',
                saving: 'Đang lưu gợi ý theo sản phẩm',
            };
            const started = Date.now();
            async function refreshProgress() {
                try {
                    const response = await fetch(@js(route('admin.recommendations.progress')), {
                        headers: {Accept: 'application/json'}, signal: AbortSignal.timeout(8000)
                    });
                    if ([401, 403].includes(response.status)) {
                        location.reload();
                        return;
                    }
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    if (data.stage === 'finished') {
                        location.reload();
                        return;
                    }
                    let message = labels[data.stage];
                    if (data.total > 0) {
                        bar.max = data.total;
                        bar.value = data.done;
                        message += ' · ' + data.done.toLocaleString('vi-VN') + ' / ' + data.total.toLocaleString('vi-VN');
                    } else {
                        bar.removeAttribute('value');
                    }
                    if (stage.textContent !== message) stage.textContent = message;
                    hint.textContent = data.stage === 'queued' && Date.now() - started > 10000
                        ? 'Nếu chưa chạy tiến trình nền, hãy mở terminal trong app-php và chạy php artisan queue:listen recommendations --timeout=0 --rest=3.'
                        : 'Bạn có thể rời trang và quay lại xem tiến trình.';
                } catch {
                    hint.textContent = 'Chưa lấy được tiến trình. Trang sẽ tự kết nối lại.';
                }
                setTimeout(refreshProgress, 2000);
            }
            refreshProgress();
        </script>
    @endif
@endsection
