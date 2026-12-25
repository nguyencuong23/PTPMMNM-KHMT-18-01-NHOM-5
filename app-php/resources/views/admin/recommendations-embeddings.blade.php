@extends('layouts.owner')
@section('title', 'Gợi ý mua cùng · Ngoài hóa đơn')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
@endpush

@section('content')
    <x-admin-shell>
        <h1>Gợi ý mua cùng · Ngoài hóa đơn</h1>
        <section class="training-summary live-pairs">
            <h2>Phân tích ngoài hóa đơn (Embedding)</h2>
            <p>
                <strong>{{ number_format($outsideCount, 0, ',', '.') }} sản phẩm chưa có trong hóa đơn</strong>
            </p>
            @if ($embeddingStats === null)
                <p role="alert">Chưa kết nối được dịch vụ Python (<code>app-python</code>). <a class="button button-outline" href="{{ request()->fullUrl() }}">Thử lại</a></p>
            @elseif ($embeddingStats)
                @php($thresholdPct = (int) round(($embeddingStats['min_score'] ?? 0.70) * 100))
                <p class="muted">
                    Đã lập chỉ mục <strong class="tabular-nums">{{ number_format($embeddingStats['count'], 0, ',', '.') }}</strong> sản phẩm
                    · Ngưỡng <strong class="tabular-nums">{{ $thresholdPct }}%</strong>
                    · Model <code>{{ $embeddingStats['model'] }}</code>
                    · Cập nhật lúc {{ \Carbon\Carbon::parse($embeddingStats['updated_at'])->tz('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}
                </p>
            @else
                <p class="muted">Chưa tạo chỉ mục Embedding cho sản phẩm đang bán.</p>
            @endif
            <div class="embedding-controls">
                <form class="embedding-actions" id="embedding-train-form" method="post" action="{{ route('admin.recommendations.embeddings.train') }}">
                    @csrf
                    <button class="button" type="submit" id="embedding-train-btn" @disabled($embeddingStats === null || $totalActive === 0)>Cập nhật chỉ mục Embedding</button>
                    <span class="muted" id="embedding-train-hint" role="status" aria-live="polite"></span>
                </form>
                @if ($embeddingStats)
                    <form class="embedding-threshold-form" method="post" action="{{ route('admin.recommendations.embeddings.threshold') }}">
                        @csrf
                        <div class="field embedding-threshold-field">
                            <label for="min_score_pct">Ngưỡng tương đồng (%)</label>
                            <input
                                id="min_score_pct"
                                name="min_score_pct"
                                type="number"
                                min="0"
                                max="100"
                                step="1"
                                class="tabular-nums"
                                value="{{ old('min_score_pct', $thresholdPct) }}"
                                @error('min_score_pct') aria-invalid="true" aria-describedby="threshold-error" @enderror
                            >
                            @error('min_score_pct')<small class="error" id="threshold-error">{{ $message }}</small>@enderror
                        </div>
                        <button class="button button-outline" type="submit">Lưu ngưỡng</button>
                    </form>
                @endif
            </div>
        </section>

        <section class="pair-list" id="outside-products" aria-labelledby="outside-title">
            <h2 id="outside-title">Sản phẩm chưa có trong hóa đơn</h2>
            <form class="pair-search" method="get" action="{{ route('admin.recommendations.embeddings') }}#outside-products">
                <div class="field">
                    <label for="q">Tìm sản phẩm</label>
                    <input id="q" name="q" maxlength="100" value="{{ $q }}">
                </div>
                <button class="button button-outline" type="submit">Lọc</button>
                @if ($q !== '')
                    <a class="invoice-code-link" href="{{ route('admin.recommendations.embeddings') }}#outside-products">Xóa lọc</a>
                @endif
            </form>
            @forelse ($products as $product)
                <div class="embedding-item" data-embedding-item>
                    <div class="embedding-row">
                        <a class="embedding-product" href="{{ route('admin.products.edit', $product) }}">
                            <strong>{{ $product->name }}</strong>
                            <small class="muted">{{ $product->stock_code }}</small>
                        </a>
                        <span class="embedding-price tabular-nums">{{ $product->formattedUnitPrice() }}</span>
                        @if ($embeddingStats)
                            <button
                                class="button button-outline"
                                type="button"
                                data-similar-url="{{ route('admin.recommendations.embeddings.similar', ['code' => $product->stock_code]) }}"
                                aria-expanded="false"
                            >Xem gợi ý</button>
                        @endif
                    </div>
                    <div class="embedding-preview" data-similar-panel hidden></div>
                </div>
            @empty
                <p class="muted">{{ $q !== '' ? 'Không tìm thấy sản phẩm nào khớp từ khóa.' : 'Tất cả sản phẩm đang bán đều đã có trong hóa đơn.' }}</p>
            @endforelse
            <x-pagination :paginator="$products" unit="sản phẩm" />
        </section>
    </x-admin-shell>

    <script>
        const trainForm = document.querySelector('#embedding-train-form');
        if (trainForm) {
            trainForm.addEventListener('submit', () => {
                const btn = document.querySelector('#embedding-train-btn');
                const hint = document.querySelector('#embedding-train-hint');
                btn.disabled = true;
                btn.textContent = 'Đang tạo chỉ mục…';
                hint.textContent = 'Lần chạy đầu có thể mất 1–2 phút để tải model.';
            });
        }

        const list = document.querySelector('#outside-products');
        if (list) {
            list.addEventListener('click', async (event) => {
                const btn = event.target.closest('[data-similar-url]');
                if (!btn) return;
                const panel = btn.closest('[data-embedding-item]').querySelector('[data-similar-panel]');
                if (panel.dataset.loaded === '1') {
                    const willOpen = panel.hidden;
                    panel.hidden = !willOpen;
                    btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                    btn.textContent = willOpen ? 'Ẩn gợi ý' : 'Xem gợi ý';
                    return;
                }

                btn.disabled = true;
                btn.textContent = 'Đang tải…';
                try {
                    const res = await fetch(btn.dataset.similarUrl, {
                        headers: { Accept: 'application/json' },
                        signal: AbortSignal.timeout(8000),
                    });
                    if (!res.ok) throw new Error();
                    const data = await res.json();
                    panel.replaceChildren();
                    if (!data.items || data.items.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'muted';
                        empty.textContent = 'Chưa có gợi ý tương đồng. Hãy bấm "Cập nhật chỉ mục Embedding".';
                        panel.append(empty);
                    } else {
                        const ul = document.createElement('ul');
                        ul.className = 'embedding-preview-list';
                        for (const item of data.items) {
                            const li = document.createElement('li');
                            const link = document.createElement('a');
                            link.href = item.edit_url;
                            const name = document.createElement('strong');
                            name.textContent = item.name;
                            const code = document.createElement('small');
                            code.className = 'muted';
                            code.textContent = item.stock_code;
                            link.append(name, code);

                            const meta = document.createElement('span');
                            meta.className = 'embedding-preview-meta tabular-nums';
                            meta.textContent = item.price + ' · ' + item.score_pct;

                            li.append(link, meta);
                            ul.append(li);
                        }
                        panel.append(ul);
                    }
                    panel.dataset.loaded = '1';
                    panel.hidden = false;
                    btn.setAttribute('aria-expanded', 'true');
                    btn.textContent = 'Ẩn gợi ý';
                } catch {
                    panel.replaceChildren();
                    const err = document.createElement('p');
                    err.className = 'embedding-error';
                    err.setAttribute('role', 'alert');
                    err.textContent = 'Chưa tải được gợi ý tương đồng. Vui lòng thử lại.';
                    panel.append(err);
                    panel.hidden = false;
                    btn.textContent = 'Xem gợi ý';
                } finally {
                    btn.disabled = false;
                }
            });
        }
    </script>
@endsection
