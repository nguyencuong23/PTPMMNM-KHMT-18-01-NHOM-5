@extends('layouts.owner')
@section('title', 'Hóa đơn mua cùng')
@section('content')
    <x-admin-shell>
        <div class="admin-header">
            <h1>Hóa đơn mua cùng</h1>
            <a class="button button-outline" href="{{ route('admin.recommendations.index', request()->only('code', 'page')) }}#pairs">Danh sách cặp</a>
        </div>
        <section class="admin-panel pair-detail">
            <h2>{{ $names[$first] ?? $first }} và {{ $names[$second] ?? $second }}</h2>
            <p class="muted">{{ $first }} · {{ $second }}</p>
            @if ($detail === null)
                <p role="alert">Chưa lấy được căn cứ. Kiểm tra dịch vụ Python và tính lại nếu bộ gợi ý cũ chưa lưu hóa đơn. <a href="{{ request()->fullUrl() }}">Thử lại</a></p>
            @elseif (! $detail)
                <p>Cặp này không có trong bộ gợi ý đang dùng.</p>
            @else
                <p><strong>{{ count($detail['invoices']) }} hóa đơn mua cùng</strong> trong {{ $detail['first_total'] }} hóa đơn có {{ $names[$first] ?? $first }}.</p>
                <div class="pair-links">
                    @foreach ($detail['invoices'] as $number)
                        <a class="button button-outline" href="{{ route('admin.invoices.show', ['invoice' => $number]) }}">{{ $number }}</a>
                    @endforeach
                </div>
            @endif
        </section>
    </x-admin-shell>
@endsection
