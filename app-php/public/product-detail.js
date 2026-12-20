(() => {
    const zoom = document.querySelector('[data-zoom]');
    const image = document.querySelector('[data-pdp-main-img]');
    zoom.addEventListener('click', () => {
        if (zoom.hidden) return;
        const enlarged = zoom.getAttribute('aria-pressed') !== 'true';
        zoom.setAttribute('aria-pressed', String(enlarged));
        image.classList.toggle('is-enlarged', enlarged);
    });
    image.addEventListener('click', event => {
        if (zoom.hidden) return;
        const bounds = image.getBoundingClientRect();
        if (!image.classList.contains('is-enlarged')) {
            image.style.transformOrigin = ((event.clientX-bounds.left)/bounds.width*100)+'% '+((event.clientY-bounds.top)/bounds.height*100)+'%';
        }
        zoom.click();
    });
    let request = 0;
    async function changePhoto(data) {
        const revision = ++request;
        const note = document.querySelector('[data-photo-note]');
        const describe = () => {
            zoom.hidden = data.ownPhoto !== '1';
            note.textContent = zoom.hidden ? 'Ảnh minh họa danh mục, không thể hiện quy cách cụ thể.' : 'Ảnh của SKU ' + data.code;
        };
        if (image.src === data.photo) return describe();
        zoom.hidden = true;
        note.textContent = 'Đang tải ảnh quy cách…';
        const next = new Image();
        next.src = data.photo;
        try { await next.decode(); }
        catch {
            if (revision !== request) return;
            image.src = image.parentElement.dataset.original;
            note.textContent = 'Không tải được ảnh quy cách. Đang dùng ảnh minh họa.';
            return;
        }
        if (revision !== request) return;
        const previous = image.cloneNode(false);
        previous.removeAttribute('data-pdp-main-img');
        previous.alt = '';
        previous.style.cssText = 'position:absolute;inset:0;pointer-events:none';
        image.src = next.src;
        describe();
        const fade = window.shopMotion?.play(previous,[{opacity:1},{opacity:0}]);
        if (fade) {
            image.after(previous);
            fade.oncancel = fade.onfinish = () => previous.remove();
        }
    }
    zoom.addEventListener('keydown', event => {
        if (event.key === 'Escape' && image.classList.contains('is-enlarged')) zoom.click();
    });

    const variants = document.querySelectorAll('[data-variant-btn]');
    const form = document.getElementById('pdp-add-form');
    const qty = form?.elements.quantity;
    const minus = form?.querySelector('[data-pdp-qty-minus]');
    const plus = form?.querySelector('[data-pdp-qty-plus]');
    const error = document.getElementById('quantity-error');

    function validate(changed = true) {
        if (!qty) return;
        const max = Number(qty.max);
        const value = qty.valueAsNumber;
        const valid = !qty.disabled && Number.isInteger(value) && value >= 1 && value <= max;
        minus.disabled = qty.disabled || value <= 1;
        plus.disabled = qty.disabled || value >= max;
        document.querySelectorAll('[data-add-sku]').forEach(button => {
            button.disabled = !valid || !navigator.onLine;
        });
        if (changed || !error.textContent) {
            error.textContent = !navigator.onLine ? 'Mất kết nối. Vui lòng kiểm tra mạng.'
                : valid || qty.disabled ? '' : `Nhập số nguyên từ 1 đến ${max}.`;
        }
        qty.setAttribute('aria-invalid', String(!qty.disabled && !valid));
    }

    function selectVariant(variant) {
        const data = variant.dataset;
        variants.forEach(other => {
            other.classList.toggle('is-active', other === variant);
            other.setAttribute('aria-current', String(other === variant));
        });
        document.querySelector('[data-pdp-sku-code]').textContent = data.code;
        document.querySelector('[data-variant-selected]').textContent = data.label;
        document.querySelector('[data-sku-unit]').textContent = data.unit || '—';
        document.querySelector('[data-attributes-text]').textContent = data.attributes;
        if (image.classList.contains('is-enlarged')) zoom.click();
        image.parentElement.querySelector('img:not([data-pdp-main-img])')?.remove();
        changePhoto(data);
        window.shopMotion?.play(document.querySelector('.mp-price-box'),[{opacity:.55,translate:'0 3px'},{opacity:1,translate:'none'}]);
        document.querySelectorAll('[data-price]').forEach(el => el.textContent = data.priceText);
        document.querySelectorAll('[data-stock]').forEach(el => {
            el.textContent = data.status;
            el.className = el.className.replace(/is-\w+/, 'is-' + data.level);
        });
        if (!form) return;
        form.elements.sku_id.value = data.id;
        form.elements.quoted_price.value = data.quote;
        qty.max = data.available || '1';
        qty.value = '1';
        qty.disabled = Number(data.available) === 0;
        validate();
    }

    variants.forEach(variant => variant.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        selectVariant(variant);
        history.replaceState(null, '', variant.href);
    }));
    for (const [button,delta] of [[minus,-1],[plus,1]]) {
        button?.addEventListener('click', () => {
            qty.value = Math.max(1, Math.min(Number(qty.max), (parseInt(qty.value,10) || 0) + delta));
            validate();
        });
    }
    qty?.addEventListener('input', () => validate());
    window.addEventListener('online', () => validate());
    window.addEventListener('offline', () => validate());
    validate(false);
})();
