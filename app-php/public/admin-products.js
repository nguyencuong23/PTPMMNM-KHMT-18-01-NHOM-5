(() => {
    const STATUS_LABELS = {
        active: 'Đang bán',
        hidden: 'Đã ẩn',
    };

    function isPlainLeftClick(event) {
        return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
    }

    function parseNextCodes(form) {
        try {
            return JSON.parse(form.dataset.nextCodes || '{}');
        } catch {
            return {};
        }
    }

    function bindStallPreview(form) {
        const stallSelect = form.querySelector('[data-stall-select]');
        const newStallGroup = form.querySelector('[data-new-stall-group]');
        const newStallInput = form.querySelector('[data-new-stall-input]');
        const stockCodeText = form.querySelector('[data-stock-code-text]');
        if (!stallSelect || !stockCodeText) {
            return;
        }

        const nextCodes = parseNextCodes(form);
        const updatePreview = () => {
            if (stallSelect.disabled) {
                return;
            }

            const stall = stallSelect.value;
            const isNew = stall === '__new__';

            if (newStallGroup) {
                newStallGroup.hidden = !isNew;
            }
            if (newStallInput) {
                newStallInput.disabled = !isNew;
            }

            if (isNew) {
                const rawPrefix = newStallInput ? newStallInput.value.trim().toUpperCase().replace(/[^A-Z0-9]/g, '') : '';
                if (!rawPrefix) {
                    stockCodeText.textContent = 'NHOM-01';
                } else {
                    stockCodeText.textContent = nextCodes[rawPrefix] || `${rawPrefix}-01`;
                }
            } else {
                stockCodeText.textContent = nextCodes[stall] || `${stall}-01`;
            }
        };

        stallSelect.addEventListener('change', () => {
            updatePreview();
            if (stallSelect.value === '__new__' && newStallInput) {
                newStallInput.focus();
            }
        });

        if (newStallInput) {
            newStallInput.addEventListener('input', updatePreview);
        }

        form._updateStallPreview = updatePreview;
    }

    document.querySelectorAll('[data-product-form]').forEach(bindStallPreview);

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

                panel.innerHTML = incomingPanel.innerHTML;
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

    function openOverlay(overlay, focusTarget, onTimerClear) {
        if (onTimerClear) {
            onTimerClear();
        }
        overlay.hidden = false;
        document.body.classList.add('drawer-open');
        requestAnimationFrame(() => {
            overlay.classList.add('is-open');
            if (focusTarget) {
                focusTarget.focus();
            }
        });
    }

    function closeOverlay(overlay, onAfterClose) {
        overlay.classList.remove('is-open');
        const anyOtherOpen = Array.from(document.querySelectorAll('.drawer-backdrop')).some(
            (node) => node !== overlay && !node.hidden && node.classList.contains('is-open')
        );
        if (!anyOtherOpen) {
            document.body.classList.remove('drawer-open');
        }

        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const finish = () => {
            overlay.hidden = true;
            if (onAfterClose) {
                onAfterClose();
            }
        };

        if (prefersReduced) {
            finish();
            return null;
        }

        return setTimeout(finish, 180);
    }

    // 2. Centered Modal for Create & Edit product form
    const drawer = document.querySelector('[data-product-drawer]');
    const form = drawer ? drawer.querySelector('[data-product-form]') : null;

    if (drawer && form) {
        const eyebrow = drawer.querySelector('[data-drawer-eyebrow]');
        const title = drawer.querySelector('[data-drawer-title]');
        const subtitle = drawer.querySelector('[data-drawer-subtitle]');
        const methodInput = form.querySelector('[data-form-method]');
        const modeInput = form.querySelector('[data-form-mode]');
        const editingIdInput = form.querySelector('[data-editing-product-id]');
        const stallGroup = form.querySelector('[data-stall-group]');
        const stallSelect = form.querySelector('[data-stall-select]');
        const newStallGroup = form.querySelector('[data-new-stall-group]');
        const newStallInput = form.querySelector('[data-new-stall-input]');
        const stockCodeText = form.querySelector('[data-stock-code-text]');
        const stockCodeBadge = form.querySelector('[data-stock-code-badge]');
        const stockCodeNote = form.querySelector('[data-stock-code-note]');
        const nameInput = form.querySelector('[data-name-input]');
        const unitPriceInput = form.querySelector('[data-unit-price-input]');
        const submitButton = form.querySelector('[data-form-submit]');

        let lastTrigger = null;
        let closeTimer = null;
        let isSubmitting = false;

        function clearValidationErrors() {
            form.querySelectorAll('[data-field-error]').forEach((node) => node.remove());
            form.querySelectorAll('[aria-invalid="true"]').forEach((input) => {
                input.removeAttribute('aria-invalid');
            });
        }

        function closeProductModal() {
            closeTimer = closeOverlay(drawer, () => {
                closeTimer = null;
                if (lastTrigger && typeof lastTrigger.focus === 'function') {
                    lastTrigger.focus();
                    lastTrigger = null;
                }
            });
        }

        function openCreateModal(trigger) {
            lastTrigger = trigger;
            clearValidationErrors();

            form.action = form.dataset.storeAction;
            if (methodInput) {
                methodInput.disabled = true;
            }
            if (modeInput) {
                modeInput.value = 'create';
            }
            if (editingIdInput) {
                editingIdInput.value = '';
            }

            if (eyebrow) {
                eyebrow.textContent = 'Sản phẩm mới';
            }
            if (title) {
                title.textContent = 'Thêm sản phẩm';
            }
            if (subtitle) {
                subtitle.textContent = 'Chọn gian hàng để tự cấp mã, sau đó nhập tên và đơn giá. Sản phẩm mới mặc định Đang bán.';
            }
            isSubmitting = false;
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.removeAttribute('aria-disabled');
                submitButton.textContent = 'Thêm sản phẩm';
            }

            if (stallGroup) {
                stallGroup.hidden = false;
            }
            if (stallSelect) {
                stallSelect.disabled = false;
                stallSelect.value = form.dataset.defaultStall || stallSelect.options[0]?.value || '__new__';
            }
            if (newStallInput) {
                newStallInput.value = '';
            }
            if (stockCodeBadge) {
                stockCodeBadge.textContent = 'Tự động cộng dồn';
            }
            if (stockCodeNote) {
                stockCodeNote.textContent = 'Mã hàng tự động cộng dồn từ dữ liệu database, không thể gõ thủ công.';
            }
            if (typeof form._updateStallPreview === 'function') {
                form._updateStallPreview();
            }

            if (nameInput) {
                nameInput.value = '';
            }
            if (unitPriceInput) {
                unitPriceInput.value = '';
            }

            openOverlay(drawer, stallSelect || nameInput, () => {
                if (closeTimer !== null) {
                    clearTimeout(closeTimer);
                    closeTimer = null;
                }
            });
        }

        function openEditModal(trigger) {
            lastTrigger = trigger;
            clearValidationErrors();

            form.action = trigger.dataset.updateAction || trigger.href;
            if (methodInput) {
                methodInput.disabled = false;
            }
            if (modeInput) {
                modeInput.value = 'edit';
            }
            if (editingIdInput) {
                editingIdInput.value = trigger.dataset.productId || '';
            }

            if (eyebrow) {
                eyebrow.textContent = 'Chỉnh sửa thông tin';
            }
            if (title) {
                title.textContent = 'Sửa sản phẩm';
            }
            if (subtitle) {
                subtitle.textContent = 'Cập nhật tên và đơn giá. Mã hàng giữ cố định sau khi tạo.';
            }
            isSubmitting = false;
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.removeAttribute('aria-disabled');
                submitButton.textContent = 'Lưu thay đổi';
            }

            if (stallGroup) {
                stallGroup.hidden = true;
            }
            if (stallSelect) {
                stallSelect.disabled = true;
            }
            if (newStallGroup) {
                newStallGroup.hidden = true;
            }
            if (newStallInput) {
                newStallInput.disabled = true;
            }
            if (stockCodeText) {
                stockCodeText.textContent = trigger.dataset.stockCode || '';
            }
            if (stockCodeBadge) {
                stockCodeBadge.textContent = 'Chỉ xem';
            }
            if (stockCodeNote) {
                stockCodeNote.textContent = 'Mã hàng cố định sau khi tạo. Chủ cửa hàng chỉ chỉnh sửa tên và đơn giá.';
            }

            if (nameInput) {
                nameInput.value = trigger.dataset.name || '';
            }
            if (unitPriceInput) {
                unitPriceInput.value = trigger.dataset.unitPrice || '';
            }

            openOverlay(drawer, nameInput, () => {
                if (closeTimer !== null) {
                    clearTimeout(closeTimer);
                    closeTimer = null;
                }
            });
        }

        document.addEventListener('click', (event) => {
            if (!isPlainLeftClick(event)) {
                return;
            }

            const createTrigger = event.target.closest('[data-open-create]');
            if (createTrigger) {
                event.preventDefault();
                openCreateModal(createTrigger);
                return;
            }

            const editTrigger = event.target.closest('[data-open-edit]');
            if (editTrigger) {
                event.preventDefault();
                openEditModal(editTrigger);
                return;
            }

            const closeTrigger = event.target.closest('[data-drawer-close]');
            if (closeTrigger && drawer.contains(closeTrigger)) {
                event.preventDefault();
                closeProductModal();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !drawer.hidden) {
                event.preventDefault();
                closeProductModal();
            }
        });

        form.addEventListener('submit', (event) => {
            if (isSubmitting) {
                event.preventDefault();
                return;
            }
            isSubmitting = true;
            if (submitButton) {
                submitButton.dataset.originalLabel = submitButton.textContent.trim();
                submitButton.setAttribute('aria-disabled', 'true');
                submitButton.textContent = 'Đang lưu...';
            }
        });

        window.addEventListener('pageshow', () => {
            isSubmitting = false;
            if (submitButton) {
                submitButton.removeAttribute('aria-disabled');
                if (submitButton.dataset.originalLabel) {
                    submitButton.textContent = submitButton.dataset.originalLabel;
                }
            }
        });

        if (!drawer.hidden) {
            document.body.classList.add('drawer-open');
            requestAnimationFrame(() => {
                drawer.classList.add('is-open');
                const firstInvalid = form.querySelector('[aria-invalid="true"]');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ block: 'center', behavior: 'instant' });
                    firstInvalid.focus();
                }
            });
        }
    }

    // 3. Centered Confirmation Modal for Delete Product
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
            if (confirmButton) {
                confirmButton.disabled = false;
                confirmButton.textContent = 'Xóa sản phẩm';
            }
            deleteCloseTimer = closeOverlay(deleteModal, () => {
                deleteCloseTimer = null;
                if (lastDeleteTrigger && typeof lastDeleteTrigger.focus === 'function') {
                    lastDeleteTrigger.focus();
                    lastDeleteTrigger = null;
                }
            });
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

                openOverlay(deleteModal, cancelButton || confirmButton, () => {
                    if (deleteCloseTimer !== null) {
                        clearTimeout(deleteCloseTimer);
                        deleteCloseTimer = null;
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
