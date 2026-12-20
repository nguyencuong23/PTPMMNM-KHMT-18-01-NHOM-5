(() => {
    const slider = document.querySelector('[data-hero-slider]');
    if (!slider) return;

    const track = slider.querySelector('[data-slider-track]');
    const slides = Array.from(slider.querySelectorAll('[data-slide]'));
    const dots = Array.from(slider.querySelectorAll('[data-slider-dot]'));
    const prevBtn = slider.querySelector('[data-slider-prev]');
    const nextBtn = slider.querySelector('[data-slider-next]');
    const status = slider.querySelector('[data-slider-status]');

    if (slides.length <= 1 || !track) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let index = 0;
    let timer = null;
    let pointerStartX = null;

    function goTo(nextIndex, announce = false) {
        index = (nextIndex + slides.length) % slides.length;
        track.style.transform = `translateX(-${index * 100}%)`;

        slides.forEach((slide, i) => {
            const active = i === index;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            slide.querySelectorAll('a, button').forEach((el) => {
                el.tabIndex = active ? 0 : -1;
            });
        });

        dots.forEach((dot, i) => {
            const active = i === index;
            dot.classList.toggle('is-active', active);
            dot.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        if (status && announce) {
            status.textContent = `Slide ${index + 1} / ${slides.length}`;
        }
    }

    function stopAuto() {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    }

    function startAuto() {
        if (reducedMotion) return;
        stopAuto();
        timer = window.setInterval(() => goTo(index + 1, false), 5500);
    }

    prevBtn?.addEventListener('click', () => {
        goTo(index - 1, true);
        startAuto();
    });

    nextBtn?.addEventListener('click', () => {
        goTo(index + 1, true);
        startAuto();
    });

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            goTo(i, true);
            startAuto();
        });
    });

    slider.addEventListener('mouseenter', stopAuto);
    slider.addEventListener('mouseleave', startAuto);
    slider.addEventListener('focusin', stopAuto);
    slider.addEventListener('focusout', (event) => {
        if (!slider.contains(event.relatedTarget)) {
            startAuto();
        }
    });

    slider.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            goTo(index - 1, true);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            goTo(index + 1, true);
        }
    });

    slider.addEventListener('touchstart', (event) => {
        pointerStartX = event.touches[0]?.clientX ?? null;
        stopAuto();
    }, { passive: true });

    slider.addEventListener('touchend', (event) => {
        if (pointerStartX === null) return;
        const endX = event.changedTouches[0]?.clientX ?? pointerStartX;
        const delta = endX - pointerStartX;
        pointerStartX = null;
        if (Math.abs(delta) > 40) {
            goTo(delta < 0 ? index + 1 : index - 1, true);
        }
        startAuto();
    }, { passive: true });

    goTo(0, false);
    startAuto();
})();
