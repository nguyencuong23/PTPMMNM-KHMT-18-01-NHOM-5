(() => {
    const forms = document.querySelectorAll('[data-wishlist-form]');
    if (forms.length === 0) return;

    const showToast = (message, isError = false) => {
        document.querySelectorAll('.toast[data-wishlist-toast]').forEach((el) => el.remove());

        const toast = document.createElement('div');
        toast.className = isError ? 'toast toast-error' : 'toast';
        toast.setAttribute('data-wishlist-toast', '');
        toast.setAttribute('role', isError ? 'alert' : 'status');
        toast.setAttribute('aria-live', isError ? 'assertive' : 'polite');
        toast.tabIndex = 0;
        toast.textContent = message;
        document.body.appendChild(toast);

        let timer = null;
        const scheduleClose = () => {
            clearTimeout(timer);
            timer = window.setTimeout(() => toast.remove(), 3000);
        };
        toast.addEventListener('mouseenter', () => clearTimeout(timer));
        toast.addEventListener('focusin', () => clearTimeout(timer));
        toast.addEventListener('mouseleave', scheduleClose);
        toast.addEventListener('focusout', scheduleClose);
        scheduleClose();
    };

    const syncButtons = (productId, saved) => {
        document.querySelectorAll(`[data-wishlist-form="${productId}"]`).forEach((form) => {
            const btn = form.querySelector('[data-wishlist-btn]');
            if (!btn) return;
            btn.classList.toggle('is-saved', saved);
            btn.setAttribute('aria-pressed', saved ? 'true' : 'false');

            const name = btn.getAttribute('data-product-name') || 'sản phẩm';
            btn.setAttribute('aria-label', saved ? `Bỏ yêu thích ${name}` : `Lưu yêu thích ${name}`);
            btn.setAttribute('title', saved ? 'Bỏ khỏi danh sách yêu thích' : 'Lưu vào danh sách yêu thích');

            const labelEl = btn.querySelector('[data-wishlist-text]');
            if (labelEl) {
                labelEl.textContent = saved ? 'Đã lưu yêu thích' : 'Lưu yêu thích';
            }
        });
    };

    const syncHeaderCount = (count) => {
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.querySelectorAll('[data-wishlist-badge]').forEach((badge) => {
            badge.textContent = String(count);
            if (!reduced) {
                window.shopMotion?.play(badge, [
                    { opacity: 0.65, transform: 'scale(1.18)' },
                    { opacity: 1, transform: 'scale(1)' },
                ]);
            }
        });
        document.querySelectorAll('[data-wishlist-header-link]').forEach((link) => {
            link.setAttribute('aria-label', `Sản phẩm yêu thích (${count} sản phẩm)`);
        });
    };

    forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const btn = form.querySelector('[data-wishlist-btn]');
            if (!btn || btn.disabled) return;

            const productId = form.getAttribute('data-wishlist-form');
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');

            try {
                const res = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    redirect: 'manual',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                if (res.status === 401 || res.type === 'opaqueredirect') {
                    window.location.href = '/login';
                    return;
                }

                if (res.status === 419) {
                    showToast('Phiên làm việc đã hết hạn. Vui lòng tải lại trang.', true);
                    return;
                }

                const data = await res.json().catch(() => null);
                if (!res.ok || !data || !data.ok) {
                    showToast(data?.message || 'Không thể cập nhật danh sách yêu thích. Vui lòng thử lại.', true);
                    return;
                }

                syncButtons(productId, Boolean(data.saved));
                syncHeaderCount(Number(data.count ?? 0));
                if (data.message) {
                    showToast(data.message, false);
                }
            } catch {
                showToast('Không thể kết nối máy chủ. Vui lòng thử lại sau.', true);
            } finally {
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
            }
        });
    });
})();
