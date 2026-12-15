@props([
    'paginator',
    'label' => 'Phân trang',
    'unit' => 'mục',
])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $candidates = [1, $last];
        foreach (range(max(1, $current - 1), min($last, $current + 1)) as $page) {
            $candidates[] = $page;
        }
        if ($current <= 3) {
            $candidates[] = 2;
            $candidates[] = 3;
        }
        if ($current >= $last - 2) {
            $candidates[] = $last - 1;
            $candidates[] = $last - 2;
        }
        $candidates = array_values(array_unique(array_filter(
            $candidates,
            fn (int $page): bool => $page >= 1 && $page <= $last
        )));
        sort($candidates);

        $sequence = [];
        $previous = null;
        foreach ($candidates as $page) {
            if ($previous !== null && $page - $previous === 2) {
                $sequence[] = $previous + 1;
            } elseif ($previous !== null && $page - $previous > 2) {
                $sequence[] = null;
            }
            $sequence[] = $page;
            $previous = $page;
        }
    @endphp

    <nav class="table-pagination" aria-label="{{ $label }}">
        <p class="muted pagination-summary">
            Hiển thị {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} / {{ $paginator->total() }} {{ $unit }}
        </p>

        <div class="pagination-controls">
            @if ($paginator->onFirstPage())
                <span class="button button-outline button-sm button-disabled" aria-disabled="true">
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                    <span>Trước</span>
                </span>
            @else
                <a class="button button-outline button-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Trang trước" data-pagination-link>
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                    <span>Trước</span>
                </a>
            @endif

            <div class="pagination-pages">
                @foreach ($sequence as $page)
                    @if ($page === null)
                        <span class="pagination-ellipsis" aria-hidden="true">…</span>
                    @elseif ($page === $current)
                        <span class="pagination-num is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pagination-num" href="{{ $paginator->url($page) }}" aria-label="Trang {{ $page }}" data-pagination-link>{{ $page }}</a>
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a class="button button-outline button-sm" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Trang sau" data-pagination-link>
                    <span>Sau</span>
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
            @else
                <span class="button button-outline button-sm button-disabled" aria-disabled="true">
                    <span>Sau</span>
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
