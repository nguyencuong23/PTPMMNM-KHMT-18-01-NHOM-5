(() => {
    const forms = document.querySelectorAll('.cart-stepper-form');
    if (forms.length === 0) return;

    const totalHeading = document.querySelector('[data-cart-total-heading]');
    const qtyLabels = document.querySelectorAll('[data-cart-total-qty]');
    const headerBadges = document.querySelectorAll('.mp-cart-badge');
    const versionInput = document.querySelector('input[name="version"]');
    const removeDialog = document.getElementById('remove-item');
    const confirmRemoval = removeDialog?.querySelector('[value="remove"]');

    forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            const submitter = event.submitter;
            const action = submitter?.getAttribute('value');
            if (action !== 'plus' && action !== 'minus') return;

            event.preventDefault();
            const line = form.closest('.cart-line');
            const qtyEl = form.querySelector('.cart-qty-value');
            const minusBtn = form.querySelector('.cart-qty-btn:first-child');
            const subtotalEl = line?.querySelector('.cart-subtotal');

            form.setAttribute('aria-busy', 'true');
            const buttons = form.querySelectorAll('button');
            buttons.forEach((b) => { b.disabled = true; });

            try {
                const body = new FormData(form);
                body.set('action', action);

                const res = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body,
                });
                if (!res.ok) {
                    form.submit();
                    return;
                }

                const data = await res.json();
                if (!data.ok || !data.available || !versionInput) {
                    window.location.reload();
                    return;
                }

                if (qtyEl) qtyEl.textContent = String(data.quantity);
                if (subtotalEl && data.subtotal_formatted) subtotalEl.textContent = data.subtotal_formatted;
                if (totalHeading && data.total_formatted) {
                    totalHeading.textContent = `Tổng tiền ${data.total_formatted}`;
                }
                qtyLabels.forEach((el) => {
                    const fmt = el.getAttribute('data-cart-total-qty');
                    el.textContent = fmt === 'parens' ? `(${data.total_qty} sản phẩm)` : `${data.total_qty} sản phẩm`;
                });
                headerBadges.forEach((badge) => {
                    badge.textContent = String(data.total_qty);
                });
                if (versionInput && data.version) {
                    versionInput.value = data.version;
                }

                // Switch minus button between confirm-remove (qty === 1) and direct minus (qty > 1)
                if (minusBtn) {
                    if (data.quantity <= 1) {
                        minusBtn.type = 'button';
                        minusBtn.removeAttribute('name');
                        minusBtn.removeAttribute('value');
                        minusBtn.setAttribute('data-confirm-remove', '');
                        minusBtn.setAttribute('aria-haspopup', 'dialog');
                        minusBtn.onclick = () => {
                            if (confirmRemoval && removeDialog) {
                                confirmRemoval.setAttribute('form', form.id);
                                removeDialog.showModal();
                            }
                        };
                    } else {
                        minusBtn.type = 'submit';
                        minusBtn.setAttribute('name', 'action');
                        minusBtn.setAttribute('value', 'minus');
                        minusBtn.removeAttribute('data-confirm-remove');
                        minusBtn.removeAttribute('aria-haspopup');
                        minusBtn.onclick = null;
                    }
                }
            } catch {
                form.submit();
            } finally {
                form.removeAttribute('aria-busy');
                buttons.forEach((b) => { b.disabled = false; });
            }
        });
    });
})();
