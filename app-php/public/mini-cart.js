(() => {
    const wrap = document.querySelector('[data-mini-cart]');
    if (!wrap) return;

    const trigger = wrap.querySelector('[data-mini-cart-trigger]');
    const panel = wrap.querySelector('[data-mini-cart-panel]');
    if (!trigger || !panel) return;

    const {play,time,ease} = window.shopMotion ?? {play:()=>{}, time:()=>0, ease:()=>'linear'};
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
        if (!image || !source || !image.naturalWidth) return;
        const rect = source.getBoundingClientRect();
        try {
            sessionStorage.setItem(key, JSON.stringify({
                product:product.dataset.product, image: image.currentSrc || image.src, x: rect.left + rect.width / 2,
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
        const quick = document.querySelector('.mp-card[data-product="' + Number(item.product) + '"] .mp-quick-add-btn');
        if (quick) {
            quick.classList.add('confirmed');
            setTimeout(() => quick.classList.remove('confirmed'),time('success'));
        }
        if (!window.shopMotion || !motion.matches || !Element.prototype.animate) return;

        const target = badge.getBoundingClientRect();
        if (!target.width || target.bottom < 0 || target.top >= innerHeight || target.left >= innerWidth || target.right < 0 || !item.image) return;
        const dx = target.left + target.width / 2 - item.x;
        const dy = target.top + target.height / 2 - item.y;
        const photo = document.createElement('img');
        photo.src = item.image;
        photo.alt = '';
        photo.className = 'cart-flight';
        photo.style.left = item.x + 'px';
        photo.style.top = item.y + 'px';
        document.body.append(photo);
        photo.onerror = () => { photo.remove(); flight.cancel(); };
        const arc = Math.min(90, Math.hypot(dx,dy) / 4);
        const frames = Array.from({length:17}, (_,index) => {
            const t = index / 16;
            const x = dx*t;
            const y = dy*t - arc*4*t*(1-t);
            return {transform:'translate('+x+'px,'+y+'px) scale('+(1-.8*t*t)+')',opacity:Math.min(1,t*8,(1-t)*5)};
        });
        const flight = photo.animate(frames, {duration:time('expressive'), easing:ease('standard')});
        flight.oncancel = () => photo.remove();
        flight.onfinish = () => {
            photo.remove();
            play(badge,[{scale:1},{scale:1.23},{scale:1}],'base','spring');
        };
    }
    window.addEventListener('pageshow', event => {
        if (!event.persisted) showAddedItem();
    });

    let pinnedOpen = false;
    let hoverTimer = null;

    function showPanel() {
        panel.getAnimations?.().forEach(animation => animation.cancel());
        panel.inert = false;
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        wrap.classList.add('is-open');
    }

    function hidePanel() {
        panel.inert = true;
        const exit = play(panel,[{opacity:1,scale:1},{opacity:0,scale:.97}],'press','exit');
        if (exit) exit.onfinish = () => { if (panel.inert) panel.hidden = true; };
        else panel.hidden = true;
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
            if (pinnedOpen || panel.contains(document.activeElement)) return;
            hoverTimer = window.setTimeout(() => {
                if (!pinnedOpen) hidePanel();
            }, time('fast'));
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
