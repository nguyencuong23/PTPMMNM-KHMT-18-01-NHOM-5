(() => {
    const page = document.querySelector('.profile-page');
    if (!page) return;

    const tabs = [...page.querySelectorAll('[data-profile-tab]')];
    const triggers = [...page.querySelectorAll('[data-profile-tab-trigger]')];
    const panels = [...page.querySelectorAll('[data-profile-panel]')];

    function activateTab(tabKey, url, animate = true) {
        const targetPanel = panels.find((panel) => panel.dataset.profilePanel === tabKey);
        if (!targetPanel) return false;

        for (const panel of panels) {
            panel.hidden = panel !== targetPanel;
        }

        for (const tab of tabs) {
            const isActive = tab.dataset.profileTab === tabKey;
            tab.classList.toggle('is-active', isActive);
            if (isActive) {
                tab.setAttribute('aria-current', 'page');
            } else {
                tab.removeAttribute('aria-current');
            }
        }

        if (url) {
            history.replaceState(null, '', url);
        }

        if (animate) {
            window.shopMotion?.play(
                targetPanel,
                [{ opacity: 0.65, translate: '0 6px' }, { opacity: 1, translate: 'none' }],
                'base',
                'enter'
            );
        }

        return true;
    }

    function bindTabLink(link, key) {
        link.addEventListener('click', (event) => {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            if (activateTab(key, link.href, true)) {
                event.preventDefault();
                if (link.hasAttribute('data-profile-tab-trigger')) {
                    const targetPanel = panels.find((panel) => panel.dataset.profilePanel === key);
                    targetPanel?.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
                }
            }
        });
    }

    for (const tab of tabs) {
        bindTabLink(tab, tab.dataset.profileTab);
    }

    for (const trigger of triggers) {
        bindTabLink(trigger, trigger.dataset.profileTabTrigger);
    }

    // Password reveal toggle
    for (const button of page.querySelectorAll('[data-pw-toggle]')) {
        const wrap = button.closest('.profile-pw-wrap');
        const input = wrap?.querySelector('input');
        if (!input) continue;

        button.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', reveal ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        });
    }

    // Live password strength meter & checklist
    const newPassword = page.querySelector('#new_password');
    const confirmPassword = page.querySelector('#password_confirmation');
    const meterFill = page.querySelector('[data-pw-meter-fill]');
    const strengthLabel = page.querySelector('[data-pw-strength-label]');
    const ruleLength = page.querySelector('[data-pw-rule="length"]');
    const ruleMix = page.querySelector('[data-pw-rule="mix"]');
    const ruleMatch = page.querySelector('[data-pw-rule="match"]');

    function updatePasswordMeter() {
        if (!newPassword || !meterFill || !strengthLabel) return;

        const value = newPassword.value;
        const confirmValue = confirmPassword ? confirmPassword.value : '';
        const hasLength = value.length >= 8;
        const hasLetter = /[A-Za-zÀ-ỹ]/.test(value);
        const hasNumberOrSymbol = /[\d\W_]/.test(value);
        const hasMix = value.length > 0 && hasLetter && hasNumberOrSymbol;
        const matches = value.length > 0 && confirmValue.length > 0 && value === confirmValue;

        ruleLength?.classList.toggle('is-met', hasLength);
        ruleMix?.classList.toggle('is-met', hasMix);
        ruleMatch?.classList.toggle('is-met', matches);

        meterFill.classList.remove('is-weak', 'is-fair', 'is-strong');
        strengthLabel.classList.remove('is-weak', 'is-fair', 'is-strong');

        if (value.length === 0) {
            meterFill.style.transform = 'scaleX(0)';
            strengthLabel.textContent = 'Chưa nhập mật khẩu mới';

            return;
        }

        const score = (hasLength ? 1 : 0) + (hasMix ? 1 : 0) + (value.length >= 12 ? 1 : 0);

        if (score >= 3 || (hasLength && hasMix && matches)) {
            meterFill.style.transform = 'scaleX(1)';
            meterFill.classList.add('is-strong');
            strengthLabel.classList.add('is-strong');
            strengthLabel.textContent = 'Tốt';
        } else if (score >= 2 || hasLength) {
            meterFill.style.transform = 'scaleX(0.66)';
            meterFill.classList.add('is-fair');
            strengthLabel.classList.add('is-fair');
            strengthLabel.textContent = 'Trung bình';
        } else {
            meterFill.style.transform = 'scaleX(0.33)';
            meterFill.classList.add('is-weak');
            strengthLabel.classList.add('is-weak');
            strengthLabel.textContent = 'Yếu';
        }
    }

    if (newPassword) {
        newPassword.addEventListener('input', updatePasswordMeter);
        confirmPassword?.addEventListener('input', updatePasswordMeter);
        updatePasswordMeter();
    }
})();
