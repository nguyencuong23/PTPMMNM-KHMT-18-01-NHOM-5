(() => {
    const menu = document.querySelector('[data-price-menu]');
    const rangeEl = menu?.querySelector('[data-price-range]');
    const form = menu?.closest('form');
    if (!menu || !rangeEl || !form) return;

    const vnd = new Intl.NumberFormat('vi-VN');
    const rangeMin = Number(rangeEl.dataset.rangeMin || 0);
    const rangeMax = Math.max(rangeMin, Number(rangeEl.dataset.rangeMax || 0));
    const minInput = rangeEl.querySelector('[data-range-bound="min"]');
    const maxInput = rangeEl.querySelector('[data-range-bound="max"]');
    const hiddenMin = rangeEl.querySelector('[data-range-hidden="min"]');
    const hiddenMax = rangeEl.querySelector('[data-range-hidden="max"]');
    const minLabel = rangeEl.querySelector('[data-range-min-label]');
    const maxLabel = rangeEl.querySelector('[data-range-max-label]');
    const fill = rangeEl.querySelector('[data-range-fill]');

    function sync(changedBound = null) {
        let minVal = Number(minInput.value);
        let maxVal = Number(maxInput.value);

        if (changedBound === 'min' && minVal > maxVal) {
            minVal = maxVal;
            minInput.value = String(minVal);
        } else if (changedBound === 'max' && maxVal < minVal) {
            maxVal = minVal;
            maxInput.value = String(maxVal);
        }

        if (minLabel) minLabel.textContent = `${vnd.format(minVal)} đ`;
        if (maxLabel) maxLabel.textContent = `${vnd.format(maxVal)} đ`;

        if (fill) {
            const span = rangeMax - rangeMin;
            if (span <= 0) {
                fill.style.left = '0%';
                fill.style.width = '100%';
            } else {
                const leftPct = ((minVal - rangeMin) / span) * 100;
                const rightPct = ((maxVal - rangeMin) / span) * 100;
                fill.style.left = `${leftPct}%`;
                fill.style.width = `${Math.max(0, rightPct - leftPct)}%`;
            }
        }

        minInput.style.zIndex = (rangeMax > rangeMin && minVal >= rangeMax) ? '4' : '';
        if (hiddenMin) hiddenMin.value = minVal > rangeMin ? String(minVal) : '';
        if (hiddenMax) hiddenMax.value = maxVal < rangeMax ? String(maxVal) : '';
    }

    minInput.addEventListener('input', () => sync('min'));
    maxInput.addEventListener('input', () => sync('max'));

    form.addEventListener('submit', () => {
        if (hiddenMin && hiddenMin.value === '') hiddenMin.disabled = true;
        if (hiddenMax && hiddenMax.value === '') hiddenMax.disabled = true;
    });

    menu.querySelector('[data-price-clear]')?.addEventListener('click', () => {
        minInput.value = String(rangeMin);
        maxInput.value = String(rangeMax);
        sync();
        form.requestSubmit();
    });

    document.addEventListener('click', (e) => {
        if (menu.open && !menu.contains(e.target)) menu.open = false;
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary')?.focus();
        }
    });

    sync();
})();
