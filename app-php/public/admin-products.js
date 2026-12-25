(() => {
    const panel = document.querySelector('[data-products-panel]');
    if (!panel) {
        return;
    }

    const STATUS_LABELS = {
        active: 'Đang bán',
        hidden: 'Đã ẩn',
    };

    let activeRequest = null;

    function isPlainLeftClick(event) {
        return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
    }

    function normalizeFilter(value) {
        return value === 'active' || value === 'hidden' ? value : 'all';
    }

    function buildFilterUrl(form) {
        const url = new URL(form.action, window.location.origin);
        const formData = new FormData(form);

        for (const [key, rawValue] of formData.entries()) {
            const val = String(rawValue || '').trim();
            if (val === '' || (key === 'status' && val === 'all')) {
                continue;
            }
            url.searchParams.set(key, val);
        }

        return url.toString();
    }

    let filterDebounce = null;

    function navigateWithParams(updates) {
        const url = new URL(window.location.href);
        url.searchParams.delete('page');
        Object.entries(updates).forEach(([key, value]) => {
            if (value === null || value === undefined || value === '') {
                url.searchParams.delete(key);
            } else {
                url.searchParams.set(key, String(value));
            }
        });
        fetchAndSwap(url.toString(), true);
    }

    function syncLocalStateLinks(filter) {
        const querySuffix = filter === 'all' ? '' : `?status=${encodeURIComponent(filter)}`;

        panel.querySelectorAll('[data-edit-link]').forEach((link) => {
            const baseHref = link.dataset.baseHref;
            if (baseHref) {
                link.href = `${baseHref}${querySuffix}`;
            }
        });

        panel.querySelectorAll('[data-return-status]').forEach((input) => {
            input.value = filter === 'all' ? '' : filter;
        });

        const searchForm = panel.querySelector('[data-search-form]');
        if (searchForm) {
            let statusInput = searchForm.querySelector('[data-search-status]');
            if (filter === 'all') {
                if (statusInput) {
                    statusInput.remove();
                }
            } else {
                if (!statusInput) {
                    statusInput = document.createElement('input');
                    statusInput.type = 'hidden';
                    statusInput.name = 'status';
                    statusInput.dataset.searchStatus = '';
                    searchForm.prepend(statusInput);
                }
                statusInput.value = filter;
            }
        }
    }

    function setActiveTab(filter) {
        panel.dataset.currentFilter = filter;
        panel.querySelectorAll('[data-filter-tab]').forEach((tab) => {
            if (tab.dataset.filterTab === filter) {
                tab.setAttribute('aria-current', 'page');
            } else {
                tab.removeAttribute('aria-current');
            }
        });
    }

    function applyLocalFilter(filter) {
        activeRequest?.abort();

        const normalized = normalizeFilter(filter);
        setActiveTab(normalized);
        syncLocalStateLinks(normalized);

        const totalCount = Number(panel.dataset.totalCount || 0);
        const serverEmpty = panel.querySelector('[data-server-empty]');

        if (totalCount === 0 && serverEmpty) {
            return;
        }

        const tableWrap = panel.querySelector('[data-products-table]');
        const filterEmpty = panel.querySelector('[data-filter-empty]');
        const filterEmptyMessage = panel.querySelector('[data-filter-empty-message]');
        const rows = panel.querySelectorAll('tbody tr[data-product-status]');
        let visibleCount = 0;

        rows.forEach((row) => {
            const matches = normalized === 'all' || row.dataset.productStatus === normalized;
            row.hidden = !matches;
            if (matches) {
                visibleCount += 1;
            }
        });

        if (tableWrap) {
            tableWrap.hidden = visibleCount === 0;
        }

        if (filterEmpty) {
            filterEmpty.hidden = visibleCount > 0;
            if (visibleCount === 0 && filterEmptyMessage) {
                filterEmptyMessage.textContent = normalized === 'all'
                    ? 'Chưa có sản phẩm nào.'
                    : `Chưa có sản phẩm nào ở trạng thái ${STATUS_LABELS[normalized]}.`;
            }
        }
    }

    async function fetchAndSwap(url, pushHistory) {
        if (activeRequest) {
            activeRequest.abort();
        }

        const controller = new AbortController();
        activeRequest = controller;
        panel.classList.add('is-loading');
        panel.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
                },
                signal: controller.signal,
            });

            if (controller.signal.aborted) {
                return;
            }

            if (!response.ok) {
                window.location.href = url;
                return;
            }

            const html = await response.text();
            if (controller.signal.aborted) {
                return;
            }

            const doc = new DOMParser().parseFromString(html, 'text/html');
            const incomingPanel = doc.querySelector('[data-products-panel]');

            if (!incomingPanel) {
                window.location.href = url;
                return;
            }

            const incomingNodes = Array.from(incomingPanel.childNodes).map((node) => document.importNode(node, true));
            panel.replaceChildren(...incomingNodes);
            panel.dataset.canFilterLocally = incomingPanel.dataset.canFilterLocally || 'false';
            panel.dataset.currentFilter = incomingPanel.dataset.currentFilter || 'all';
            panel.dataset.totalCount = incomingPanel.dataset.totalCount || '0';
            window.initAdminTables?.(panel);

            const finalUrl = response.url || url;
            if (pushHistory) {
                window.history.pushState({ url: finalUrl }, '', finalUrl);
            }
        } catch {
            if (controller.signal.aborted) {
                return;
            }
            window.location.href = url;
        } finally {
            if (activeRequest === controller) {
                activeRequest = null;
                panel.classList.remove('is-loading');
                panel.removeAttribute('aria-busy');
            }
        }
    }

    panel.addEventListener('click', (event) => {
        if (!isPlainLeftClick(event)) {
            return;
        }

        const tab = event.target.closest('[data-filter-tab]');
        if (tab && panel.contains(tab)) {
            event.preventDefault();
            const targetFilter = normalizeFilter(tab.dataset.filterTab);

            if (panel.dataset.canFilterLocally === 'true') {
                applyLocalFilter(targetFilter);
                if (window.location.href !== tab.href) {
                    window.history.pushState({ filter: targetFilter, url: tab.href }, '', tab.href);
                }
            } else {
                fetchAndSwap(tab.href, true);
            }
            return;
        }

        const resetLink = event.target.closest('[data-filter-reset]');
        if (resetLink && panel.contains(resetLink)) {
            event.preventDefault();
            if (panel.dataset.canFilterLocally === 'true') {
                applyLocalFilter('all');
                if (window.location.href !== resetLink.href) {
                    window.history.pushState({ filter: 'all', url: resetLink.href }, '', resetLink.href);
                }
            } else {
                fetchAndSwap(resetLink.href, true);
            }
            return;
        }

        const clearLink = event.target.closest('[data-clear-filters]');
        if (clearLink && panel.contains(clearLink)) {
            const adtRoot = clearLink.closest('[data-adt-root]');
            const targetUrl = clearLink.getAttribute('href') || adtRoot?.getAttribute('data-reset-url');
            if (!targetUrl) {
                return;
            }
            event.preventDefault();
            if (clearLink.hasAttribute('data-adt-clear') && adtRoot?.getAttribute('data-has-server-filters') !== 'true') {
                return;
            }
            fetchAndSwap(targetUrl, true);
            return;
        }

        const popClear = event.target.closest('[data-col-popover-clear]');
        if (popClear && panel.contains(popClear)) {
            const popover = popClear.closest('[data-col-popover]');
            const serverInput = popover?.querySelector('[data-server-col]');
            const serverRange = popover?.querySelector('[data-server-range]');
            const serverDateRange = popover?.querySelector('[data-server-date-range]');
            if (serverInput) {
                clearTimeout(filterDebounce);
                navigateWithParams({ [serverInput.dataset.serverCol]: '' });
                return;
            }
            if (serverDateRange) {
                const prefix = serverDateRange.dataset.serverDateRange;
                navigateWithParams({ [`${prefix}_from`]: '', [`${prefix}_to`]: '' });
                return;
            }
            if (serverRange) {
                const prefix = serverRange.dataset.serverRange;
                navigateWithParams({ [`${prefix}_min`]: '', [`${prefix}_max`]: '' });
                return;
            }
        }

        const sortBtn = event.target.closest('[data-sort-trigger]');
        const sortTh = sortBtn?.closest('th[data-server-sort]');
        if (sortTh && panel.contains(sortTh)) {
            event.preventDefault();
            const col = sortTh.dataset.serverSort;
            const current = sortTh.getAttribute('aria-sort');
            if (current === 'ascending') {
                navigateWithParams({ sort: col, dir: 'desc' });
            } else if (current === 'descending') {
                navigateWithParams({ sort: '', dir: '' });
            } else {
                navigateWithParams({ sort: col, dir: 'asc' });
            }
            return;
        }

        const pageLink = event.target.closest('[data-pagination-link]');
        if (pageLink && panel.contains(pageLink)) {
            event.preventDefault();
            fetchAndSwap(pageLink.href, true);
        }
    });

    panel.addEventListener('input', (event) => {
        const input = event.target.closest('input[data-server-col]:not([type="hidden"])');
        if (!input || !panel.contains(input)) {
            return;
        }
        clearTimeout(filterDebounce);
        const col = input.dataset.serverCol;
        const val = input.value.trim();
        filterDebounce = setTimeout(() => {
            navigateWithParams({ [col]: val });
        }, 350);
    });

    panel.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') {
            return;
        }
        const input = event.target.closest('input[data-server-col]:not([type="hidden"])');
        if (!input || !panel.contains(input)) {
            return;
        }
        event.preventDefault();
        clearTimeout(filterDebounce);
        navigateWithParams({ [input.dataset.serverCol]: input.value.trim() });
    });

    panel.addEventListener('change', (event) => {
        const selectInput = event.target.closest('input[type="hidden"][data-server-col]');
        if (selectInput && panel.contains(selectInput)) {
            navigateWithParams({ [selectInput.dataset.serverCol]: selectInput.value });
            return;
        }

        const dateBound = event.target.closest('[data-server-date-range] [data-date-bound]');
        if (dateBound && panel.contains(dateBound)) {
            const dateEl = dateBound.closest('[data-server-date-range]');
            const prefix = dateEl.dataset.serverDateRange;
            const fromVal = (dateEl.querySelector('[data-date-bound="from"]')?.value || '').trim();
            const toVal = (dateEl.querySelector('[data-date-bound="to"]')?.value || '').trim();
            navigateWithParams({
                [`${prefix}_from`]: fromVal,
                [`${prefix}_to`]: toVal,
            });
            return;
        }

        const rangeBound = event.target.closest('[data-server-range] [data-range-bound]');
        if (rangeBound && panel.contains(rangeBound)) {
            const rangeEl = rangeBound.closest('[data-server-range]');
            const prefix = rangeEl.dataset.serverRange;
            const rangeMin = Number(rangeEl.dataset.rangeMin || 0);
            const rangeMax = Math.max(rangeMin, Number(rangeEl.dataset.rangeMax || 0));
            const minVal = Number(rangeEl.querySelector('[data-range-bound="min"]')?.value ?? rangeMin);
            const maxVal = Number(rangeEl.querySelector('[data-range-bound="max"]')?.value ?? rangeMax);
            navigateWithParams({
                [`${prefix}_min`]: minVal > rangeMin ? String(minVal) : '',
                [`${prefix}_max`]: maxVal < rangeMax ? String(maxVal) : '',
            });
        }
    });

    panel.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-search-form]');
        if (!form || !panel.contains(form)) {
            return;
        }

        event.preventDefault();
        fetchAndSwap(buildFilterUrl(form), true);
    });

    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(window.location.search);
        const filter = normalizeFilter(params.get('status'));

        if (panel.dataset.canFilterLocally === 'true' && !params.has('page') && !params.has('q')) {
            applyLocalFilter(filter);
        } else {
            fetchAndSwap(window.location.href, false);
        }
    });
})();
