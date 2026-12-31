(() => {
    const normalize = text => text.trim().toLocaleLowerCase('vi');
    const plain = value => normalize(value).normalize('NFD').replace(/\p{M}/gu, '').replaceAll('đ','d');
    const short = value => plain(value).replace(/^(phuong|xa|dac khu|thanh pho|tinh|tp\.?)\s+/, '');

    function bindAreaPickers(form, onChange) {
        const fields = form.elements;
        const areasEl = document.getElementById('delivery-areas');
        if (!areasEl) return null;
        const areas = JSON.parse(areasEl.textContent);
        const provinces = Object.keys(areas).sort((a,b) => a.localeCompare(b, 'vi'));
        const wards = () => Object.hasOwn(areas, fields.province.value) ? areas[fields.province.value] : [];
        const syncWardState = () => { fields.ward.disabled = !wards().length; };

        function picker(input, choices) {
            const list = document.getElementById(input.getAttribute('aria-controls'));
            let matches = [], active = -1;
            const error = document.getElementById(input.id + '-hint');
            const viewport = window.visualViewport;
            const header = document.querySelector('.mp-header');
            function position() {
                if (list.hidden) return;
                const bounds = input.getBoundingClientRect();
                const top = Math.max(viewport?.offsetTop || 0, header?.getBoundingClientRect().bottom || 0);
                const bottom = viewport ? viewport.offsetTop + viewport.height : innerHeight;
                const above = bounds.top - top;
                const below = bottom - bounds.bottom;
                const up = below < 210 && above > below;
                list.classList.toggle('above', up);
                list.style.maxHeight = Math.max(56, Math.min(260, (up ? above : below) - 10)) + 'px';
            }
            viewport?.addEventListener('resize', position);
            window.addEventListener('scroll', position, {passive:true});
            function hint(invalid) {
                error.hidden = !invalid;
                input.setAttribute('aria-invalid', String(invalid));
            }
            function close() {
                list.hidden = true;
                input.setAttribute('aria-expanded','false');
                input.removeAttribute('aria-activedescendant');
                active = -1;
            }
            function render() {
                const query = choices().includes(input.value) ? '' : plain(input.value);
                matches = choices().filter(value => plain(value).includes(query) || short(value).includes(short(query) || query));
                list.replaceChildren(...matches.map((value,i) => {
                    const item = document.createElement('li');
                    item.id = list.id + '-' + i;
                    item.role = 'option';
                    item.dataset.index = i;
                    item.textContent = value;
                    item.setAttribute('aria-selected', String(value === input.value));
                    return item;
                }));
                if (!matches.length) {
                    const empty = document.createElement('li');
                    empty.textContent = 'Không có kết quả phù hợp';
                    empty.role = 'status';
                    list.append(empty);
                }
                active = matches.indexOf(input.value);
                input.removeAttribute('aria-activedescendant');
                input.setAttribute('aria-expanded','true');
                list.hidden = false;
                position();
                list.scrollTop = 0;
                const selected = list.querySelector('[aria-selected=true]');
                if (selected) {
                    list.scrollTop = selected.offsetTop;
                    input.setAttribute('aria-activedescendant',selected.id);
                }
            }
            function change(value) {
                input.value = value;
                hint(false);
                if (input === fields.province && input.dataset.previous !== value) {
                    fields.ward.value = '';
                    fields.ward.removeAttribute('aria-invalid');
                    document.getElementById('delivery-ward-hint').hidden = true;
                }
                input.dataset.previous = value;
                syncWardState();
                onChange();
            }
            input.dataset.previous = input.value;
            input.addEventListener('focus', () => { input.select(); render(); });
            input.addEventListener('click', () => { if (list.hidden) render(); });
            input.addEventListener('input', () => { change(input.value); render(); });
            input.addEventListener('blur', () => {
                const exact = choices().filter(v => short(v) === short(input.value));
                if (!choices().includes(input.value) && exact.length === 1) change(exact[0]);
                hint(!!input.value && !choices().includes(input.value));
                close();
            });
            list.addEventListener('mousedown', e => e.preventDefault());
            list.addEventListener('click', e => {
                const value = matches[e.target.dataset.index];
                if (value) { change(value); close(); }
            });
            input.addEventListener('keydown', e => {
                if (e.isComposing) return;
                if (e.key === 'Escape') { close(); return; }
                if (e.key === 'Enter' && !list.hidden) {
                    e.preventDefault();
                    if (active >= 0 || matches.length === 1) change(matches[Math.max(0, active)]);
                    else { hint(true); return; }
                    close();
                }
                if (!['ArrowDown','ArrowUp'].includes(e.key)) return;
                e.preventDefault();
                if (list.hidden) render();
                if (!matches.length) return;
                list.children[active]?.classList.remove('highlight');
                active = e.key === 'ArrowDown' ? Math.min(active + 1,matches.length - 1) : active <= 0 ? matches.length - 1 : active - 1;
                const item = list.children[active];
                item.classList.add('highlight');
                input.setAttribute('aria-activedescendant',item.id);
                if (item.offsetTop < list.scrollTop) list.scrollTop = item.offsetTop;
                else if (item.offsetTop + item.offsetHeight > list.scrollTop + list.clientHeight) {
                    list.scrollTop = item.offsetTop + item.offsetHeight - list.clientHeight;
                }
            });
        }

        picker(fields.province, () => provinces);
        picker(fields.ward, wards);
        syncWardState();
        return { wards, syncWardState };
    }

    const form = document.querySelector('#checkout-form');
    if (!form) {
        const addressForm = document.querySelector('[data-address-form]');
        if (!addressForm) return;
        bindAreaPickers(addressForm, () => {});
        addressForm.querySelector('[aria-invalid="true"]')?.focus();
        return;
    }

    const fields = form.elements;
    const methods = JSON.parse(form.dataset.methods);
    const message = form.querySelector('#quote-message');
    const submit = form.querySelector('button[type="submit"]');
    const select = fields.shipping_method_id;
    const money = cents => (cents / 100).toLocaleString('vi-VN', {maximumFractionDigits: 2}) + ' đ';

    const voucherUrl = form.dataset.voucherUrl || '';
    const voucherInput = form.querySelector('[data-voucher-input]');
    const voucherApplyBtn = form.querySelector('[data-voucher-apply]');
    const voucherClearBtn = form.querySelector('[data-voucher-clear]');
    const voucherFeedback = form.querySelector('[data-voucher-feedback]');
    const discountRow = form.querySelector('[data-discount-row]');
    const discountEl = form.querySelector('[data-discount]');
    const voucherTagEl = form.querySelector('[data-voucher-tag]');
    const voucherPickBtns = Array.from(form.querySelectorAll('[data-voucher-pick]'));

    let appliedVoucher = null;
    let voucherRequestSeq = 0;

    function setVoucherFeedback(text, isError = false) {
        if (!voucherFeedback) return;
        if (!text) {
            voucherFeedback.hidden = true;
            voucherFeedback.textContent = '';
            voucherFeedback.classList.remove('is-error', 'is-success');
            return;
        }
        voucherFeedback.hidden = false;
        voucherFeedback.textContent = text;
        voucherFeedback.classList.toggle('is-error', isError);
        voucherFeedback.classList.toggle('is-success', !isError);
    }

    function syncVoucherButtons() {
        const activeCode = appliedVoucher ? appliedVoucher.code : '';
        if (voucherClearBtn) voucherClearBtn.hidden = !activeCode;
        voucherPickBtns.forEach(btn => {
            const isSelected = activeCode !== '' && btn.dataset.voucherPick === activeCode;
            btn.classList.toggle('is-selected', isSelected);
            if (!btn.disabled) {
                btn.textContent = isSelected ? 'Đang dùng' : 'Chọn';
            }
        });
    }

    function clearVoucher(clearFeedback = true) {
        appliedVoucher = null;
        fields.voucher_code.value = '';
        fields.quoted_discount.value = '';
        if (voucherInput) voucherInput.value = '';
        if (clearFeedback) setVoucherFeedback('');
        syncVoucherButtons();
        updateTotal();
    }

    async function applyVoucher(rawCode, { silent = false } = {}) {
        const code = String(rawCode || '').trim().toUpperCase();
        if (!code) {
            if (!silent) setVoucherFeedback('Vui lòng nhập mã giảm giá.', true);
            return;
        }
        if (!voucherUrl) return;

        const seq = ++voucherRequestSeq;
        if (voucherApplyBtn) {
            voucherApplyBtn.disabled = true;
            voucherApplyBtn.textContent = 'Đang kiểm tra…';
        }

        const payload = new URLSearchParams();
        payload.append('code', code);
        if (fields.checkout_mode && fields.checkout_mode.value) {
            payload.append('checkout_mode', fields.checkout_mode.value);
        }
        if (select && select.value) {
            payload.append('shipping_method_id', select.value);
        }
        form.querySelectorAll('input[name="lines[]"]').forEach(el => {
            payload.append('lines[]', el.value);
        });

        try {
            const res = await fetch(voucherUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    'X-CSRF-TOKEN': fields._token.value,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: payload.toString(),
            });
            if (seq !== voucherRequestSeq) return;

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.ok) {
                appliedVoucher = null;
                fields.voucher_code.value = '';
                fields.quoted_discount.value = '';
                syncVoucherButtons();
                updateTotal();
                const errMsg = data.message || (data.errors && Object.values(data.errors)[0]?.[0]) || 'Không thể áp dụng mã giảm giá.';
                setVoucherFeedback(errMsg, true);
                return;
            }

            appliedVoucher = {
                code: data.code,
                type: data.type,
                discountCents: Number(data.discount_cents || 0),
                discountDecimal: String(data.discount_decimal || '0.00'),
            };
            fields.voucher_code.value = appliedVoucher.code;
            fields.quoted_discount.value = appliedVoucher.discountDecimal;
            if (voucherInput) voucherInput.value = appliedVoucher.code;
            const serverErr = form.querySelector('#voucher-server-error');
            if (serverErr) serverErr.hidden = true;
            setVoucherFeedback(data.message || `Đã áp dụng mã ${appliedVoucher.code}.`, false);
            syncVoucherButtons();
            updateTotal();
        } catch {
            if (seq !== voucherRequestSeq) return;
            setVoucherFeedback('Không thể kiểm tra mã giảm giá lúc này. Vui lòng thử lại.', true);
        } finally {
            if (seq === voucherRequestSeq && voucherApplyBtn) {
                voucherApplyBtn.disabled = false;
                voucherApplyBtn.textContent = 'Áp dụng';
            }
        }
    }

    function updateTotal() {
        const was = fields.quoted_fee.value;
        const method = methods.find(row => String(row.id) === select.value);
        const fee = method ? Math.round(Number(method.fee) * 100) : null;
        fields.quoted_fee.value = method ? method.fee : '';
        form.querySelector('[data-fee]').textContent = method ? money(fee) : 'Chưa xác định';

        const discountCents = appliedVoucher ? appliedVoucher.discountCents : 0;
        if (discountRow && discountEl && voucherTagEl) {
            const showDiscount = appliedVoucher !== null && discountCents > 0;
            discountRow.hidden = !showDiscount;
            if (showDiscount) {
                voucherTagEl.textContent = `(${appliedVoucher.code})`;
                discountEl.textContent = '-' + money(discountCents);
            }
        }

        const grandTotal = method ? Math.max(0, Number(form.dataset.subtotal) + fee - discountCents) : null;
        form.querySelector('[data-total]').textContent = method ? money(grandTotal) : '—';
        form.querySelector('[data-payment]').hidden = !method;
        fields.payment_method.disabled = !method;
        submit.disabled = !method;
        if (method && was !== fields.quoted_fee.value) {
            form.querySelectorAll('[data-fee],[data-total]').forEach(el =>
                window.shopMotion?.play(el,[{backgroundColor:'var(--color-tint-strong)'},{backgroundColor:'transparent'}],'expressive'));
        }
    }

    let areaApi;
    function updateMethods(preferred) {
        const province = fields.province.value;
        const ward = fields.ward.value;
        const valid = areaApi.wards().includes(ward);
        areaApi.syncWardState();
        const available = methods.filter(row => valid && normalize(row.province) === normalize(province)
            && (!row.ward || normalize(row.ward) === normalize(ward)));
        available.sort((a,b) => a.fee - b.fee);
        select.replaceChildren(...available.map(row => new Option(row.name, row.id)));
        if (available.some(row => String(row.id) === preferred)) select.value = preferred;
        select.disabled = !available.length;
        message.textContent = !methods.length ? 'Cửa hàng chưa cấu hình phương thức giao hàng.'
            : !valid ? 'Chọn tỉnh/thành phố và phường/xã trong danh sách để xem phí giao hàng.'
            : !available.length ? 'Cửa hàng chưa giao đến địa chỉ này.' : '';
        updateTotal();
        if (appliedVoucher && appliedVoucher.type === 'freeship') {
            applyVoucher(appliedVoucher.code, { silent: true });
        }
    }

    areaApi = bindAreaPickers(form, () => updateMethods(select.value));

    const addressMenu = document.querySelector('[data-address-menu]');
    if (addressMenu) {
        addressMenu.querySelectorAll('[data-address-option]').forEach(btn => {
            btn.addEventListener('click', () => {
                fields.recipient_name.value = btn.dataset.recipient || '';
                fields.phone.value = btn.dataset.phone || '';
                // Sync previous province before setting ward so area picker does not wipe it.
                fields.province.value = btn.dataset.province || '';
                fields.province.dataset.previous = fields.province.value;
                fields.ward.value = btn.dataset.ward || '';
                fields.address.value = btn.dataset.address || '';
                ['recipient_name', 'phone', 'province', 'ward', 'address'].forEach(name => {
                    fields[name].removeAttribute('aria-invalid');
                });
                document.getElementById('delivery-province-hint').hidden = true;
                document.getElementById('delivery-ward-hint').hidden = true;
                updateMethods(select.value);
                addressMenu.open = false;
            });
        });
        document.addEventListener('click', e => {
            if (addressMenu.open && !addressMenu.contains(e.target)) addressMenu.open = false;
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && addressMenu.open) {
                addressMenu.open = false;
                addressMenu.querySelector('summary')?.focus();
            }
        });
    }

    select.addEventListener('change', () => {
        updateTotal();
        if (appliedVoucher && appliedVoucher.type === 'freeship') {
            applyVoucher(appliedVoucher.code, { silent: true });
        }
    });

    if (voucherApplyBtn && voucherInput) {
        voucherApplyBtn.addEventListener('click', () => applyVoucher(voucherInput.value));
        voucherInput.addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyVoucher(voucherInput.value);
            }
        });
    }
    if (voucherClearBtn) {
        voucherClearBtn.addEventListener('click', () => clearVoucher(true));
    }
    voucherPickBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (appliedVoucher && appliedVoucher.code === btn.dataset.voucherPick) {
                clearVoucher(true);
                return;
            }
            applyVoucher(btn.dataset.voucherPick);
        });
    });

    form.addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Đang đặt hàng…';
    });
    window.addEventListener('pageshow', () => {
        submit.textContent = 'Xác nhận đặt hàng';
        updateMethods(select.value || select.dataset.old);
    });
    updateMethods(select.dataset.old);
    if (fields.voucher_code && fields.voucher_code.value) {
        applyVoucher(fields.voucher_code.value, { silent: true });
    }
    form.querySelector('[aria-invalid="true"]')?.focus();
})();
