(() => {
    const shell = document.querySelector('[data-admin-shell]');
    if (!shell) return;

    // 1. Mobile / Tablet Off-Canvas Sidebar Drawer
    const openBtn = shell.querySelector('[data-admin-drawer-open]');
    const closeBtn = shell.querySelector('[data-admin-drawer-close]');
    const drawer = shell.querySelector('[data-admin-drawer]');
    const backdrop = shell.querySelector('[data-admin-backdrop]');

    if (openBtn && drawer && backdrop) {
        const desktop = matchMedia('(min-width:1024px)');
        drawer.inert = !desktop.matches;
        const openDrawer = () => {
            drawer.inert = false;
            drawer.classList.add('is-open');
            backdrop.hidden = false;
            openBtn.setAttribute('aria-expanded', 'true');
            document.body.classList.add('adm-drawer-lock');
            closeBtn?.focus();
        };

        const closeDrawer = () => {
            drawer.inert = !desktop.matches;
            drawer.classList.remove('is-open');
            backdrop.hidden = true;
            openBtn.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('adm-drawer-lock');
            if (openBtn.getClientRects().length) openBtn.focus({preventScroll: true});
        };

        openBtn.addEventListener('click', openDrawer);
        closeBtn?.addEventListener('click', closeDrawer);
        backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Tab' && drawer.classList.contains('is-open')) {
                const links = [...drawer.querySelectorAll('a,button,summary')].filter(el => el.getClientRects().length);
                if (document.activeElement === (event.shiftKey ? links[0] : links.at(-1))) {
                    event.preventDefault();
                    (event.shiftKey ? links.at(-1) : links[0]).focus();
                }
            }
            if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
                closeDrawer();
            }
        });

        window.addEventListener('resize', () => {
            drawer.inert = !desktop.matches && !drawer.classList.contains('is-open');
            if (window.innerWidth >= 1024 && drawer.classList.contains('is-open')) {
                closeDrawer();
            }
        });
    }
})();
