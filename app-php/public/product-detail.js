(() => {
    // 1. Product Gallery Thumbnail Switcher
    const mainImg = document.querySelector('[data-pdp-main-img]');
    const thumbBtns = Array.from(document.querySelectorAll('[data-pdp-thumb]'));
    if (mainImg && thumbBtns.length > 0) {
        thumbBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const src = btn.getAttribute('data-pdp-thumb');
                if (!src) return;
                mainImg.src = src;
                thumbBtns.forEach((other) => {
                    const active = other === btn;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            });
        });
    }

    // 2. Quantity Stepper
    const qtyInput = document.querySelector('[data-pdp-qty-input]');
    const minusBtn = document.querySelector('[data-pdp-qty-minus]');
    const plusBtn = document.querySelector('[data-pdp-qty-plus]');
    if (qtyInput && minusBtn && plusBtn) {
        const maxQty = Number(qtyInput.getAttribute('max')) || 99;
        const clamp = (val) => Math.max(1, Math.min(maxQty, val));

        minusBtn.addEventListener('click', () => {
            qtyInput.value = String(clamp((parseInt(qtyInput.value, 10) || 1) - 1));
        });

        plusBtn.addEventListener('click', () => {
            qtyInput.value = String(clamp((parseInt(qtyInput.value, 10) || 1) + 1));
        });

        qtyInput.addEventListener('change', () => {
            qtyInput.value = String(clamp(parseInt(qtyInput.value, 10) || 1));
        });
    }
})();
