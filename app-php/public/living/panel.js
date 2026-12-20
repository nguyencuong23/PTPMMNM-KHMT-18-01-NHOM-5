const panel = document.querySelector('[data-living-panel]');
const space = document.querySelector('#living-space');
const el = selector => panel.querySelector(selector);
const dispatch = (name, detail) => document.dispatchEvent(new CustomEvent('living:' + name, {detail}));
const cache = new Map();
let current = null;
let opener = null;
let pending = false;
let relatedRequest = 0;

function toast(message, error = false) {
    const slot = document.querySelector('#living-toast-template').content.firstElementChild.cloneNode(true);
    const text = slot.querySelector('p');
    text.textContent = message;
    text.setAttribute('role', error ? 'alert' : 'status');
    slot.querySelector('.toast').classList.toggle('toast-error', error);
    document.querySelector('[data-living-toast]')?.remove();
    slot.dataset.livingToast = '';
    (document.fullscreenElement || document.body).append(slot);
    window.activateToast?.(slot);
}

function selectedSku() {
    return current?.skus.find(sku => String(sku.id) === el('#living-sku').value);
}

function quantityState() {
    const sku = selectedSku();
    const input = el('#living-quantity');
    const quantity = input.valueAsNumber;
    const max = Math.min(999, sku?.stock ?? 0);
    el('[data-decrease]').disabled = !sku?.canBuy || quantity <= 1;
    el('[data-increase]').disabled = !sku?.canBuy || quantity >= max;
    const submit = el('[data-submit]');
    if (submit) {
        submit.disabled = pending || !sku?.canBuy || !Number.isInteger(quantity) || quantity < 1 || quantity > max;
        submit.textContent = pending ? 'Đang thêm…' : 'Thêm vào giỏ hàng';
    }
}

function renderSku() {
    const sku = selectedSku();
    const image = el('[data-photo]');
    image.src = sku.image;
    image.alt = sku.imageVerified ? current.name : '';
    el('[data-caption]').textContent = sku.imageVerified ? 'Ảnh sản phẩm' : 'Ảnh minh họa nhóm';
    el('[data-code]').textContent = 'SKU · ' + sku.code;
    el('[data-price]').textContent = sku.priceLabel;
    el('[data-stock]').textContent = sku.stockLabel;
    const details = [sku.unit ? 'Đơn vị: ' + sku.unit : ''];
    for (const [key, value] of Object.entries(sku.attributes || {})) {
        if (typeof value === 'string' || typeof value === 'number') details.push(key + ': ' + value);
    }
    const description = details.filter(Boolean).join(' · ');
    el('[data-attributes]').hidden = !description;
    el('[data-attributes]').textContent = description;
    const quantity = el('#living-quantity');
    quantity.value = '1';
    quantity.max = Math.min(999, sku.stock ?? 0);
    quantity.disabled = !sku.canBuy;
    el('[data-error]').hidden = true;
    quantityState();
}

async function loadRelated(item) {
    const request = ++relatedRequest;
    const region = el('[data-related]');
    region.textContent = 'Đang tìm sản phẩm thường mua cùng…';
    dispatch('related', []);
    try {
        let saved = cache.get(item.relatedUrl);
        if (!saved || saved.until < Date.now()) {
            const promise = fetch(item.relatedUrl, {headers: {Accept: 'application/json'}}).then(response => {
                if (!response.ok) throw Error();
                return response.json();
            });
            saved = {promise, until: Date.now() + 60000};
            cache.set(item.relatedUrl, saved);
        }
        const data = await saved.promise;
        if (request !== relatedRequest) return;
        if (!data.available) throw Error();
        region.textContent = data.items.length ? '' : 'Chưa có dữ liệu mua cùng cho sản phẩm này.';
        const codes = [];
        for (const row of data.items) {
            const target = (window.livingItems || []).find(entry => entry.code === row.code);
            const link = document.createElement(target ? 'button' : 'a');
            if (target) {
                link.type = 'button';
                link.addEventListener('click', () => dispatch('select', target));
                codes.push(target.code);
            } else {
                link.href = row.url;
            }
            link.textContent = target ? row.name + ' · Xem trong ' + document.querySelector('[data-room=' + target.room + ']').textContent.toLowerCase() : row.name;
            region.append(link);
        }
        dispatch('related', codes);
    } catch {
        if (request !== relatedRequest) return;
        region.textContent = 'Tạm thời chưa tải được gợi ý mua cùng.';
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.textContent = 'Thử tải lại gợi ý';
        retry.addEventListener('click', () => {
            cache.delete(item.relatedUrl);
            loadRelated(item);
        }, {once: true});
        region.append(retry);
    }
}

export function openProduct(item) {
    if (!panel || !item?.skus?.length) return;
    if (!current) opener = document.activeElement;
    current = item;
    panel.hidden = false;
    space.classList.add('panel-open');
    el('h2').textContent = item.name;
    el('[data-detail]').href = item.url;
    const select = el('#living-sku');
    select.replaceChildren(...item.skus.map(sku => new Option(sku.label || sku.code, sku.id)));
    select.value = item.skuId;
    el('[data-buy]').action = item.addUrl;
    const login = el('[data-living-login]');
    if (login) {
        const url = new URL(login.href);
        url.searchParams.set('living', item.code);
        login.href = url.href;
    }
    el('.living-panel-scroll').scrollTop = 0;
    renderSku();
    el('[data-close]').focus({preventScroll: true});
    loadRelated(item);
}

export function closeProduct() {
    if (!current) return;
    current = null;
    relatedRequest++;
    panel.hidden = true;
    panel.classList.remove('is-expanded');
    el('[data-sheet-toggle]').textContent = 'Mở rộng';
    el('[data-sheet-toggle]').setAttribute('aria-expanded', 'false');
    space.classList.remove('panel-open');
    dispatch('related', []);
    dispatch('close');
    if (opener?.isConnected) opener.focus({preventScroll: true});
}

function fly(photoUrl) {
    if (!window.shopMotion || !Element.prototype.animate || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const badge = document.querySelector('.mp-cart-badge');
    const target = (document.fullscreenElement ? el('.living-panel-head a') : badge)?.getBoundingClientRect();
    const from = el('[data-submit]')?.getBoundingClientRect();
    if (!target?.width || !from?.width || target.bottom <= 0 || target.top >= innerHeight) return;
    const image = new Image();
    image.src = photoUrl;
    image.alt = '';
    image.className = 'cart-flight';
    const x = from.x + from.width / 2;
    const y = from.y + from.height / 2;
    image.style.left = x + 'px';
    image.style.top = y + 'px';
    (document.fullscreenElement || document.body).append(image);
    const dx = target.x + target.width / 2 - x;
    const dy = target.y + target.height / 2 - y;
    const animation = image.animate([
        {transform: 'scale(1)', opacity: 1},
        {transform: 'translate(' + dx * .5 + 'px,' + (dy * .5 - 40) + 'px) scale(.65)', opacity: .9},
        {transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.2)', opacity: 0},
    ], {duration: window.shopMotion.time('expressive'), easing: window.shopMotion.ease('standard')});
    animation.onfinish = animation.oncancel = () => image.remove();
}

if (panel) {
    el('[data-close]').addEventListener('click', closeProduct);
    document.addEventListener('keydown', event => {
        if (current && event.key === 'Escape') closeProduct();
    });
    el('[data-sheet-toggle]').addEventListener('click', event => {
        const expanded = panel.classList.toggle('is-expanded');
        event.currentTarget.textContent = expanded ? 'Thu gọn' : 'Mở rộng';
        event.currentTarget.setAttribute('aria-expanded', String(expanded));
    });
    el('#living-sku').addEventListener('change', renderSku);
    el('#living-quantity').addEventListener('input', quantityState);
    for (const [selector, step] of [['[data-increase]', 1], ['[data-decrease]', -1]]) {
        el(selector).addEventListener('click', () => {
            const input = el('#living-quantity');
            input.value = Math.min(Number(input.max), Math.max(1, (input.valueAsNumber || 1) + step));
            quantityState();
        });
    }
    el('[data-buy]').addEventListener('submit', async event => {
        event.preventDefault();
        event.stopPropagation();
        const sku = selectedSku();
        if (!sku?.canBuy || pending || !el('[data-submit]') || !event.target.reportValidity()) return;
        const item = current;
        pending = true;
        quantityState();
        el('[data-error]').hidden = true;
        const body = new FormData(event.target);
        body.set('quoted_price', sku.price);
        try {
            const response = await fetch(item.addUrl, {method: 'POST', body, headers: {Accept: 'application/json'}});
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.ok) {
                const reason = response.status === 401 || response.status === 419 ? 'Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang.' : null;
                throw Error(reason || Object.values(data.errors || {}).flat()[0] || data.message || 'Chưa thể thêm sản phẩm. Vui lòng thử lại.');
            }
            const badge = document.querySelector('.mp-cart-badge');
            if (badge) badge.textContent = data.quantity;
            document.querySelector('[data-mini-cart-trigger]')?.setAttribute('aria-label', 'Giỏ hàng (' + data.quantity + ' sản phẩm)');
            const mini = document.querySelector('[data-mini-cart-panel]');
            if (mini) {
                const fragment = new DOMParser().parseFromString(data.miniCart, 'text/html');
                mini.replaceChildren(...fragment.body.childNodes);
            }
            if (current === item) fly(sku.image);
            toast('Đã thêm ' + item.name + ' vào giỏ hàng.');
        } catch (error) {
            const message = error instanceof TypeError ? 'Mất kết nối. Vui lòng kiểm tra giỏ hàng trước khi thử lại.' : error.message;
            if (current === item) {
                el('[data-error]').textContent = message;
                el('[data-error]').hidden = false;
            }
            toast(message, true);
        } finally {
            pending = false;
            if (current) quantityState();
        }
    });
}
