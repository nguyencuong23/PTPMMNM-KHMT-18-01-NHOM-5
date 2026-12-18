(() => {
    const shell = document.querySelector('[data-admin-shell]');
    if (!shell) return;

    const openBtn = shell.querySelector('[data-admin-drawer-open]');
    const closeBtn = shell.querySelector('[data-admin-drawer-close]');
    const drawer = shell.querySelector('[data-admin-drawer]');
    const backdrop = shell.querySelector('[data-admin-backdrop]');

    if (!openBtn || !drawer || !backdrop) return;

    function openDrawer() {
        drawer.classList.add('is-open');
        backdrop.hidden = false;
        openBtn.setAttribute('aria-expanded', 'true');
        document.body.classList.add('adm-drawer-lock');
        closeBtn?.focus();
    }

    function closeDrawer() {
        drawer.classList.remove('is-open');
        backdrop.hidden = true;
        openBtn.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('adm-drawer-lock');
    }

    openBtn.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
            closeDrawer();
            openBtn.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024 && drawer.classList.contains('is-open')) {
            closeDrawer();
        }
    });
})();
