(() => {
    const root = document.documentElement;
    const styles = getComputedStyle(root);
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const time = key => parseFloat(styles.getPropertyValue('--time-' + key));
    const ease = key => styles.getPropertyValue('--ease-' + key).trim();
    const active = new WeakMap();
    function play(node, frames, duration = 'base', curve = 'enter') {
        if (!node?.animate || reduced.matches) return;
        active.get(node)?.cancel();
        const animation = node.animate(frames, {duration:time(duration), easing:ease(curve)});
        active.set(node,animation);
        return animation;
    }
    window.shopMotion = {play, time, ease};
    const card = id => document.querySelector('.mp-card[data-product="' + id + '"] img');
    function share(event, from, to) {
        const view = event.viewTransition;
        if (!view) return;
        // Browser cancellation on resize or navigation is an expected fallback.
        if (event.type === 'pagereveal') view.ready.catch(() => {});
        if (reduced.matches || !from || !to || from === to) return view.skipTransition();
        const id = url => new URL(url).pathname.match(/\/products\/(\d+)$/)?.[1];
        const image = document.querySelector('[data-pdp-main-img]') || card(id(from) || id(to));
        if (!image || !image.naturalWidth || Boolean(id(from)) === Boolean(id(to))) return;
        if (new URL(id(from) ? to : from).pathname !== '/') return;
        image.style.viewTransitionName = 'product-photo';
        const done = event.type === 'pageswap' ? view.finished : view.ready;
        const clear = () => image.style.removeProperty('view-transition-name');
        done.then(clear,clear);
    }
    window.addEventListener('pageswap', e => share(e,location.href,e.activation?.entry.url));
    window.addEventListener('pagereveal', e => share(e,window.navigation?.activation?.from?.url,location.href));

    if ('IntersectionObserver' in window && !reduced.matches) {
        const observer = new IntersectionObserver(entries => {
            let i = 0;
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                observer.unobserve(entry.target);
                if (reduced.matches || !entry.target.animate) continue;
                entry.target.animate([{opacity:.65,translate:'0 8px'},{opacity:1,translate:'none'}],
                    {duration:time('base'),easing:ease('enter'),delay:Math.min(i++,2)*time('step'),fill:'backwards'});
            }
        });
        document.querySelectorAll('.mp-card').forEach(el => observer.observe(el));
    }
    const cart = document.querySelector('.cart-page');
    if (cart) {
        // A native PATCH redirects to a new document. Animate only if the line really disappeared.
        const key = 'cart-removal';
        const rows = () => [...cart.querySelectorAll('.cart-stepper-form')];
        cart.addEventListener('submit', event => {
            if (event.submitter?.value !== 'remove' || reduced.matches) return;
            const positions = rows().map(form => [form.id,form.closest('li').getBoundingClientRect().top]);
            const keyboard = Boolean(event.submitter?.matches(':focus-visible'));
            try {
                sessionStorage.setItem(key,JSON.stringify({id:event.target.id,positions,scrollY,keyboard,at:Date.now()}));
            } catch { /* Native navigation remains available. */ }
        });
        window.addEventListener('pageshow', () => {
            let data;
            try {
                data = JSON.parse(sessionStorage.getItem(key));
                sessionStorage.removeItem(key);
            } catch { return; }
            if (!data || reduced.matches || Date.now()-data.at > 15000 || document.getElementById(data.id)) return;
            const positions = new Map(data.positions);
            window.scrollTo({top:data.scrollY,behavior:'instant'});
            const remaining = rows();
            for (const form of remaining) {
                const row = form.closest('li');
                const shift = positions.get(form.id)-row.getBoundingClientRect().top;
                if (shift && Math.abs(shift)<innerHeight) play(row,[{translate:'0 '+shift+'px'},{translate:'none'}],'smooth');
            }
            if (data.keyboard) {
                const next = remaining[Math.min(data.positions.findIndex(([id]) => id === data.id),remaining.length-1)];
                (next?.querySelector('button') || cart.querySelector('.empty-basket a'))?.focus({preventScroll:true});
            }
        });
    }
    const header = document.querySelector('.mp-header');
    if (header) {
        const shadow = () => header.classList.toggle('scrolled',scrollY > 4);
        shadow();
        window.addEventListener('scroll',shadow,{passive:true});
    }
})();
