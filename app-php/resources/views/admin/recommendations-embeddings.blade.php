@extends('layouts.owner')
@section('title', 'Gợi ý mua cùng · Ngoài hóa đơn')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
@endpush

@section('content')
    <x-admin-shell>
        <h1>Gợi ý mua cùng · Ngoài hóa đơn</h1>
        <section class="training-summary">
            <h2>Phân tích ngoài hóa đơn (Embedding)</h2>
            <p>
                <strong>{{ number_format($outsideCount, 0, ',', '.') }} sản phẩm chưa có trong hóa đơn</strong>
                · <strong>{{ number_format($inInvoiceCount, 0, ',', '.') }} đã có trong hóa đơn</strong>
                · <strong>{{ number_format($totalActive, 0, ',', '.') }} đang bán</strong>
            </p>
            <p class="muted">Model Embedding (fastembed) đang ở giai đoạn chuẩn bị đồng bộ tọa độ sang dịch vụ <code>app-python</code>.</p>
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
                <a class="pair-row" href="{{ route('admin.products.edit', $product) }}">
                    <span><strong>{{ $product->name }}</strong><small class="muted">{{ $product->stock_code }}</small></span>
                    <span>{{ $product->formattedUnitPrice() }}</span>
                </a>
            @empty
                <p class="muted">{{ $q !== '' ? 'Không tìm thấy sản phẩm nào khớp từ khóa.' : 'Tất cả sản phẩm đang bán đều đã có trong hóa đơn.' }}</p>
            @endforelse
            <x-pagination :paginator="$products" unit="sản phẩm" />
        </section>
    </x-admin-shell>
@endsection
