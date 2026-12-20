(() => {
    const wrap = document.querySelector('[data-search-suggest]');
    if (!wrap) return;

    const form = wrap.querySelector('form');
    const input = wrap.querySelector('#global-product-search');
    const panel = wrap.querySelector('[data-suggest-panel]');
    const endpoint = wrap.getAttribute('data-suggest-url');
    const homeUrl = wrap.getAttribute('data-home-url') || '/';

    if (!form || !input || !panel || !endpoint) return;

    const STORAGE_KEY = 'tty_recent_searches';
    const POPULAR_TERMS = [
        ['Kem đánh răng', 'Kem'], ['Bàn chải', 'Bàn chải'], ['Túi đựng', 'BAG'],
        ['Cốc & ly', 'MUG'], ['Đèn chiếu sáng', 'LIGHT'], ['Đồng hồ', 'CLOCK'],
    ];
    const SVG_NS = 'http://www.w3.org/2000/svg';

    let debounceTimer = null;
    let controller = null;
    let activeIndex = -1;

    function getRecent() {
        try {
            const raw = window.localStorage.getItem(STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed)
                ? parsed.filter((v) => typeof v === 'string' && v.trim() !== '').slice(0, 5)
                : [];
        } catch {
            return [];
        }
    }

    function saveRecent(term) {
        const clean = term.trim();
        if (!clean) return;
        const next = [clean, ...getRecent().filter((item) => item.toLowerCase() !== clean.toLowerCase())].slice(0, 5);
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
        } catch {
            // Ignore storage quota errors
        }
    }

    function clearRecent() {
        try {
            window.localStorage.removeItem(STORAGE_KEY);
        } catch {
            // Ignore
        }
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function makeIcon(type) {
        const svg = document.createElementNS(SVG_NS, 'svg');
        svg.setAttribute('width', '14');
        svg.setAttribute('height', '14');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');

        if (type === 'clock') {
            const circle = document.createElementNS(SVG_NS, 'circle');
            circle.setAttribute('cx', '12');
            circle.setAttribute('cy', '12');
            circle.setAttribute('r', '9');
            const path = document.createElementNS(SVG_NS, 'path');
            path.setAttribute('d', 'M12 7v5l3 2');
            svg.append(circle, path);
        } else {
            const circle = document.createElementNS(SVG_NS, 'circle');
            circle.setAttribute('cx', '11');
            circle.setAttribute('cy', '11');
            circle.setAttribute('r', '7');
            const path = document.createElementNS(SVG_NS, 'path');
            path.setAttribute('d', 'm20 20-3.5-3.5');
            svg.append(circle, path);
        }

        return svg;
    }

    function appendHighlighted(target, text, query) {
        const value = String(text);
        const cleanQuery = query.trim();
        if (!cleanQuery) {
            target.textContent = value;
            return;
        }

        const lowerValue = value.toLowerCase();
        const lowerQuery = cleanQuery.toLowerCase();
        let cursor = 0;

        while (cursor < value.length) {
            const found = lowerValue.indexOf(lowerQuery, cursor);
            if (found === -1) {
                target.append(document.createTextNode(value.slice(cursor)));
                break;
            }
            if (found > cursor) {
                target.append(document.createTextNode(value.slice(cursor, found)));
            }
            const mark = document.createElement('mark');
            mark.textContent = value.slice(found, found + cleanQuery.length);
            target.append(mark);
            cursor = found + cleanQuery.length;
        }
    }

    function searchUrl(term) {
        const url = new URL(homeUrl, window.location.origin);
        url.searchParams.set('q', term);
        url.hash = 'san-pham';
        return url.toString();
    }

    function openPanel() {
        panel.hidden = false;
        panel.scrollTop = 0;
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
        input.setAttribute('aria-expanded', 'true');
    }

    function closePanel() {
        clearTimeout(debounceTimer);
        controller?.abort();
        input.removeAttribute('aria-activedescendant');
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    }

    function getOptions() {
        return Array.from(panel.querySelectorAll('[data-suggest-option]'));
    }

    function updateActiveOption(nextIndex) {
        const options = getOptions();
        if (options.length === 0) {
            activeIndex = -1;
            return;
        }
        activeIndex = (nextIndex + options.length) % options.length;
        options.forEach((opt, i) => {
            const isCurrent = i === activeIndex;
            opt.classList.toggle('is-highlighted', isCurrent);
            opt.setAttribute('aria-selected', isCurrent ? 'true' : 'false');
            if (isCurrent) {
                opt.id = 'suggest-option-' + i;
                input.setAttribute('aria-activedescendant', opt.id);
                opt.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    function buildChip(term, iconType, label = term) {
        const link = el('a', 'mp-suggest-chip');
        link.href = searchUrl(term);
        link.setAttribute('data-suggest-option', '');
        link.setAttribute('role', 'option');
        link.setAttribute('aria-selected', 'false');
        link.append(makeIcon(iconType), el('span', '', label));
        return link;
    }

    function renderIdleState() {
        const fragment = document.createDocumentFragment();
        const recent = getRecent();

        if (recent.length > 0) {
            const group = el('div', 'mp-suggest-group');
            const head = el('div', 'mp-suggest-head');
            const clearBtn = el('button', 'mp-suggest-clear', 'Xóa lịch sử');
            clearBtn.type = 'button';
            clearBtn.addEventListener('click', (event) => {
                event.preventDefault();
                clearRecent();
                renderIdleState();
                input.focus();
            });
            head.append(el('span', '', 'Tìm kiếm gần đây'), clearBtn);

            const chips = el('div', 'mp-suggest-chips');
            recent.forEach((term) => chips.append(buildChip(term, 'clock')));

            group.append(head, chips);
            fragment.append(group);
        }

        const popularGroup = el('div', 'mp-suggest-group');
        const popularHead = el('div', 'mp-suggest-head');
        popularHead.append(el('span', '', 'Tìm theo danh mục'));
        const popularChips = el('div', 'mp-suggest-chips');
        POPULAR_TERMS.forEach(([label, term]) => popularChips.append(buildChip(term, 'search', label)));
        popularGroup.append(popularHead, popularChips);
        fragment.append(popularGroup);

        panel.replaceChildren(fragment);
        activeIndex = -1;
        openPanel();
    }

    function buildThumb(item) {
        const box = el('span', 'mp-suggest-thumb');
        const img = document.createElement('img');
        img.src = item.image;
        img.alt = '';
        if (item.is_essentials) {
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = 'cover';
        } else {
            img.style.width = `${item.size * 100}%`;
            img.style.left = `-${item.col * 100}%`;
            img.style.top = `-${item.row * 100}%`;
        }
        box.append(img);
        return box;
    }

    function renderResults(query, items) {
        const fragment = document.createDocumentFragment();

        if (items.length === 0) {
            const empty = el('div', 'mp-suggest-empty');
            const msg = document.createElement('p');
            msg.append(
                document.createTextNode('Không tìm thấy sản phẩm khớp với '),
                el('strong', '', `“${query}”`),
                document.createTextNode('.')
            );
            const allLink = el('a', 'mp-suggest-all', 'Tìm trong toàn bộ cửa hàng →');
            allLink.href = searchUrl(query);
            allLink.setAttribute('data-suggest-option', '');
            allLink.setAttribute('role', 'option');
            allLink.setAttribute('aria-selected', 'false');
            empty.append(msg, allLink);
            fragment.append(empty);

            panel.replaceChildren(fragment);
            activeIndex = -1;
            openPanel();
            return;
        }

        const group = el('div', 'mp-suggest-group');
        const head = el('div', 'mp-suggest-head');
        head.append(el('span', '', 'Gợi ý sản phẩm'), el('span', 'mp-suggest-count', `${items.length} kết quả nhanh`));

        const list = el('ul', 'mp-suggest-list');
        list.setAttribute('role', 'presentation');

        items.forEach((item) => {
            const li = document.createElement('li');
            const link = el('a', 'mp-suggest-item');
            link.href = item.url;
            link.setAttribute('data-suggest-option', '');
            link.setAttribute('role', 'option');
            link.setAttribute('aria-selected', 'false');

            const meta = el('span', 'mp-suggest-meta');
            const nameEl = el('strong', 'mp-suggest-name');
            appendHighlighted(nameEl, item.name, query);

            const skuEl = el('span', 'mp-suggest-sku');
            skuEl.append(document.createTextNode('Mã '));
            appendHighlighted(skuEl, item.stock_code, query);

            meta.append(nameEl, skuEl);
            link.append(buildThumb(item), meta, el('span', 'mp-suggest-price', item.price));
            li.append(link);
            list.append(li);
        });

        const allLink = el('a', 'mp-suggest-all');
        allLink.href = searchUrl(query);
        allLink.setAttribute('data-suggest-option', '');
        allLink.setAttribute('role', 'option');
        allLink.setAttribute('aria-selected', 'false');
        allLink.append(
            document.createTextNode('Xem tất cả kết quả cho “'),
            el('strong', '', query),
            document.createTextNode('” →')
        );

        group.append(head, list, allLink);
        fragment.append(group);

        panel.replaceChildren(fragment);
        activeIndex = -1;
        openPanel();
    }

    function renderLoading() {
        const group = el('div', 'mp-suggest-group');
        const head = el('div', 'mp-suggest-head');
        head.append(el('span', '', 'Đang tìm gợi ý...'));
        const list = el('div', 'mp-suggest-skeletons');
        for (let i = 0; i < 3; i += 1) {
            const row = el('div', 'mp-suggest-skel-row');
            row.append(el('span', 'mp-skel-box'), el('span', 'mp-skel-line'));
            list.append(row);
        }
        group.append(head, list);
        panel.replaceChildren(group);
        openPanel();
    }

    async function fetchSuggestions(query) {
        if (controller) controller.abort();
        controller = new AbortController();
        renderLoading();

        try {
            const url = new URL(endpoint, window.location.origin);
            url.searchParams.set('q', query);
            const res = await fetch(url.toString(), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!res.ok) throw new Error();
            const data = await res.json();
            if (input.value.trim() !== query) return;
            renderResults(query, Array.isArray(data.items) ? data.items : []);
        } catch (err) {
            if (err.name === 'AbortError' || input.value.trim() !== query) return;
            const retry = el('button', 'mp-suggest-retry', 'Thử lại');
            retry.type = 'button';
            retry.addEventListener('click', () => {
                if (document.activeElement === input) fetchSuggestions(query);
                else input.focus();
            });
            const error = el('div', 'mp-suggest-empty', 'Chưa tải được gợi ý. ');
            error.append(retry);
            panel.replaceChildren(error);
            openPanel();
        }
    }

    wrap.addEventListener('focusout', event => {
        if (event.relatedTarget && !wrap.contains(event.relatedTarget)) closePanel();
    });
    input.addEventListener('focus', () => {
        const value = input.value.trim();
        if (value === '') {
            renderIdleState();
        } else {
            fetchSuggestions(value);
        }
    });

    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        controller?.abort();
        activeIndex = -1;
        input.removeAttribute('aria-activedescendant');
        const value = input.value.trim();
        if (value === '') {
            renderIdleState();
            return;
        }
        debounceTimer = window.setTimeout(() => fetchSuggestions(value), 180);
    });

    input.addEventListener('keydown', (event) => {
        if (panel.hidden && event.key !== 'Escape') return;
        const options = getOptions();

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            updateActiveOption(activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            updateActiveOption(activeIndex <= 0 ? options.length - 1 : activeIndex - 1);
        } else if (event.key === 'Enter' && activeIndex >= 0 && options[activeIndex]) {
            event.preventDefault();
            const target = options[activeIndex];
            const query = input.value.trim();
            if (query) saveRecent(query);
            window.location.href = target.getAttribute('href');
        } else if (event.key === 'Escape') {
            closePanel();
        }
    });

    form.addEventListener('submit', () => {
        const value = input.value.trim();
        if (value) saveRecent(value);
        closePanel();
    });

    document.addEventListener('click', (event) => {
        if (!event.composedPath().includes(wrap)) {
            closePanel();
        }
    });
})();
