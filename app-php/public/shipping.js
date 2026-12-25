(() => {
    const areas = JSON.parse(document.getElementById('delivery-areas').textContent);
    const list = document.getElementById('shipping-wards');
    for (const ward of document.querySelectorAll('.shipping-config input[name="ward"], .order-filters input[name="ward"]')) {
        const province = ward.form.elements.province;
        const update = () => {
            const wards = areas[province.value] ?? [];
            list.replaceChildren(...wards.map(name => new Option(name, name)));
        };
        province.addEventListener('change', update);
        ward.addEventListener('focus', update);
    }
})();
