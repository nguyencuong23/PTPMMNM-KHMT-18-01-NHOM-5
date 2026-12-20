(() => {
    const shell = document.querySelector('[data-admin-shell]');
    if (!shell) return;

    // 1. Mobile / Tablet Off-Canvas Sidebar Drawer
    const openBtn = shell.querySelector('[data-admin-drawer-open]');
    const closeBtn = shell.querySelector('[data-admin-drawer-close]');
    const drawer = shell.querySelector('[data-admin-drawer]');
    const backdrop = shell.querySelector('[data-admin-backdrop]');

    if (openBtn && drawer && backdrop) {
        const openDrawer = () => {
            drawer.classList.add('is-open');
            backdrop.hidden = false;
            openBtn.setAttribute('aria-expanded', 'true');
            document.body.classList.add('adm-drawer-lock');
            closeBtn?.focus();
        };

        const closeDrawer = () => {
            drawer.classList.remove('is-open');
            backdrop.hidden = true;
            openBtn.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('adm-drawer-lock');
        };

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
    }

    // 2. Live Running Date & Clock in Topbar (Vietnam timezone)
    const clockEl = shell.querySelector('[data-admin-clock]');
    if (clockEl) {
        const weekdays = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
        const pad = (n) => String(n).padStart(2, '0');

        const updateClock = () => {
            const now = new Date();
            const dayName = weekdays[now.getDay()];
            const dateStr = `${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()}`;
            const timeStr = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            clockEl.textContent = `${dayName}, ${dateStr} · ${timeStr}`;
        };

        updateClock();
        window.setInterval(updateClock, 1000);
    }
})();
