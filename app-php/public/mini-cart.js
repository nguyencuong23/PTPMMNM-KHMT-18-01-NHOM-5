(() => {
    const wrap = document.querySelector('[data-mini-cart]');
    if (!wrap) return;

    const trigger = wrap.querySelector('[data-mini-cart-trigger]');
    const panel = wrap.querySelector('[data-mini-cart-panel]');
    if (!trigger || !panel) return;

    let pinnedOpen = false;
    let hoverTimer = null;

    function showPanel() {
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        wrap.classList.add('is-open');
    }

    function hidePanel() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        wrap.classList.remove('is-open');
        pinnedOpen = false;
    }

    trigger.addEventListener('click', (event) => {
        event.preventDefault();
        if (pinnedOpen && !panel.hidden) {
            hidePanel();
        } else {
            pinnedOpen = true;
            showPanel();
        }
    });

    const supportsHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (supportsHover) {
        wrap.addEventListener('mouseenter', () => {
            window.clearTimeout(hoverTimer);
            showPanel();
        });

        wrap.addEventListener('mouseleave', () => {
            if (pinnedOpen) return;
            hoverTimer = window.setTimeout(() => {
                if (!pinnedOpen) hidePanel();
            }, 140);
        });
    }

    document.addEventListener('click', (event) => {
        if (!panel.hidden && !wrap.contains(event.target)) {
            hidePanel();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            hidePanel();
            trigger.focus();
        }
    });
})();
