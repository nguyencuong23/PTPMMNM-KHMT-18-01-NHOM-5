(() => {
    const section = document.querySelector('[data-tableware]');
    if (!section) return;

    const list = section.querySelector('ul');
    const message = section.querySelector('[role="status"]');
    const retry = message.querySelector('button');

    const photo = section.querySelector('.breakfast');
    const preview = photo.querySelector('.cup-preview');
    const pins = photo.querySelectorAll('[data-pin]');
    let active = null;

    function selectCup(pin) {
        if (active) {
            active.setAttribute('aria-expanded', 'false');
            list.querySelector('.is-previewed').classList.remove('is-previewed');
        }
        active = pin;
        preview.setAttribute('aria-hidden', String(!pin));
        preview.tabIndex = pin ? 0 : -1;
        if (!pin) return;

        const row = list.querySelector(`[data-cup="${pin.dataset.pin}"]`);
        row.classList.add('is-previewed');
        preview.style.transformOrigin = pin.offsetLeft - preview.offsetLeft + 'px ' + (pin.offsetTop - preview.offsetTop) + 'px';
        window.shopMotion?.play(preview,[{scale:.96},{scale:1}]);
        window.shopMotion?.play(row,[{backgroundColor:'var(--color-tint-strong)'},{backgroundColor:'transparent'}],'smooth');
        pin.setAttribute('aria-expanded', 'true');
        preview.href = row.querySelector('a').href;
        preview.querySelector('span').textContent = row.querySelector('strong').textContent;
        preview.querySelector('b').textContent = row.querySelector('b').textContent;
        preview.setAttribute('aria-label', `Mở sản phẩm ${row.querySelector('strong').textContent}, ${row.querySelector('b').textContent}`);

        const bounds = list.getBoundingClientRect();
        const cup = row.getBoundingClientRect();
        if (cup.left < bounds.left || cup.right > bounds.right) {
            list.scrollLeft += cup.left - bounds.left;
        }
    }

    for (const pin of pins) {
        pin.addEventListener('click', () => selectCup(active === pin ? null : pin));
    }
    document.addEventListener('click', event => {
        if (active && !event.target.closest('.cup-pin, .cup-preview')) selectCup(null);
    });
    photo.addEventListener('keydown', event => {
        if (active && event.key === 'Escape') {
            active.focus({preventScroll: true});
            selectCup(null);
        }
    });
    photo.addEventListener('focusout', event => {
        if (active && event.relatedTarget && !photo.contains(event.relatedTarget)) selectCup(null);
    });

    async function loadPicks() {
        const retrying = document.activeElement === retry;
        list.setAttribute('aria-busy', 'true');
        message.hidden = true;
        try {
            const response = await fetch(section.dataset.tableware, {signal: AbortSignal.timeout(15000)});
            if (!response.ok) throw new Error();
            const {items} = await response.json();
            for (const template of section.querySelectorAll('template')) {
                const item = items.find(row => row.stock_code === template.dataset.code);
                if (!item) continue;
                const card = template.content.cloneNode(true);
                card.querySelector('a').href = item.url;
                card.querySelector('img').src = item.image;
                card.querySelector('strong').textContent = item.name;
                card.querySelector('b').textContent = item.price;
                const availability = document.createElement('small');
                availability.textContent = item.availability;
                card.querySelector('b').after(availability);
                list.append(card);
                const pin = photo.querySelector(`[data-pin="${template.dataset.code}"]`);
                if (pin) {
                    pin.setAttribute('aria-label', `Xem ${item.name}, ${item.price}`);
                    pin.hidden = false;
                }
            }
            if (retrying && document.activeElement === document.body) {
                (list.querySelector('a') || section.querySelector('.breakfast-copy a')).focus({preventScroll: true});
            }
            if (!items.length) {
                section.hidden = true;
            } else if (!list.children.length) {
                section.querySelector('.tableware-picks').hidden = true;
            }
        } catch {
            message.hidden = false;
            if (retrying) retry.focus({preventScroll: true});
        } finally {
            list.setAttribute('aria-busy', 'false');
        }
    }

    retry.addEventListener('click', loadPicks);
    loadPicks();
})();
