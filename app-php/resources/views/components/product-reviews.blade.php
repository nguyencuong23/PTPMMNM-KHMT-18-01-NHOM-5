@props([
    'product',
    'reviewSummary',
    'ratingFilter' => null,
    'reviews',
    'myReview' => null,
    'canReview' => false,
])
@php
    $totalReviews = $reviewSummary['count'];
    $averageRating = $reviewSummary['average'];
    $breakdown = $reviewSummary['breakdown'];
    $reviewFormMode = session(\App\Http\Requests\ProductReviewRequest::FORM_MODE);
    $isEditError = $reviewFormMode === 'edit' && $errors->hasAny(['rating', 'comment']);
    $isCreateError = $reviewFormMode === 'create' && $errors->hasAny(['rating', 'comment']);

    $createRating = $isCreateError ? (int) old('rating', 5) : 5;
    $createComment = $isCreateError ? (string) old('comment', '') : '';

    $editRating = $isEditError ? (int) old('rating', $myReview?->rating ?? 5) : (int) ($myReview?->rating ?? 5);
    $editComment = $isEditError ? (string) old('comment', $myReview?->comment ?? '') : (string) ($myReview?->comment ?? '');
@endphp

<section id="danh-gia" class="reviews-section" aria-labelledby="reviews-heading">
    <div class="reviews-head">
        <h2 id="reviews-heading">Đánh giá từ người mua</h2>
        <span class="mp-count-pill">{{ $totalReviews }} đánh giá</span>
    </div>

    <div class="reviews-overview">
        <div class="reviews-score-box">
            <div class="reviews-score-value">
                <strong>{{ $totalReviews > 0 ? number_format($averageRating, 1, ',', '.') : '0,0' }}</strong>
                <span>/ 5</span>
            </div>
            <div class="reviews-stars" aria-label="{{ $totalReviews > 0 ? number_format($averageRating, 1, ',', '.').' trên 5 sao' : 'Chưa có đánh giá' }}">
                @for ($s = 1; $s <= 5; $s++)
                    <svg class="{{ $s <= round($averageRating) ? '' : 'is-empty' }}" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="m12 2.4 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.2l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z"/>
                    </svg>
                @endfor
            </div>
            <p class="reviews-score-count">{{ $totalReviews > 0 ? $totalReviews.' lượt đánh giá đã xác thực mua hàng' : 'Chưa có đánh giá nào cho sản phẩm này' }}</p>
        </div>

        <div class="reviews-bars" aria-label="Phân bố số sao">
            @foreach ([5, 4, 3, 2, 1] as $star)
                @php
                    $starCount = $breakdown[$star] ?? 0;
                    $percent = $totalReviews > 0 ? round(($starCount / $totalReviews) * 100) : 0;
                @endphp
                <div class="reviews-bar-row">
                    <span class="reviews-bar-label">{{ $star }} sao</span>
                    <div class="reviews-bar-track" aria-hidden="true">
                        <div class="reviews-bar-fill" style="width: {{ $percent }}%"></div>
                    </div>
                    <span class="reviews-bar-num">{{ $starCount }}</span>
                </div>
            @endforeach
        </div>
    </div>

    @if ($totalReviews > 0)
        <nav class="reviews-filters" aria-label="Lọc đánh giá theo số sao">
            <a
                class="reviews-filter-pill"
                href="{{ route('products.show', $product->id) }}#danh-gia"
                aria-current="{{ $ratingFilter === null ? 'true' : 'false' }}"
            >
                Tất cả ({{ $totalReviews }})
            </a>
            @foreach ([5, 4, 3, 2, 1] as $star)
                <a
                    class="reviews-filter-pill"
                    href="{{ route('products.show', ['id' => $product->id, 'rating' => $star]) }}#danh-gia"
                    aria-current="{{ $ratingFilter === $star ? 'true' : 'false' }}"
                >
                    {{ $star }} sao ({{ $breakdown[$star] ?? 0 }})
                </a>
            @endforeach
        </nav>
    @endif

    @guest
        <div class="review-notice">
            <p>Đăng nhập bằng tài khoản đã đặt mua sản phẩm để gửi đánh giá và chia sẻ cảm nhận.</p>
            <a class="button button-outline" href="{{ route('login') }}">Đăng nhập để đánh giá</a>
        </div>
    @else
        @if ($myReview)
            <div class="my-review-card">
                <h3>Đánh giá của bạn</h3>
                <div class="review-meta">
                    <span class="reviews-stars" aria-hidden="true">
                        @for ($s = 1; $s <= 5; $s++)
                            <svg class="{{ $s <= $myReview->rating ? '' : 'is-empty' }}" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                <path d="m12 2.4 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.2l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z"/>
                            </svg>
                        @endfor
                    </span>
                    <span class="review-rating-text">{{ $myReview->rating }}/5 sao</span>
                    <span>· {{ $myReview->formattedCreatedAt() }}</span>
                    @if ($myReview->isEdited())
                        <span>· (Đã chỉnh sửa)</span>
                    @endif
                </div>
                <p class="review-comment">{{ $myReview->comment }}</p>

                <div class="my-review-actions">
                    <details class="review-edit-box" @if ($isEditError) open @endif>
                        <summary>Chỉnh sửa đánh giá</summary>
                        <form class="review-form" method="post" action="{{ route('reviews.update', $myReview) }}" novalidate>
                            @csrf
                            @method('PUT')

                            <fieldset class="review-fieldset">
                                <legend>Chọn số sao mới</legend>
                                <div class="star-picker">
                                    @foreach ([5, 4, 3, 2, 1] as $star)
                                        <span class="star-option">
                                            <input
                                                id="edit-rating-{{ $star }}"
                                                type="radio"
                                                name="rating"
                                                value="{{ $star }}"
                                                @checked($editRating === $star)
                                            >
                                            <label for="edit-rating-{{ $star }}">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                    <path d="m12 2.4 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.2l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z"/>
                                                </svg>
                                                {{ $star }} sao
                                            </label>
                                        </span>
                                    @endforeach
                                </div>
                                @if ($isEditError && $errors->has('rating'))
                                    <p class="review-error" role="alert">{{ $errors->first('rating') }}</p>
                                @endif
                            </fieldset>

                            <div class="review-field">
                                <label for="edit-review-comment">Nhận xét của bạn</label>
                                <textarea
                                    id="edit-review-comment"
                                    name="comment"
                                    maxlength="1000"
                                    aria-describedby="edit-comment-hint {{ $isEditError && $errors->has('comment') ? 'edit-comment-error' : '' }}"
                                    @if ($isEditError && $errors->has('comment')) aria-invalid="true" @endif
                                    required
                                >{{ $editComment }}</textarea>
                                <span id="edit-comment-hint" class="review-hint">Tối thiểu 10 ký tự, tối đa 1.000 ký tự.</span>
                                @if ($isEditError && $errors->has('comment'))
                                    <p id="edit-comment-error" class="review-error" role="alert">{{ $errors->first('comment') }}</p>
                                @endif
                            </div>

                            <div class="review-submit-row">
                                <button type="submit" class="button">Lưu chỉnh sửa</button>
                            </div>
                        </form>
                    </details>

                    <details class="review-delete-box">
                        <summary>Xóa đánh giá</summary>
                        <div class="review-delete-confirm">
                            <p>Bạn chắc chắn muốn xóa đánh giá này?</p>
                            <form method="post" action="{{ route('reviews.destroy', $myReview) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="review-delete-confirm-btn">Xác nhận xóa</button>
                            </form>
                        </div>
                    </details>
                </div>
            </div>
        @elseif ($canReview)
            <div class="review-form-card">
                <h3>Viết đánh giá của bạn</h3>
                <form class="review-form" method="post" action="{{ route('products.reviews.store', $product->id) }}" novalidate>
                    @csrf

                    <fieldset class="review-fieldset">
                        <legend>Mức độ hài lòng (1 đến 5 sao)</legend>
                        <div class="star-picker">
                            @foreach ([5, 4, 3, 2, 1] as $star)
                                <span class="star-option">
                                    <input
                                        id="create-rating-{{ $star }}"
                                        type="radio"
                                        name="rating"
                                        value="{{ $star }}"
                                        @checked($createRating === $star)
                                    >
                                    <label for="create-rating-{{ $star }}">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="m12 2.4 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.2l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z"/>
                                        </svg>
                                        {{ $star }} sao
                                    </label>
                                </span>
                            @endforeach
                        </div>
                        @if ($isCreateError && $errors->has('rating'))
                            <p class="review-error" role="alert">{{ $errors->first('rating') }}</p>
                        @endif
                    </fieldset>

                    <div class="review-field">
                        <label for="create-review-comment">Nhận xét về sản phẩm</label>
                        <textarea
                            id="create-review-comment"
                            name="comment"
                            maxlength="1000"
                            placeholder="Chia sẻ trải nghiệm thực tế về chất lượng, đóng gói hoặc công dụng sản phẩm..."
                            aria-describedby="create-comment-hint {{ $isCreateError && $errors->has('comment') ? 'create-comment-error' : '' }}"
                            @if ($isCreateError && $errors->has('comment')) aria-invalid="true" @endif
                            required
                        >{{ $createComment }}</textarea>
                        <span id="create-comment-hint" class="review-hint">Tối thiểu 10 ký tự, tối đa 1.000 ký tự.</span>
                        @if ($isCreateError && $errors->has('comment'))
                            <p id="create-comment-error" class="review-error" role="alert">{{ $errors->first('comment') }}</p>
                        @endif
                    </div>

                    <div class="review-submit-row">
                        <button type="submit" class="button">Gửi đánh giá</button>
                    </div>
                </form>
            </div>
        @else
            <div class="review-notice">
                <p>Chỉ khách hàng đã đặt mua sản phẩm này (đơn chưa bị hủy hoặc giao thất bại) mới có thể gửi đánh giá.</p>
            </div>
        @endif
    @endguest

    @if ($reviews->isEmpty())
        <p class="review-empty">
            @if ($ratingFilter !== null)
                Chưa có đánh giá {{ $ratingFilter }} sao nào cho sản phẩm này.
            @else
                Chưa có đánh giá nào. Hãy là người đầu tiên chia sẻ cảm nhận sau khi mua sản phẩm này.
            @endif
        </p>
    @else
        <ul class="review-list">
            @foreach ($reviews as $item)
                @php
                    $authorName = $item->user?->name ?: 'Khách hàng';
                @endphp
                <li class="review-item">
                    <div class="review-item-head">
                        <div class="review-author">
                            <span class="review-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($authorName), 0, 1)) }}</span>
                            <span class="review-author-name">{{ $authorName }}</span>
                            <span class="review-verified-badge">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5"/>
                                </svg>
                                Đã mua hàng
                            </span>
                        </div>
                        <div class="review-meta">
                            <span class="reviews-stars" aria-hidden="true">
                                @for ($s = 1; $s <= 5; $s++)
                                    <svg class="{{ $s <= $item->rating ? '' : 'is-empty' }}" width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="m12 2.4 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.2l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z"/>
                                    </svg>
                                @endfor
                            </span>
                            <span class="review-rating-text">{{ $item->rating }}/5 sao</span>
                            <span>· {{ $item->formattedCreatedAt() }}</span>
                            @if ($item->isEdited())
                                <span>· (Đã chỉnh sửa)</span>
                            @endif
                        </div>
                    </div>
                    <p class="review-comment">{{ $item->comment }}</p>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$reviews" label="Phân trang đánh giá" unit="đánh giá" />
    @endif
</section>
