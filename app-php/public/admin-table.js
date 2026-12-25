(() => {
    const vndFormatter = new Intl.NumberFormat('vi-VN');

    function formatRangeValue(value, unit) {
        return `${vndFormatter.format(value)}${unit}`;
    }

    function syncRangeUI(rangeEl, changedBound = null) {
        const rangeMin = Number(rangeEl.getAttribute('data-range-min') || 0);
        const rangeMax = Math.max(rangeMin, Number(rangeEl.getAttribute('data-range-max') || 0));
        const minInput = rangeEl.querySelector('[data-range-bound="min"]');
        const maxInput = rangeEl.querySelector('[data-range-bound="max"]');
        const minLabel = rangeEl.querySelector('[data-range-min-label]');
        const maxLabel = rangeEl.querySelector('[data-range-max-label]');
        const fill = rangeEl.querySelector('[data-range-fill]');
        if (!minInput || !maxInput) return { rangeMin, rangeMax, minVal: rangeMin, maxVal: rangeMax };

        let minVal = Number(minInput.value);
        let maxVal = Number(maxInput.value);

        if (changedBound === 'min' && minVal > maxVal) {
            minVal = maxVal;
            minInput.value = String(minVal);
        } else if (changedBound === 'max' && maxVal < minVal) {
            maxVal = minVal;
            maxInput.value = String(maxVal);
        }

        const unit = rangeEl.hasAttribute('data-range-unit') ? rangeEl.getAttribute('data-range-unit') : ' đ';
        if (minLabel) minLabel.textContent = formatRangeValue(minVal, unit);
        if (maxLabel) maxLabel.textContent = formatRangeValue(maxVal, unit);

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

        return { rangeMin, rangeMax, minVal, maxVal };
    }

    function initStandaloneRanges(scope = document) {
        scope.querySelectorAll('[data-standalone-range]').forEach((rangeEl) => {
            if (rangeEl.dataset.rangeInit === '1') return;
            rangeEl.dataset.rangeInit = '1';

            const syncHidden = ({ rangeMin, rangeMax, minVal, maxVal }) => {
                const hiddenMin = rangeEl.querySelector('[data-range-hidden="min"]');
                const hiddenMax = rangeEl.querySelector('[data-range-hidden="max"]');
                if (hiddenMin) hiddenMin.value = minVal > rangeMin ? String(minVal) : '';
                if (hiddenMax) hiddenMax.value = maxVal < rangeMax ? String(maxVal) : '';
            };

            syncRangeUI(rangeEl);
            rangeEl.querySelectorAll('[data-range-bound]').forEach((input) => {
                input.addEventListener('input', () => {
                    syncHidden(syncRangeUI(rangeEl, input.getAttribute('data-range-bound')));
                });
            });
        });
    }

    function initAdminTables(scope = document) {
        scope.querySelectorAll('[data-adt-root]').forEach((root) => {
            if (root.dataset.adtInit === '1') return;
            root.dataset.adtInit = '1';

            const table = root.querySelector('[data-adt-table]');
            const tbody = root.querySelector('[data-adt-tbody]');
            const emptyBox = root.querySelector('[data-adt-empty]');
            const statusBanner = root.querySelector('[data-adt-status]');
            const statusText = root.querySelector('[data-adt-status-text]');
            const clearButtons = root.querySelectorAll('[data-adt-clear]');
            const resetUrl = root.getAttribute('data-reset-url');
            const hasServerFilters = root.getAttribute('data-has-server-filters') === 'true';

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
            const rangeFilters = Array.from(root.querySelectorAll('[data-col-range]'));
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
                const popWidth = popover.offsetWidth || 224;
                const popHeight = popover.offsetHeight || 150;
                const margin = 10;
                let left = rect.right - popWidth;
                if (left < margin) left = margin;
                if (left + popWidth > window.innerWidth - margin) {
                    left = window.innerWidth - popWidth - margin;
                }
                const top = Math.min(rect.bottom + 6, Math.max(margin, window.innerHeight - popHeight - margin));
                popover.style.left = `${left}px`;
                popover.style.top = `${top}px`;
            }

            function resetRangeEl(rangeEl) {
                const rangeMin = Number(rangeEl.getAttribute('data-range-min') || 0);
                const rangeMax = Math.max(rangeMin, Number(rangeEl.getAttribute('data-range-max') || 0));
                const minInput = rangeEl.querySelector('[data-range-bound="min"]');
                const maxInput = rangeEl.querySelector('[data-range-bound="max"]');
                if (minInput) minInput.value = String(rangeMin);
                if (maxInput) maxInput.value = String(rangeMax);
                syncRangeUI(rangeEl);
            }

            function isRangeActive(rangeEl) {
                const rangeMin = Number(rangeEl.getAttribute('data-range-min') || 0);
                const rangeMax = Math.max(rangeMin, Number(rangeEl.getAttribute('data-range-max') || 0));
                const minInput = rangeEl.querySelector('[data-range-bound="min"]');
                const maxInput = rangeEl.querySelector('[data-range-bound="max"]');
                if (!minInput || !maxInput) return false;
                return Number(minInput.value) > rangeMin || Number(maxInput.value) < rangeMax;
            }

            function syncFilterTriggerStates() {
                filterTriggers.forEach((btn) => {
                    const col = btn.getAttribute('data-col-filter-trigger');
                    const input = root.querySelector(`[data-col-filter="${col}"]`);
                    const rangeEl = root.querySelector(`[data-col-range="${col}"]`);
                    const dateRangeEl = root.querySelector(`[data-col-date-range="${col}"]`);
                    const inputActive = Boolean(input && (input.value || '').trim() !== '');
                    const rangeActive = Boolean(rangeEl && isRangeActive(rangeEl));
                    const dateActive = Boolean(
                        dateRangeEl && Array.from(dateRangeEl.querySelectorAll('[data-date-bound]')).some((el) => (el.value || '').trim() !== '')
                    );
                    btn.classList.toggle('is-filtered', inputActive || rangeActive || dateActive);
                });
            }

            rangeFilters.forEach((rangeEl) => {
                syncRangeUI(rangeEl);
                rangeEl.querySelectorAll('[data-range-bound]').forEach((input) => {
                    input.addEventListener('input', () => {
                        syncRangeUI(rangeEl, input.getAttribute('data-range-bound'));
                        if (!rangeEl.hasAttribute('data-server-range')) {
                            applyFiltersAndSort();
                        }
                        syncFilterTriggerStates();
                    });
                });
            });

            syncFilterTriggerStates();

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
                        const input = popover.querySelector('[data-col-filter]:not([type="hidden"]), [data-range-bound="min"]');
                        input?.focus();
                    }
                });

                popover.querySelector('[data-col-popover-clear]')?.addEventListener('click', () => {
                    const input = popover.querySelector('[data-col-filter]');
                    const rangeEl = popover.querySelector('[data-col-range]');
                    const dateRangeEl = popover.querySelector('[data-col-date-range]');
                    const isServer = Boolean(
                        input?.hasAttribute('data-server-col')
                        || rangeEl?.hasAttribute('data-server-range')
                        || dateRangeEl?.hasAttribute('data-server-date-range')
                    );
                    if (input) input.value = '';
                    if (rangeEl) resetRangeEl(rangeEl);
                    if (dateRangeEl) {
                        dateRangeEl.querySelectorAll('[data-date-bound]').forEach((el) => {
                            el.value = '';
                        });
                    }
                    if ((input || rangeEl) && !isServer) {
                        applyFiltersAndSort();
                    }
                    syncFilterTriggerStates();
                });

                popover.querySelector('[data-col-popover-close]')?.addEventListener('click', () => {
                    closeAllPopovers();
                    btn.focus();
                });
            });

            const globalListeners = new AbortController();
            const { signal } = globalListeners;

            document.addEventListener('click', (event) => {
                if (!root.isConnected) {
                    globalListeners.abort();
                    return;
                }
                if (openPopover && !openPopover.contains(event.target) && !openTrigger?.contains(event.target)) {
                    closeAllPopovers();
                }
            }, { signal });

            document.addEventListener('keydown', (event) => {
                if (!root.isConnected) {
                    globalListeners.abort();
                    return;
                }
                if (event.key === 'Escape' && openPopover) {
                    const triggerToFocus = openTrigger;
                    closeAllPopovers();
                    triggerToFocus?.focus();
                }
            }, { signal });

            window.addEventListener('scroll', () => {
                if (!root.isConnected) {
                    globalListeners.abort();
                    return;
                }
                if (openPopover && openTrigger) {
                    positionPopover(openTrigger, openPopover);
                }
            }, { capture: true, signal });

            window.addEventListener('resize', () => {
                if (!root.isConnected) {
                    globalListeners.abort();
                    return;
                }
                if (openPopover && openTrigger) {
                    positionPopover(openTrigger, openPopover);
                }
            }, { signal });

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
                    .filter((input) => !input.hasAttribute('data-server-col'))
                    .map((input) => ({
                        col: Number(input.getAttribute('data-col-filter')),
                        mode: input.getAttribute('data-filter-mode') || 'contains',
                        value: (input.value || '').trim().toLowerCase(),
                    }))
                    .filter((f) => f.value !== '');

                const activeRangeFilters = rangeFilters
                    .filter((el) => !el.hasAttribute('data-server-range') && isRangeActive(el))
                    .map((el) => ({
                        col: Number(el.getAttribute('data-col-range')),
                        min: Number(el.querySelector('[data-range-bound="min"]').value),
                        max: Number(el.querySelector('[data-range-bound="max"]').value),
                    }));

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
                    const matchesText = activeFilters.every((f) => {
                        const cellVal = getFilterValue(row, f.col);
                        if (f.mode === 'exact') {
                            return cellVal === f.value;
                        }
                        return cellVal.includes(f.value);
                    });

                    const matchesRange = activeRangeFilters.every((rf) => {
                        const num = parseFloat(getFilterValue(row, rf.col));
                        return !Number.isNaN(num) && num >= rf.min && num <= rf.max;
                    });

                    const matches = matchesText && matchesRange;
                    row.hidden = !matches;
                    if (matches) visibleCount += 1;
                    fragment.append(row);
                });

                tbody.replaceChildren(fragment);

                if (emptyBox) {
                    emptyBox.hidden = visibleCount > 0 || originalRows.length === 0;
                }

                const totalActiveFilters = activeFilters.length + activeRangeFilters.length;
                if (statusBanner && statusText) {
                    if (totalActiveFilters > 0) {
                        statusBanner.hidden = false;
                        statusText.textContent = `Đang hiển thị ${visibleCount} / ${originalRows.length} dòng trên trang khớp ${totalActiveFilters} bộ lọc cột.`;
                    } else {
                        statusBanner.hidden = true;
                        statusText.textContent = '';
                    }
                }
            }

            filterInputs.forEach((input) => {
                if (input.hasAttribute('data-server-col')) return;
                const eventName = input.tagName === 'SELECT' ? 'change' : 'input';
                input.addEventListener(eventName, () => {
                    applyFiltersAndSort();
                    syncFilterTriggerStates();
                });
            });

            sortHeaders.forEach((th) => {
                if (th.hasAttribute('data-server-sort')) return;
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
                    rangeFilters.forEach((el) => resetRangeEl(el));
                    sortCol = null;
                    sortDir = null;
                    sortHeaders.forEach((th) => th.setAttribute('aria-sort', 'none'));
                    applyFiltersAndSort();
                    syncFilterTriggerStates();

                    if (hasServerFilters && resetUrl && !root.closest('[data-products-panel]')) {
                        window.location.href = resetUrl;
                    }
                });
            });
        });
    }

    window.initAdminTables = initAdminTables;
    initAdminTables(document);
    initStandaloneRanges(document);
})();
