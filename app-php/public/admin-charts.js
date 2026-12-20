(() => {
    const dataNode = document.getElementById('admin-dashboard-data');
    if (!dataNode || typeof window.Chart === 'undefined') return;

    let payload;
    try {
        payload = JSON.parse(dataNode.textContent || '{}');
    } catch {
        return;
    }

    const styles = window.getComputedStyle(document.documentElement);
    const token = (name, fallback) => styles.getPropertyValue(name).trim() || fallback;

    const cPrimary = token('--color-primary');
    const cPrimaryDeep = token('--color-primary-deep');
    const cFocus = token('--color-focus');
    const cTintStrong = token('--color-tint-strong');
    const cMuted = token('--color-muted');
    const cDivider = token('--color-divider');
    const fontFamily = token('--font-sans', 'system-ui, sans-serif');

    window.Chart.defaults.font.family = fontFamily;
    window.Chart.defaults.color = cMuted;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) window.Chart.defaults.animation = false;
    else if (window.shopMotion) window.Chart.defaults.animation.duration = window.shopMotion.time('smooth');

    const revCanvas = document.getElementById('chart-order-revenue');
    if (revCanvas && Array.isArray(payload.revenueLabels) && payload.revenueLabels.length > 0) {
        new window.Chart(revCanvas, {
            type: 'bar',
            data: {
                labels: payload.revenueLabels,
                datasets: [
                    {
                        label: 'Doanh thu (VNĐ)',
                        data: payload.revenueSeries,
                        order: 2,
                        backgroundColor: cPrimary,
                        maxBarThickness: 56,
                        borderRadius: 6,
                    },
                    {
                        type: 'line',
                        label: 'Số đơn hàng',
                        data: payload.orderSeries,
                        borderColor: cFocus,
                        backgroundColor: cFocus,
                        yAxisID: 'orders',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } },
                },
                scales: {
                    x: { grid: { display: false } },
                    orders: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, ticks: { precision: 0 } },
                    y: {
                        position: 'left',
                        grid: { color: cDivider },
                        ticks: { maxTicksLimit: 5 },
                    },
                },
            },
        });
    }

    const priceCanvas = document.getElementById('chart-product-prices');
    if (priceCanvas && Array.isArray(payload.priceLabels) && payload.priceLabels.length > 0) {
        new window.Chart(priceCanvas, {
            type: 'bar',
            data: {
                labels: payload.priceLabels,
                datasets: [
                    {
                        label: 'Số SKU',
                        data: payload.priceValues,
                        backgroundColor: [cTintStrong, cFocus, cPrimary, cPrimaryDeep],
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { grid: { color: cDivider }, ticks: { maxTicksLimit: 5 } },
                },
            },
        });
    }
})();
