document.querySelectorAll('.password-toggle').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const showLabel = button.getAttribute('aria-label');

    button.addEventListener('click', () => {
        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(showPassword));
        button.setAttribute('aria-label', showPassword ? button.dataset.hideLabel : showLabel);
    });

    button.hidden = false;
});
