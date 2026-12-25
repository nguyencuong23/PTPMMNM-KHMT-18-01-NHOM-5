(() => {
    const dialog = document.getElementById('editor');
    if (!dialog?.showModal) return;

    const fields = dialog.querySelector('[data-fields]');
    const save = dialog.querySelector('[type=submit]');
    let loading = false;

    function showError(message) {
        const slot = dialog.querySelector('template').content.firstElementChild.cloneNode(true);
        if (message) slot.querySelector('p').textContent = message;
        dialog.prepend(slot);
        activateToast(slot);
    }

    document.addEventListener('click', async event => {
        const link = event.target.closest('a[data-editor]');
        if (!link || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (loading || dialog.open) return;
        loading = true;
        link.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(link.href, {cache: 'no-store'});
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const form = page.querySelector('.product-editor form, .import-form');
            if (!response.ok || !form || page.querySelector('.preview-panel')) {
                location.assign(link.href);
                return;
            }
            dialog.querySelector('h2').textContent = page.querySelector('h1').textContent;
            const submit = form.querySelector('button[type=submit]');
            save.textContent = submit.textContent;
            submit.remove();
            form.querySelector('.import-actions')?.remove();
            form.id = 'editor-form';
            fields.replaceChildren(form);
            dialog.showModal();
            form.querySelector('input:not([type=hidden])')?.focus();
        } catch {
            location.assign(link.href);
        } finally {
            loading = false;
            link.removeAttribute('aria-busy');
        }
    });

    dialog.addEventListener('click', event => {
        if (!save.disabled && (event.target === dialog || event.target.closest('[data-dismiss]'))) dialog.close();
    });
    dialog.addEventListener('cancel', event => {
        if (save.disabled) event.preventDefault();
    });
    dialog.addEventListener('close', () => {
        fields.replaceChildren();
        dialog.querySelector('[data-toast]')?.remove();
    });

    dialog.addEventListener('submit', async event => {
        event.preventDefault();
        if (save.disabled) return;
        const form = event.target;
        const label = save.textContent;
        save.textContent = form.classList.contains('import-form') ? 'Đang đọc tệp…' : 'Đang lưu…';
        dialog.querySelectorAll('button').forEach(button => button.disabled = true);
        dialog.querySelector('[data-toast]')?.remove();
        form.querySelectorAll('.error').forEach(error => error.remove());
        form.querySelectorAll('[aria-invalid]').forEach(input => {
            input.removeAttribute('aria-invalid');
            const hint = input.closest('.field').querySelector('small');
            if (hint) input.setAttribute('aria-describedby', hint.id);
            else input.removeAttribute('aria-describedby');
        });
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'}
            });
            if ([401, 419].includes(response.status)) {
                showError('Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang.');
                return;
            }
            const result = await response.json();
            if (response.ok && result.redirect) {
                location.assign(result.redirect);
                return;
            }
            if (response.status !== 422 || !result.errors) {
                showError('Đã xảy ra lỗi. Vui lòng thử lại sau.');
                return;
            }
            for (const [name, messages] of Object.entries(result.errors)) {
                const input = form.elements.namedItem(name);
                if (!input) continue;
                const target = input.type === 'hidden'
                    ? (input.closest('[data-category-picker]')?.querySelector('[data-category-trigger]') || input)
                    : input;
                const error = document.createElement('small');
                error.className = 'error';
                error.id = input.id + '-error';
                error.textContent = messages[0];
                target.closest('.field').append(error);
                target.setAttribute('aria-invalid', 'true');
                target.setAttribute('aria-describedby', [target.getAttribute('aria-describedby'), error.id].filter(Boolean).join(' '));
            }
            const first = form.querySelector('[aria-invalid]');
            first?.focus();
            showError(first ? null : result.message);
        } catch {
            showError('Không nhận được kết quả. Hãy kiểm tra lại dữ liệu trước khi thử lại.');
        } finally {
            save.textContent = label;
            dialog.querySelectorAll('button').forEach(button => button.disabled = false);
        }
    });

    const foldText = value => (value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');

    function closeCategoryPicker(picker, returnFocus = false) {
        const trigger = picker.querySelector('[data-category-trigger]');
        const menu = picker.querySelector('[data-category-menu]');
        if (!menu || menu.hidden) return;
        menu.hidden = true;
        trigger?.setAttribute('aria-expanded', 'false');
        picker.querySelectorAll('.cat-select-option.is-active').forEach(opt => opt.classList.remove('is-active'));
        if (returnFocus) trigger?.focus();
    }

    function openCategoryPicker(picker) {
        document.querySelectorAll('[data-category-picker]').forEach(other => {
            if (other !== picker) closeCategoryPicker(other);
        });
        const trigger = picker.querySelector('[data-category-trigger]');
        const menu = picker.querySelector('[data-category-menu]');
        const search = picker.querySelector('[data-category-search]');
        const empty = picker.querySelector('[data-category-empty]');
        if (!menu) return;
        if (search) search.value = '';
        picker.querySelectorAll('[data-category-option]').forEach(opt => {
            opt.hidden = false;
            opt.classList.remove('is-active');
        });
        if (empty) empty.hidden = true;
        menu.hidden = false;
        trigger?.setAttribute('aria-expanded', 'true');
        if (search) search.focus();
        const selected = picker.querySelector('[data-category-option][aria-selected="true"]');
        selected?.scrollIntoView({block: 'nearest'});
    }

    function selectCategoryOption(picker, option) {
        const valueInput = picker.querySelector('[data-category-value]');
        const label = picker.querySelector('[data-category-label]');
        if (valueInput) valueInput.value = option.dataset.value || '';
        if (label) label.textContent = option.dataset.label || '';
        picker.querySelectorAll('[data-category-option]').forEach(opt => {
            opt.setAttribute('aria-selected', opt === option ? 'true' : 'false');
        });
        closeCategoryPicker(picker, true);
        valueInput?.dispatchEvent(new Event('change', {bubbles: true}));
    }

    document.addEventListener('click', event => {
        const trigger = event.target.closest?.('[data-category-trigger]');
        if (trigger) {
            event.preventDefault();
            const picker = trigger.closest('[data-category-picker]');
            const menu = picker?.querySelector('[data-category-menu]');
            if (menu?.hidden) openCategoryPicker(picker);
            else if (picker) closeCategoryPicker(picker);
            return;
        }

        const option = event.target.closest?.('[data-category-option]');
        if (option) {
            event.preventDefault();
            const picker = option.closest('[data-category-picker]');
            if (picker) selectCategoryOption(picker, option);
            return;
        }

        document.querySelectorAll('[data-category-picker]').forEach(picker => {
            if (!picker.contains(event.target)) closeCategoryPicker(picker);
        });
    });

    document.addEventListener('keydown', event => {
        const picker = event.target.closest?.('[data-category-picker]');
        if (!picker) return;
        const menu = picker.querySelector('[data-category-menu]');
        if (!menu || menu.hidden) {
            if (['ArrowDown', 'Enter', ' '].includes(event.key) && event.target.closest?.('[data-category-trigger]')) {
                event.preventDefault();
                openCategoryPicker(picker);
            }
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            closeCategoryPicker(picker, true);
            return;
        }

        const visible = Array.from(picker.querySelectorAll('[data-category-option]')).filter(opt => !opt.hidden);
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (!visible.length) return;
            const currentIdx = visible.findIndex(opt => opt.classList.contains('is-active'));
            const nextIdx = event.key === 'ArrowDown'
                ? (currentIdx + 1) % visible.length
                : (currentIdx <= 0 ? visible.length - 1 : currentIdx - 1);
            visible.forEach(opt => opt.classList.remove('is-active'));
            visible[nextIdx].classList.add('is-active');
            visible[nextIdx].scrollIntoView({block: 'nearest'});
            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            const target = visible.find(opt => opt.classList.contains('is-active')) || visible[0];
            if (target) selectCategoryOption(picker, target);
        }
    });

    document.addEventListener('input', event => {
        const upperInput = event.target.closest?.('input[autocapitalize="characters"]');
        if (upperInput && upperInput.value !== upperInput.value.toUpperCase()) {
            const start = upperInput.selectionStart;
            const end = upperInput.selectionEnd;
            upperInput.value = upperInput.value.toUpperCase();
            if (start !== null && end !== null) upperInput.setSelectionRange(start, end);
        }

        const search = event.target.closest?.('[data-category-search]');
        if (!search) return;
        const picker = search.closest('[data-category-picker]');
        if (!picker) return;
        const query = foldText(search.value.trim());
        const options = Array.from(picker.querySelectorAll('[data-category-option]'));
        let matchCount = 0;
        let firstMatch = null;
        for (const opt of options) {
            opt.classList.remove('is-active');
            const isBlank = (opt.dataset.value || '') === '';
            const visible = query === '' ? true : (!isBlank && foldText(opt.dataset.search || opt.dataset.label).includes(query));
            opt.hidden = !visible;
            if (visible) {
                matchCount++;
                if (!firstMatch) firstMatch = opt;
            }
        }
        if (query !== '' && firstMatch) firstMatch.classList.add('is-active');
        const empty = picker.querySelector('[data-category-empty]');
        if (empty) empty.hidden = matchCount > 0;
    });
})();
