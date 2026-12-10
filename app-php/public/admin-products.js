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
        const status = normalizeFilter(formData.get('status'));
        const group = String(formData.get('group') || '').trim();
        const query = String(formData.get('q') || '').trim();

        if (status !== 'all') {
            url.searchParams.set('status', status);
        }
        if (group !== '') {
            url.searchParams.set('group', group);
        }
        if (query !== '') {
            url.searchParams.set('q', query);
        }

        return url.toString();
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
            const heading = serverEmpty.querySelector('[data-empty-heading]');
            if (heading) {
                heading.textContent = normalized === 'all'
                    ? 'Chưa có sản phẩm nào'
                    : `Chưa có sản phẩm ${STATUS_LABELS[normalized].toLowerCase()}`;
            }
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
            event.preventDefault();
            fetchAndSwap(clearLink.href, true);
            return;
        }

        const pageLink = event.target.closest('[data-pagination-link]');
        if (pageLink && panel.contains(pageLink)) {
            event.preventDefault();
            fetchAndSwap(pageLink.href, true);
        }
    });

    panel.addEventListener('change', (event) => {
        const groupSelect = event.target.closest('[data-group-filter]');
        if (!groupSelect || !panel.contains(groupSelect)) {
            return;
        }

        const form = groupSelect.closest('[data-search-form]');
        if (form) {
            fetchAndSwap(buildFilterUrl(form), true);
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

        if (panel.dataset.canFilterLocally === 'true' && !params.has('page') && !params.has('q') && !params.has('group')) {
            applyLocalFilter(filter);
        } else {
            fetchAndSwap(window.location.href, false);
        }
    });
})();
