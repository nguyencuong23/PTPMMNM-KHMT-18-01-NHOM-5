(() => {
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        document.querySelectorAll('form[data-submitting]').forEach(form => {
            delete form.dataset.submitting;
            form.querySelectorAll('.is-submitting').forEach(button => {
                button.removeAttribute('aria-busy');
                button.classList.remove('is-submitting');
            });
        });
    });
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.method.toLowerCase() !== 'post') return;
        if (form.classList.contains('cart-stepper-form') || form.hasAttribute('data-wishlist-form') || form.hasAttribute('data-chatbot-form')) return;

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        const btn = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
        if (btn instanceof HTMLButtonElement) {
            btn.setAttribute('aria-busy', 'true');
            btn.classList.add('is-submitting');
        }
    });
})();
