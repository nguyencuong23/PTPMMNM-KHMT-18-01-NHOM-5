(() => {
    const wrap = document.querySelector('[data-mini-cart]');
    if (!wrap) return;

    const trigger = wrap.querySelector('[data-mini-cart-trigger]');
    const panel = wrap.querySelector('[data-mini-cart-panel]');
    if (!trigger || !panel) return;

    const badge = trigger.querySelector('.mp-cart-badge');
    const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
    const key = 'store-cart-flight';

    // The add endpoint redirects back. Only animate a confirmed add on the returned page.
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.dataset.submitting || !form.matches('.mp-quick-add-form, #pdp-add-form, .suggestion-card')) return;
        const product = form.closest('.mp-card, .mp-pdp, .suggestion-card');
        const image = product?.querySelector('[data-pdp-main-img], .catalog-photo img');
        const source = event.submitter || image;
        if (!image || !source) return;
        const rect = source.getBoundingClientRect();
        try {
            sessionStorage.setItem(key, JSON.stringify({
                image: image.currentSrc || image.src, x: rect.left + rect.width / 2,
                y: rect.top + rect.height / 2, scroll: scrollY, page: location.pathname + location.search,
            }));
        } catch { /* The regular form and toast work without storage. */ }
    });

    function showAddedItem() {
        let item;
        try {
            item = JSON.parse(sessionStorage.getItem(key));
            sessionStorage.removeItem(key);
        } catch { return; }
        if (!badge?.hasAttribute('data-cart-added') || item?.page !== location.pathname + location.search) return;
        window.scrollTo({top: item.scroll, behavior: 'instant'});
        if (!motion.matches || !Element.prototype.animate) return;

        const target = badge.getBoundingClientRect();
        const dx = target.left + target.width / 2 - item.x;
        const dy = target.top + target.height / 2 - item.y;
        const photo = document.createElement('img');
        photo.src = item.image;
        photo.alt = '';
        photo.className = 'cart-flight';
        photo.style.left = item.x + 'px';
        photo.style.top = item.y + 'px';
        document.body.append(photo);
        const flight = photo.animate([
            { transform: 'translate(0,0) scale(.75)', opacity: 0 },
            { transform: `translate(${dx * .18}px,${dy * .42}px) scale(1)`, opacity: 1, offset: .36 },
            { transform: `translate(${dx}px,${dy}px) scale(.2)`, opacity: .3 },
        ], {duration: 480, easing: 'cubic-bezier(.22,.68,.42,1)'});
        flight.onfinish = () => {
            photo.remove();
            badge.animate([{transform: 'scale(1)'}, {transform: 'scale(1.38)'}, {transform: 'scale(1)'}], 260);
        };
    }
    window.addEventListener('pageshow', event => {
        if (!event.persisted) showAddedItem();
    });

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
