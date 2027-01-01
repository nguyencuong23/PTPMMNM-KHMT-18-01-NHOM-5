<div
    class="chatbot-widget"
    data-chatbot
    data-history-url="{{ route('chatbot.history') }}"
    data-send-url="{{ route('chatbot.send') }}"
    data-clear-url="{{ route('chatbot.clear') }}"
    data-csrf="{{ csrf_token() }}"
>
    <section
        id="chatbot-panel"
        class="chatbot-panel"
        role="dialog"
        aria-modal="false"
        aria-labelledby="chatbot-title"
        data-chatbot-panel
        hidden
    >
        <header class="chatbot-head">
            <div class="chatbot-head-id">
                <span class="chatbot-head-avatar" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6Z" />
                        <path d="M19 16l.7 1.8L21.5 18.5l-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7Z" />
                    </svg>
                </span>
                <div>
                    <h2 id="chatbot-title">Trợ lý Tiệm Thiết Yếu</h2>
                    <p>Tư vấn sản phẩm &amp; ưu đãi từ dữ liệu thật</p>
                </div>
            </div>
            <div class="chatbot-head-actions">
                <button
                    type="button"
                    class="chatbot-icon-btn"
                    data-chatbot-clear
                    aria-label="Xóa lịch sử trò chuyện"
                    title="Làm mới hội thoại"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                        <path d="M3 3v5h5" />
                    </svg>
                </button>
                <button
                    type="button"
                    class="chatbot-icon-btn"
                    data-chatbot-close
                    aria-label="Đóng trợ lý mua sắm"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </header>

        <div class="chatbot-messages" data-chatbot-messages aria-live="polite">
            <div class="chatbot-welcome" data-chatbot-welcome>
                <p class="chatbot-welcome-title">Xin chào, mình có thể giúp gì cho bạn?</p>
                <p class="chatbot-welcome-sub">Hỏi nhanh về sản phẩm đang bán, tầm giá, mã giảm giá, chính sách giao hàng hoặc điểm thưởng.</p>
                <div class="chatbot-chips" role="group" aria-label="Câu hỏi gợi ý">
                    <button type="button" class="chatbot-chip" data-chatbot-prompt="Gợi ý đồ dùng dưới 100k">Gợi ý đồ dùng dưới 100k</button>
                    <button type="button" class="chatbot-chip" data-chatbot-prompt="Chăm sóc cá nhân còn hàng">Chăm sóc cá nhân còn hàng</button>
                    <button type="button" class="chatbot-chip" data-chatbot-prompt="Hiện có mã giảm giá nào?">Hiện có mã giảm giá nào?</button>
                    <button type="button" class="chatbot-chip" data-chatbot-prompt="Chính sách giao hàng &amp; tích điểm">Chính sách giao hàng &amp; tích điểm</button>
                </div>
            </div>
        </div>

        <div class="chatbot-typing" data-chatbot-typing hidden>
            <span class="chatbot-typing-dot" aria-hidden="true"></span>
            <span class="chatbot-typing-dot" aria-hidden="true"></span>
            <span class="chatbot-typing-dot" aria-hidden="true"></span>
            <span>Đang tìm thông tin...</span>
        </div>

        <p class="chatbot-status" data-chatbot-status role="status" hidden></p>

        <form class="chatbot-form" data-chatbot-form novalidate>
            <label class="sr-only" for="chatbot-input">Nhập câu hỏi cho trợ lý</label>
            <input
                id="chatbot-input"
                type="text"
                name="message"
                maxlength="500"
                autocomplete="off"
                placeholder="Hỏi sản phẩm, mức giá, mã giảm giá..."
                data-chatbot-input
            >
            <button type="submit" class="chatbot-send-btn" data-chatbot-send aria-label="Gửi câu hỏi">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 2 11 13" />
                    <path d="m22 2-7 20-4-9-9-4Z" />
                </svg>
            </button>
        </form>
    </section>

    <button
        type="button"
        class="chatbot-fab"
        data-chatbot-toggle
        aria-expanded="false"
        aria-controls="chatbot-panel"
        aria-label="Mở Trợ lý mua sắm AI"
    >
        <svg class="chatbot-fab-open" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z" />
            <path d="M12 7.2l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8Z" />
        </svg>
        <svg class="chatbot-fab-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 6 6 18M6 6l12 12" />
        </svg>
    </button>
</div>
