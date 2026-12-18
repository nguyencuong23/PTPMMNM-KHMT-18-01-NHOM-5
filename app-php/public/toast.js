function activateToast(slot) {
    const toast = slot.querySelector('.toast');
    const close = slot.querySelector('[data-toast-close]');
    let remaining = 3000;
    let startedAt;
    let timeout;
    let hovered = matchMedia('(any-hover: hover)').matches && toast.matches(':hover');
    let focused = false;

    function dismiss() {
        clearTimeout(timeout);
        slot.remove();
    }

    function updateTimer() {
        if (timeout !== undefined) {
            clearTimeout(timeout);
            remaining -= performance.now() - startedAt;
            timeout = undefined;
        }

        if (!hovered && !focused) {
            startedAt = performance.now();
            timeout = setTimeout(dismiss, remaining);
        }
    }

    toast.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'touch') {
            hovered = true;
            updateTimer();
        }
    });
    toast.addEventListener('pointerleave', () => {
        hovered = false;
        updateTimer();
    });
    toast.addEventListener('focusin', () => {
        focused = true;
        updateTimer();
    });
    toast.addEventListener('focusout', (event) => {
        focused = toast.contains(event.relatedTarget);
        updateTimer();
    });
    close.addEventListener('click', dismiss);
    close.hidden = false;
    updateTimer();
}

document.querySelectorAll('[data-toast]').forEach(activateToast);
