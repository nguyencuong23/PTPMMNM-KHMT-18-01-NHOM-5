(() => {
    const forms = document.querySelectorAll('.cart-stepper-form');
    if (forms.length === 0) return;

    const totalHeading = document.querySelector('[data-cart-total-heading]');
    const qtyLabels = document.querySelectorAll('[data-cart-total-qty]');
    const headerBadges = document.querySelectorAll('.mp-cart-badge');
    let busy = false;

    forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            const submitter = event.submitter;
            const action = submitter?.getAttribute('value');
            if (action !== 'plus' && action !== 'minus') return;

            event.preventDefault();
            if (busy) return;
            busy = true;
            const line = form.closest('.cart-line');
            const qtyEl = form.querySelector('.cart-qty-value');
            const minusBtn = form.querySelector('.cart-qty-btn:first-child');
            const subtotalEl = line?.querySelector('.cart-subtotal');

            form.setAttribute('aria-busy', 'true');
            const buttons = form.querySelectorAll('button');
            const restoreFocus = document.activeElement === submitter;
            buttons.forEach((b) => { b.disabled = true; });

            try {
                const body = new FormData(form);
                body.set('action', action);

                const res = await fetch(form.getAttribute('action'), {
                    method: 'POST', redirect: 'manual',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body,
                });
                if (res.type === 'opaqueredirect') {
                    window.location.reload();
                    return;
                }
                if (!res.ok) throw new Error();

                const data = await res.json();
                if (!data.ok) {
                    window.location.reload();
                    return;
                }

                document.querySelector('[data-cart-error]').hidden = true;
                if (qtyEl) qtyEl.textContent = String(data.quantity);
                if (subtotalEl && data.subtotal_formatted) subtotalEl.textContent = data.subtotal_formatted;
                if (totalHeading && data.selected_total) {
                    totalHeading.textContent = `Tạm tính ${data.selected_total}`;
                }
                const selectedQty = document.querySelector('[data-cart-selected-qty]');
                if (selectedQty) selectedQty.textContent = `${data.selected_qty} sản phẩm`;
                if (typeof data.selected_available === 'boolean' && data.selected_available !== Boolean(document.querySelector('.cart-checkout-btn'))) {
                    window.location.reload();
                    return;
                }
                qtyLabels.forEach((el) => {
                    const fmt = el.getAttribute('data-cart-total-qty');
                    el.textContent = fmt === 'parens' ? `(${data.total_qty} sản phẩm)` : `${data.total_qty} sản phẩm`;
                });
                headerBadges.forEach((badge) => {
                    badge.textContent = String(data.total_qty);
                });
                requestAnimationFrame(() => {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    for (const element of [qtyEl, subtotalEl, totalHeading, ...headerBadges]) {
                        window.shopMotion?.play(element,[{opacity:.65,translate:'0 -3px'},{opacity:1,translate:'none'}]);
                    }
                });
                document.querySelectorAll('.cart-page input[name="version"]').forEach(el => el.value = data.version);
                const mini = document.querySelector('[data-mini-line="' + form.dataset.line + '"]');
                if (mini) {
                    const qty = mini.querySelector('.mp-mini-cart-qty');
                    qty.textContent = qty.textContent.replace(/× \d+$/, '× ' + data.quantity);
                    mini.querySelector('.mp-mini-cart-price').textContent = data.subtotal_formatted;
                }
                const total = document.querySelector('.mp-mini-cart-total strong');
                if (total) total.textContent = data.total_formatted;
                const count = document.querySelector('.mp-mini-cart-count');
                if (count) count.textContent = data.total_qty + ' sản phẩm';
                document.querySelector('[data-mini-cart-trigger]')?.setAttribute('aria-label', 'Giỏ hàng (' + data.total_qty + ' sản phẩm)');
                if (!document.querySelector('.cart-checkout-btn')) window.location.reload();

                // Switch minus button between confirm-remove (qty === 1) and direct minus (qty > 1)
                if (minusBtn) {
                    if (data.quantity <= 1) {
                        minusBtn.type = 'button';
                        minusBtn.removeAttribute('name');
                        minusBtn.removeAttribute('value');
                        minusBtn.setAttribute('data-confirm-remove', '');
                        minusBtn.setAttribute('aria-haspopup', 'dialog');
                    } else {
                        minusBtn.type = 'submit';
                        minusBtn.setAttribute('name', 'action');
                        minusBtn.setAttribute('value', 'minus');
                        minusBtn.removeAttribute('data-confirm-remove');
                        minusBtn.removeAttribute('aria-haspopup');
                    }
                }
            } catch {
                const error = document.querySelector('[data-cart-error]');
                error.hidden = false;
                error.textContent = 'Chưa xác nhận được thay đổi. Vui lòng tải lại giỏ hàng trước khi thử lại.';
            } finally {
                form.removeAttribute('aria-busy');
                busy = false;
                buttons.forEach(b => b.disabled = b.value === 'plus' && Number(qtyEl.textContent) >= Number(form.dataset.limit));
                if (restoreFocus && document.activeElement === document.body) {
                    (submitter.disabled ? minusBtn : submitter).focus({preventScroll:true});
                }
            }
        });
    });
})();
