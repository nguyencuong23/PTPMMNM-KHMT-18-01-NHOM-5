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
    const cAccent = token('--color-accent');
    const cMuted = token('--color-muted');
    const cDivider = token('--color-divider');
    const fontFamily = token('--font-sans', 'system-ui, sans-serif');

    window.Chart.defaults.font.family = fontFamily;
    window.Chart.defaults.color = cMuted;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) window.Chart.defaults.animation = false;

    // 1. Revenue & Reach Combo Chart
    const revCanvas = document.getElementById('chart-revenue-reach');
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
                        maxBarThickness: 56,
                        borderRadius: 6,
                        yAxisID: 'y',
                        order: 2,
                    },
                    {
                        type: 'line',
                        label: 'Tiếp cận ước tính',
                        data: payload.reachSeries,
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
                        grid: { drawOnChartArea: false },
                        ticks: { maxTicksLimit: 5 },
                    },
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
