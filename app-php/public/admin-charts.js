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

    const cPrimary = token('--color-primary', '#047857');
    const cPrimaryDeep = token('--color-primary-deep', '#064E3B');
    const cFocus = token('--color-focus', '#059669');
    const cTintStrong = token('--color-tint-strong', '#D1FAE5');
    const cAccent = token('--color-accent', '#F59E0B');
    const cAccentInk = token('--color-accent-ink', '#92400E');
    const cInk = token('--color-ink', '#0F1F1A');
    const cMuted = token('--color-muted', '#4B5E57');
    const cDivider = token('--color-divider', '#D6E4DD');
    const fontFamily = token('--font-sans', 'system-ui, sans-serif');

    window.Chart.defaults.font.family = fontFamily;
    window.Chart.defaults.color = cMuted;

    const palette = [
        cPrimary,
        cFocus,
        cAccent,
        cPrimaryDeep,
        cAccentInk,
        cMuted,
        cTintStrong,
    ];

    // 1. Revenue & Orders Combo Chart
    const revCanvas = document.getElementById('chart-revenue-orders');
    if (revCanvas && Array.isArray(payload.revenueLabels) && payload.revenueLabels.length > 0) {
        new window.Chart(revCanvas, {
            data: {
                labels: payload.revenueLabels,
                datasets: [
                    {
                        type: 'bar',
                        label: `Doanh thu (${payload.currency || 'VNĐ'})`,
                        data: payload.revenueSeries,
                        backgroundColor: cPrimary,
                        borderRadius: 6,
                        yAxisID: 'y',
                        order: 2,
                    },
                    {
                        type: 'line',
                        label: 'Số đơn hàng',
                        data: payload.orderSeries,
                        borderColor: cAccent,
                        backgroundColor: cAccent,
                        borderWidth: 2.5,
                        pointRadius: 4,
                        tension: 0.32,
                        yAxisID: 'y1',
                        order: 1,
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
                    y: {
                        position: 'left',
                        grid: { color: cDivider },
                        ticks: { maxTicksLimit: 5 },
                    },
                    y1: {
                        position: 'right',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false },
                        ticks: { maxTicksLimit: 5, precision: 0 },
                    },
                },
            },
        });
    }

    // 2. Product Category Doughnut Chart
    const catCanvas = document.getElementById('chart-categories');
    if (catCanvas && Array.isArray(payload.categoryLabels) && payload.categoryLabels.length > 0) {
        new window.Chart(catCanvas, {
            type: 'doughnut',
            data: {
                labels: payload.categoryLabels,
                datasets: [
                    {
                        data: payload.categoryValues,
                        backgroundColor: payload.categoryLabels.map((_, i) => palette[i % palette.length]),
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, boxWidth: 8, padding: 12, color: cInk },
                    },
                },
            },
        });
    }

    // 3. Top Selling Products Horizontal Bar Chart
    const topCanvas = document.getElementById('chart-top-products');
    if (topCanvas && Array.isArray(payload.topProductLabels) && payload.topProductLabels.length > 0) {
        new window.Chart(topCanvas, {
            type: 'bar',
            data: {
                labels: payload.topProductLabels,
                datasets: [
                    {
                        label: 'Số lượng đã bán',
                        data: payload.topProductValues,
                        backgroundColor: cFocus,
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    x: { grid: { color: cDivider }, ticks: { maxTicksLimit: 5 } },
                    y: { grid: { display: false } },
                },
            },
        });
    }

    // 4. Product Price Brackets Bar Chart
    const priceCanvas = document.getElementById('chart-product-prices');
    if (priceCanvas && Array.isArray(payload.priceLabels) && payload.priceLabels.length > 0) {
        new window.Chart(priceCanvas, {
            type: 'bar',
            data: {
                labels: payload.priceLabels,
                datasets: [
                    {
                        label: 'Số sản phẩm',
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
