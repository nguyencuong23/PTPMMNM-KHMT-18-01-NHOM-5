(() => {
    const root = document.querySelector('[data-cat-carousel]');
    if (!root) return;

    const viewport = root.querySelector('[data-cat-viewport]');
    const track = root.querySelector('[data-cat-track]');
    const prevBtn = root.querySelector('[data-cat-prev]');
    const nextBtn = root.querySelector('[data-cat-next]');
    if (!viewport || !track || !prevBtn || !nextBtn) return;

    const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const gapPx = () => parseFloat(getComputedStyle(track).gap) || 0;
    let animating = false;
    let dragStartX = null;

    function overflows() {
        return track.scrollWidth > viewport.clientWidth + 2;
    }

    function updateButtons() {
        const show = overflows();
        prevBtn.hidden = !show;
        nextBtn.hidden = !show;
    }

    function measureShift(items) {
        const gap = gapPx();
        return items.reduce((sum, el) => sum + el.getBoundingClientRect().width + gap, 0);
    }

    function stepCount(fromEnd) {
        const children = Array.from(track.children);
        if (children.length <= 1) return 0;
        const limit = viewport.clientWidth * 0.65;
        const gap = gapPx();
        let total = 0;
        let count = 0;

        for (let i = 0; i < children.length - 1; i++) {
            const el = fromEnd ? children[children.length - 1 - i] : children[i];
            const nextTotal = total + el.getBoundingClientRect().width + gap;
            if (count > 0 && nextTotal > limit) break;
            total = nextTotal;
            count++;
        }
        return count;
    }

    function finishAfter(ms, done) {
        let called = false;
        const run = () => {
            if (called) return;
            called = true;
            track.removeEventListener('transitionend', onEnd);
            done();
        };
        const onEnd = (e) => {
            if (e.target === track && e.propertyName === 'transform') run();
        };
        track.addEventListener('transitionend', onEnd);
        setTimeout(run, ms);
    }

    function slideNext() {
        if (animating || !overflows()) return;
        const count = stepCount(false);
        if (count === 0) return;
        const moving = Array.from(track.children).slice(0, count);
        const shift = measureShift(moving);

        if (reducedMotion()) {
            moving.forEach((el) => track.appendChild(el));
            return;
        }

        animating = true;
        track.style.transition = 'transform var(--motion-smooth)';
        track.style.transform = `translate3d(-${shift}px, 0, 0)`;

        finishAfter(420, () => {
            track.style.transition = 'none';
            moving.forEach((el) => track.appendChild(el));
            track.style.transform = 'translate3d(0, 0, 0)';
            void track.offsetWidth;
            animating = false;
        });
    }

    function slidePrev() {
        if (animating || !overflows()) return;
        const count = stepCount(true);
        if (count === 0) return;
        const children = Array.from(track.children);
        const moving = children.slice(children.length - count);
        const shift = measureShift(moving);

        track.style.transition = 'none';
        for (let i = moving.length - 1; i >= 0; i--) {
            track.insertBefore(moving[i], track.firstElementChild);
        }

        if (reducedMotion()) {
            track.style.transform = 'translate3d(0, 0, 0)';
            return;
        }

        animating = true;
        track.style.transform = `translate3d(-${shift}px, 0, 0)`;
        void track.offsetWidth;
        track.style.transition = 'transform var(--motion-smooth)';
        track.style.transform = 'translate3d(0, 0, 0)';

        finishAfter(420, () => {
            track.style.transition = 'none';
            animating = false;
        });
    }

    function revealActive() {
        const active = track.querySelector('.is-active');
        if (!active || !overflows()) return;
        const viewRect = viewport.getBoundingClientRect();
        const itemRect = active.getBoundingClientRect();
        if (itemRect.left >= viewRect.left && itemRect.right <= viewRect.right) return;

        let safety = track.children.length;
        while (safety-- > 0) {
            const first = track.firstElementChild;
            if (!first || first === active) break;
            track.appendChild(first);
            const r = active.getBoundingClientRect();
            const vr = viewport.getBoundingClientRect();
            if (r.left >= vr.left && r.right <= vr.right) break;
        }
    }

    prevBtn.addEventListener('click', slidePrev);
    nextBtn.addEventListener('click', slideNext);

    viewport.addEventListener('pointerdown', (e) => {
        if (e.pointerType === 'mouse' && e.button !== 0) return;
        dragStartX = e.clientX;
    });
    viewport.addEventListener('pointerup', (e) => {
        if (dragStartX === null) return;
        const delta = e.clientX - dragStartX;
        dragStartX = null;
        if (Math.abs(delta) > 40) {
            delta < 0 ? slideNext() : slidePrev();
        }
    });
    viewport.addEventListener('pointercancel', () => {
        dragStartX = null;
    });

    window.addEventListener('resize', updateButtons);
    updateButtons();
    revealActive();
})();
