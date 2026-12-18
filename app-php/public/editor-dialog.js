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
                const error = document.createElement('small');
                error.className = 'error';
                error.id = input.id + '-error';
                error.textContent = messages[0];
                input.closest('.field').append(error);
                input.setAttribute('aria-invalid', 'true');
                input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), error.id].filter(Boolean).join(' '));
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
})();
