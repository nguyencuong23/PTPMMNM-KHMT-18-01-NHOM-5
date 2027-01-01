(() => {
    const root = document.querySelector('[data-chatbot]');
    if (!root) return;

    const panel = root.querySelector('[data-chatbot-panel]');
    const toggleBtn = root.querySelector('[data-chatbot-toggle]');
    const closeBtn = root.querySelector('[data-chatbot-close]');
    const clearBtn = root.querySelector('[data-chatbot-clear]');
    const messagesEl = root.querySelector('[data-chatbot-messages]');
    const welcomeEl = root.querySelector('[data-chatbot-welcome]');
    const typingEl = root.querySelector('[data-chatbot-typing]');
    const statusEl = root.querySelector('[data-chatbot-status]');
    const form = root.querySelector('[data-chatbot-form]');
    const input = root.querySelector('[data-chatbot-input]');
    const sendBtn = root.querySelector('[data-chatbot-send]');

    const historyUrl = root.dataset.historyUrl;
    const sendUrl = root.dataset.sendUrl;
    const clearUrl = root.dataset.clearUrl;
    const csrf = root.dataset.csrf || '';

    let loaded = false;
    let loading = false;
    let sending = false;

    const isSafeUrl = (value) => typeof value === 'string' && value.startsWith('/') && !value.startsWith('//');
    const isSafeImageUrl = (value) => typeof value === 'string' && (/^https?:\/\//i.test(value) || isSafeUrl(value));

    const showStatus = (message) => {
        if (!statusEl) return;
        statusEl.textContent = message || '';
        statusEl.hidden = !message;
    };

    const scrollToBottom = () => {
        if (messagesEl) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    };

    const createProductCard = (product) => {
        const card = document.createElement('a');
        card.className = 'chatbot-product-card';
        card.href = isSafeUrl(product.url) ? product.url : '/';

        const img = document.createElement('img');
        img.src = isSafeImageUrl(product.image_url) ? product.image_url : '';
        img.alt = typeof product.name === 'string' ? product.name : 'Sản phẩm';
        img.loading = 'lazy';
        img.width = 52;
        img.height = 52;

        const meta = document.createElement('div');
        meta.className = 'chatbot-product-meta';

        const name = document.createElement('span');
        name.className = 'chatbot-product-name';
        name.textContent = typeof product.name === 'string' ? product.name : '';

        const price = document.createElement('span');
        price.className = 'chatbot-product-price';
        price.textContent = typeof product.price_label === 'string' ? product.price_label : '';

        const stock = document.createElement('span');
        stock.className = 'chatbot-product-stock';
        stock.textContent = typeof product.stock_label === 'string' ? product.stock_label : '';

        meta.append(name, price, stock);
        card.append(img, meta);
        return card;
    };

    const appendMessage = (message, animate = false) => {
        if (!messagesEl || !message) return;

        const wrapper = document.createElement('article');
        const isUser = message.role === 'user';
        wrapper.className = `chatbot-msg ${isUser ? 'is-user' : 'is-assistant'}`;

        const bubble = document.createElement('div');
        bubble.className = 'chatbot-bubble';
        bubble.textContent = typeof message.content === 'string' ? message.content : '';
        wrapper.appendChild(bubble);

        if (!isUser && Array.isArray(message.products) && message.products.length > 0) {
            const list = document.createElement('div');
            list.className = 'chatbot-products';
            message.products.forEach((product) => {
                list.appendChild(createProductCard(product));
            });
            wrapper.appendChild(list);
        }

        if (typeof message.created_at === 'string' && message.created_at !== '') {
            const time = document.createElement('span');
            time.className = 'chatbot-msg-time';
            time.textContent = message.created_at;
            wrapper.appendChild(time);
        }

        messagesEl.appendChild(wrapper);
        if (animate && window.shopMotion?.play) {
            window.shopMotion.play(wrapper, [
                { opacity: 0, transform: 'translateY(8px)' },
                { opacity: 1, transform: 'translateY(0)' },
            ], 'base', 'enter');
        }
        scrollToBottom();
    };

    const clearMessageNodes = () => {
        if (!messagesEl) return;
        messagesEl.querySelectorAll('.chatbot-msg').forEach((node) => node.remove());
    };

    const loadHistory = async () => {
        if (loaded || loading || !historyUrl) return;
        loading = true;
        showStatus('');
        try {
            const response = await fetch(historyUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error('history');
            }
            const data = await response.json();
            loaded = true;
            clearMessageNodes();
            if (Array.isArray(data.messages) && data.messages.length > 0) {
                data.messages.forEach((msg) => appendMessage(msg, false));
            }
        } catch {
            showStatus('Chưa tải được lịch sử trò chuyện. Bạn vẫn có thể gửi câu hỏi mới.');
        } finally {
            loading = false;
        }
    };

    const setOpen = (open) => {
        if (!panel || !toggleBtn) return;
        root.classList.toggle('is-open', open);
        panel.hidden = !open;
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggleBtn.setAttribute('aria-label', open ? 'Đóng Trợ lý mua sắm AI' : 'Mở Trợ lý mua sắm AI');

        if (open) {
            if (window.shopMotion?.play) {
                window.shopMotion.play(panel, [
                    { opacity: 0, transform: 'translateY(12px) scale(.98)' },
                    { opacity: 1, transform: 'translateY(0) scale(1)' },
                ], 'base', 'enter');
            }
            loadHistory().then(() => scrollToBottom());
            setTimeout(() => input?.focus({ preventScroll: true }), 40);
        }
    };

    const sendMessage = async (rawText) => {
        const text = (rawText || '').trim();
        if (text.length < 2) {
            showStatus('Vui lòng nhập câu hỏi ít nhất 2 ký tự.');
            input?.focus();
            return;
        }
        if (sending || !sendUrl) return;

        sending = true;
        showStatus('');
        if (sendBtn) sendBtn.disabled = true;
        if (typingEl) typingEl.hidden = false;
        if (input) input.value = '';
        scrollToBottom();

        try {
            const response = await fetch(sendUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message: text }),
            });

            if (response.status === 422) {
                const payload = await response.json().catch(() => ({}));
                const firstErr = payload?.errors?.message?.[0] || payload?.message || 'Nội dung câu hỏi chưa hợp lệ.';
                showStatus(firstErr);
                if (input) input.value = text;
                return;
            }
            if (response.status === 429) {
                showStatus('Bạn đang gửi hơi nhanh. Vui lòng chờ một chút rồi thử lại.');
                if (input) input.value = text;
                return;
            }
            if (response.status === 419) {
                showStatus('Phiên làm việc vừa hết hạn. Vui lòng tải lại trang.');
                return;
            }
            if (!response.ok) {
                throw new Error('send');
            }

            const data = await response.json();
            if (data.user_message) appendMessage(data.user_message, true);
            if (data.assistant_message) appendMessage(data.assistant_message, true);
        } catch {
            showStatus('Không thể kết nối tới trợ lý lúc này. Vui lòng thử lại sau.');
            if (input) input.value = text;
        } finally {
            sending = false;
            if (sendBtn) sendBtn.disabled = false;
            if (typingEl) typingEl.hidden = true;
            input?.focus({ preventScroll: true });
            scrollToBottom();
        }
    };

    toggleBtn?.addEventListener('click', () => {
        setOpen(panel.hidden);
    });

    closeBtn?.addEventListener('click', () => {
        setOpen(false);
        toggleBtn?.focus({ preventScroll: true });
    });

    clearBtn?.addEventListener('click', async () => {
        if (!clearUrl || sending) return;
        showStatus('');
        try {
            const response = await fetch(clearUrl, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error('clear');
            }
            clearMessageNodes();
            if (welcomeEl) welcomeEl.hidden = false;
        } catch {
            showStatus('Chưa xóa được lịch sử trò chuyện. Vui lòng thử lại.');
        }
    });

    root.querySelectorAll('[data-chatbot-prompt]').forEach((chip) => {
        chip.addEventListener('click', () => {
            sendMessage(chip.dataset.chatbotPrompt || '');
        });
    });

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        sendMessage(input?.value || '');
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel && !panel.hidden) {
            setOpen(false);
            toggleBtn?.focus({ preventScroll: true });
        }
    });
})();
