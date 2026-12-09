(() => {
    const STATUS_LABELS = {
        active: 'Đang bán',
        hidden: 'Đã ẩn',
    };

    function isPlainLeftClick(event) {
        return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
    }

    // 1. Zero-reload status filter tabs & pagination on /admin/products
    const panel = document.querySelector('[data-products-panel]');
    if (panel) {
        let activeRequest = null;

        function normalizeFilter(value) {
            return value === 'active' || value === 'hidden' ? value : 'all';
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
            const normalized = normalizeFilter(filter);
            setActiveTab(normalized);

            const totalCount = Number(panel.dataset.totalCount || 0);
            const serverEmpty = panel.querySelector('[data-server-empty]');

            if (totalCount === 0 && serverEmpty) {
                const heading = serverEmpty.querySelector('[data-empty-heading]');
                const description = serverEmpty.querySelector('[data-empty-description]');

                if (heading) {
                    heading.textContent = normalized === 'all'
                        ? 'Chưa có sản phẩm nào'
                        : `Chưa có sản phẩm ${STATUS_LABELS[normalized].toLowerCase()}`;
                }
                if (description) {
                    description.textContent = 'Thêm sản phẩm đầu tiên để hiển thị và quản lý trên gian hàng.';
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

                if (!response.ok) {
                    window.location.href = url;
                    return;
                }

                const html = await response.text();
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

                if (pushHistory) {
                    window.history.pushState({ url }, '', url);
                }
            } catch (error) {
                if (error && error.name === 'AbortError') {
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

            const pageLink = event.target.closest('[data-pagination-link]');
            if (pageLink && panel.contains(pageLink)) {
                event.preventDefault();
                fetchAndSwap(pageLink.href, true);
            }
        });

        window.addEventListener('popstate', () => {
            const params = new URLSearchParams(window.location.search);
            const filter = normalizeFilter(params.get('status'));

            if (panel.dataset.canFilterLocally === 'true' && !params.has('page')) {
                applyLocalFilter(filter);
            } else {
                fetchAndSwap(window.location.href, false);
            }
        });
    }

    // 2. Centered Confirmation Modal for Delete Product
    const deleteModal = document.querySelector('[data-delete-modal]');
    if (deleteModal) {
        const messageNode = deleteModal.querySelector('[data-delete-message]');
        const confirmButton = deleteModal.querySelector('[data-delete-confirm]');
        const cancelButton = deleteModal.querySelector('[data-delete-cancel]');

        let pendingDeleteForm = null;
        let lastDeleteTrigger = null;
        let deleteCloseTimer = null;

        function closeDeleteModal() {
            pendingDeleteForm = null;
            deleteModal.classList.remove('is-open');
            document.body.classList.remove('drawer-open');
            if (confirmButton) {
                confirmButton.disabled = false;
                confirmButton.textContent = 'Xóa sản phẩm';
            }

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const finish = () => {
                deleteModal.hidden = true;
                deleteCloseTimer = null;
                if (lastDeleteTrigger && typeof lastDeleteTrigger.focus === 'function') {
                    lastDeleteTrigger.focus();
                    lastDeleteTrigger = null;
                }
            };

            if (prefersReduced) {
                finish();
            } else {
                deleteCloseTimer = setTimeout(finish, 180);
            }
        }

        document.addEventListener('click', (event) => {
            if (!isPlainLeftClick(event)) {
                return;
            }

            const deleteTrigger = event.target.closest('[data-delete-trigger]');
            if (deleteTrigger) {
                const targetForm = deleteTrigger.closest('[data-delete-form]');
                if (!targetForm) {
                    return;
                }

                event.preventDefault();
                if (deleteCloseTimer !== null) {
                    clearTimeout(deleteCloseTimer);
                    deleteCloseTimer = null;
                }

                pendingDeleteForm = targetForm;
                lastDeleteTrigger = deleteTrigger;

                const name = deleteTrigger.dataset.productName || 'sản phẩm này';
                const code = deleteTrigger.dataset.productCode || '';
                if (messageNode) {
                    messageNode.textContent = code
                        ? `Bạn có chắc muốn xóa vĩnh viễn "${name}" (${code})? Thao tác này không thể hoàn tác.`
                        : `Bạn có chắc muốn xóa vĩnh viễn "${name}"? Thao tác này không thể hoàn tác.`;
                }
                if (confirmButton) {
                    confirmButton.disabled = false;
                    confirmButton.textContent = 'Xóa sản phẩm';
                }

                deleteModal.hidden = false;
                document.body.classList.add('drawer-open');
                requestAnimationFrame(() => {
                    deleteModal.classList.add('is-open');
                    if (cancelButton) {
                        cancelButton.focus();
                    }
                });
                return;
            }

            const cancelTrigger = event.target.closest('[data-delete-cancel]');
            if (cancelTrigger && deleteModal.contains(cancelTrigger)) {
                event.preventDefault();
                closeDeleteModal();
                return;
            }

            const confirmTrigger = event.target.closest('[data-delete-confirm]');
            if (confirmTrigger && deleteModal.contains(confirmTrigger) && pendingDeleteForm) {
                event.preventDefault();
                if (confirmButton) {
                    confirmButton.disabled = true;
                    confirmButton.textContent = 'Đang xóa...';
                }
                pendingDeleteForm.submit();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !deleteModal.hidden) {
                event.preventDefault();
                closeDeleteModal();
            }
        });
    }
})();
