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

    // 2. Interactive Product Variants Selector
    const variantBtns = Array.from(document.querySelectorAll('[data-variant-btn]'));
    const variantInput = document.querySelector('[data-variant-input]');
    const variantLabel = document.querySelector('[data-variant-selected]');
    const skuEl = document.querySelector('[data-pdp-sku-code]');
    const baseSku = skuEl?.getAttribute('data-base-sku') || '';

    if (variantBtns.length > 0) {
        variantBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const code = btn.getAttribute('data-variant-code') || '';
                const label = btn.getAttribute('data-variant-label') || '';

                variantBtns.forEach((other) => {
                    const active = other === btn;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });

                if (variantInput) variantInput.value = code;
                if (variantLabel) variantLabel.textContent = label;
                if (skuEl && baseSku) {
                    skuEl.textContent = code && code !== 'STD' ? `${baseSku}-${code}` : baseSku;
                }
            });
        });
    }

    // 3. Quantity Stepper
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
