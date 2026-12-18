(() => {
    document.querySelectorAll('[data-adt-root]').forEach((root) => {
        const table = root.querySelector('[data-adt-table]');
        const tbody = root.querySelector('[data-adt-tbody]');
        const emptyBox = root.querySelector('[data-adt-empty]');
        const statusBanner = root.querySelector('[data-adt-status]');
        const statusText = root.querySelector('[data-adt-status-text]');
        const clearButtons = root.querySelectorAll('[data-adt-clear]');
        const resetUrl = root.getAttribute('data-reset-url');
        const hasServerFilters = root.getAttribute('data-has-server-filters') === 'true';

        // Inline Excel/CSV Import trigger
        const importTrigger = root.querySelector('[data-adt-import-trigger]');
        const importInput = root.querySelector('[data-adt-import-input]');
        const importForm = root.querySelector('[data-adt-import-form]');
        if (importTrigger && importInput && importForm) {
            importTrigger.addEventListener('click', () => importInput.click());
            importInput.addEventListener('change', () => {
                if (importInput.files && importInput.files.length > 0) {
                    importForm.submit();
                }
            });
        }

        if (!table || !tbody) {
            clearButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (resetUrl) window.location.href = resetUrl;
                });
            });
            return;
        }

        const originalRows = Array.from(tbody.querySelectorAll('tr'));
        const filterInputs = Array.from(root.querySelectorAll('[data-col-filter]'));
        const filterTriggers = Array.from(root.querySelectorAll('[data-col-filter-trigger]'));
        const popovers = Array.from(root.querySelectorAll('[data-col-popover]'));
        const sortHeaders = Array.from(root.querySelectorAll('th[data-sort-col]'));

        let sortCol = null;
        let sortDir = null;
        let openPopover = null;
        let openTrigger = null;

        function closeAllPopovers() {
            popovers.forEach((pop) => {
                pop.hidden = true;
            });
            filterTriggers.forEach((btn) => {
                btn.setAttribute('aria-expanded', 'false');
            });
            openPopover = null;
            openTrigger = null;
        }

        function positionPopover(trigger, popover) {
            const rect = trigger.getBoundingClientRect();
            const popWidth = 224;
            const margin = 10;
            let left = rect.right - popWidth;
            if (left < margin) left = margin;
            if (left + popWidth > window.innerWidth - margin) {
                left = window.innerWidth - popWidth - margin;
            }
            const top = Math.min(rect.bottom + 6, window.innerHeight - 150);
            popover.style.left = `${left}px`;
            popover.style.top = `${top}px`;
        }

        function syncFilterTriggerStates() {
            filterTriggers.forEach((btn) => {
                const col = btn.getAttribute('data-col-filter-trigger');
                const input = root.querySelector(`[data-col-filter="${col}"]`);
                const active = Boolean(input && (input.value || '').trim() !== '');
                btn.classList.toggle('is-filtered', active);
            });
        }

        filterTriggers.forEach((btn) => {
            const col = btn.getAttribute('data-col-filter-trigger');
            const popover = root.querySelector(`[data-col-popover="${col}"]`);
            if (!popover) return;

            btn.addEventListener('click', (event) => {
                event.stopPropagation();
                const isAlreadyOpen = !popover.hidden;
                closeAllPopovers();
                if (!isAlreadyOpen) {
                    popover.hidden = false;
                    btn.setAttribute('aria-expanded', 'true');
                    positionPopover(btn, popover);
                    openPopover = popover;
                    openTrigger = btn;
                    const input = popover.querySelector('[data-col-filter]');
                    input?.focus();
                }
            });

            popover.addEventListener('click', (event) => {
                event.stopPropagation();
            });

            popover.querySelector('[data-col-popover-clear]')?.addEventListener('click', () => {
                const input = popover.querySelector('[data-col-filter]');
                if (input) {
                    input.value = '';
                    applyFiltersAndSort();
                    syncFilterTriggerStates();
                }
            });

            popover.querySelector('[data-col-popover-close]')?.addEventListener('click', () => {
                closeAllPopovers();
                btn.focus();
            });
        });

        document.addEventListener('click', () => {
            if (openPopover) closeAllPopovers();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && openPopover) {
                const triggerToFocus = openTrigger;
                closeAllPopovers();
                triggerToFocus?.focus();
            }
        });

        window.addEventListener('scroll', () => {
            if (openPopover && openTrigger) {
                positionPopover(openTrigger, openPopover);
            }
        }, true);

        window.addEventListener('resize', () => {
            if (openPopover && openTrigger) {
                positionPopover(openTrigger, openPopover);
            }
        });

        function getCellValue(row, colIndex) {
            const cell = row.children[colIndex];
            if (!cell) return '';
            const explicit = cell.getAttribute('data-sort-value');
            return explicit !== null ? explicit : (cell.textContent || '').trim();
        }

        function getFilterValue(row, colIndex) {
            const cell = row.children[colIndex];
            if (!cell) return '';
            const explicit = cell.getAttribute('data-filter-value');
            return (explicit !== null ? explicit : (cell.textContent || '')).trim().toLowerCase();
        }

        function applyFiltersAndSort() {
            const activeFilters = filterInputs
                .map((input) => ({
                    col: Number(input.getAttribute('data-col-filter')),
                    mode: input.getAttribute('data-filter-mode') || 'contains',
                    value: (input.value || '').trim().toLowerCase(),
                }))
                .filter((f) => f.value !== '');

            let rows = originalRows.slice();

            if (sortCol !== null && sortDir !== null) {
                const header = sortHeaders.find((h) => Number(h.getAttribute('data-sort-col')) === sortCol);
                const sortType = header?.getAttribute('data-sort-type') || 'text';
                const factor = sortDir === 'asc' ? 1 : -1;

                rows.sort((a, b) => {
                    const va = getCellValue(a, sortCol);
                    const vb = getCellValue(b, sortCol);

                    if (sortType === 'number') {
                        const na = parseFloat(va.replace(/[^\d.-]/g, '')) || 0;
                        const nb = parseFloat(vb.replace(/[^\d.-]/g, '')) || 0;
                        return (na - nb) * factor;
                    }

                    if (sortType === 'date') {
                        return va.localeCompare(vb) * factor;
                    }

                    return va.localeCompare(vb, 'vi', { numeric: true, sensitivity: 'base' }) * factor;
                });
            }

            let visibleCount = 0;
            const fragment = document.createDocumentFragment();

            rows.forEach((row) => {
                const matches = activeFilters.every((f) => {
                    const cellVal = getFilterValue(row, f.col);
                    if (f.mode === 'exact') {
                        return cellVal === f.value;
                    }
                    return cellVal.includes(f.value);
                });

                row.hidden = !matches;
                if (matches) visibleCount += 1;
                fragment.append(row);
            });

            tbody.replaceChildren(fragment);

            if (emptyBox) {
                emptyBox.hidden = visibleCount > 0 || originalRows.length === 0;
            }

            if (statusBanner && statusText) {
                if (activeFilters.length > 0) {
                    statusBanner.hidden = false;
                    statusText.textContent = `Đang hiển thị ${visibleCount} / ${originalRows.length} dòng trên trang khớp ${activeFilters.length} bộ lọc cột.`;
                } else {
                    statusBanner.hidden = true;
                    statusText.textContent = '';
                }
            }
        }

        filterInputs.forEach((input) => {
            const eventName = input.tagName === 'SELECT' ? 'change' : 'input';
            input.addEventListener(eventName, () => {
                applyFiltersAndSort();
                syncFilterTriggerStates();
            });
        });

        sortHeaders.forEach((th) => {
            const btn = th.querySelector('[data-sort-trigger]');
            if (!btn) return;

            btn.addEventListener('click', () => {
                const col = Number(th.getAttribute('data-sort-col'));
                if (sortCol !== col) {
                    sortCol = col;
                    sortDir = 'asc';
                } else if (sortDir === 'asc') {
                    sortDir = 'desc';
                } else {
                    sortCol = null;
                    sortDir = null;
                }

                sortHeaders.forEach((other) => {
                    const otherCol = Number(other.getAttribute('data-sort-col'));
                    if (otherCol === sortCol && sortDir) {
                        other.setAttribute('aria-sort', sortDir === 'asc' ? 'ascending' : 'descending');
                    } else {
                        other.setAttribute('aria-sort', 'none');
                    }
                });

                applyFiltersAndSort();
            });
        });

        clearButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                closeAllPopovers();
                filterInputs.forEach((i) => {
                    i.value = '';
                });
                sortCol = null;
                sortDir = null;
                sortHeaders.forEach((th) => th.setAttribute('aria-sort', 'none'));
                applyFiltersAndSort();
                syncFilterTriggerStates();

                if (hasServerFilters && resetUrl) {
                    window.location.href = resetUrl;
                }
            });
        });
    });
})();
