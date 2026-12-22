// Dashboard charts powered by Chart.js (loaded only on the admin dashboard).
import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
);

Chart.defaults.font.family = "'Montserrat', Arial, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#5f5a4f';

const numberFormat = new Intl.NumberFormat('en-US');
const compactNumberFormat = new Intl.NumberFormat('en-US', {
    notation: 'compact',
    maximumFractionDigits: 1,
});
const formatRs = (value) => `Rs. ${numberFormat.format(Math.round(Number(value) || 0))}`;
const formatCompactRs = (value) => `Rs. ${compactNumberFormat.format(Number(value) || 0)}`;

const STATUS_COLORS = {
    pending: '#c58a2e',
    confirmed: '#3d7f99',
    packed: '#65a3b8',
    dispatched: '#7b5ea7',
    delivered: '#3f8a57',
    cancelled: '#b54536',
};

const DELIVERY_COLORS = {
    pending: '#c58a2e',
    out_for_delivery: '#3d7f99',
    delivered: '#3f8a57',
    failed: '#b54536',
};

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const chartAnimation = prefersReducedMotion
    ? false
    : { duration: 450, easing: 'easeOutQuart' };

const tooltipStyle = {
    backgroundColor: '#1f241c',
    titleColor: '#fffbf6',
    bodyColor: '#f7ecdc',
    borderColor: '#2d442d',
    borderWidth: 1,
    padding: 12,
    cornerRadius: 8,
    boxPadding: 4,
    titleFont: { family: "'Montserrat', Arial, sans-serif", size: 12.5, weight: '600' },
    bodyFont: { family: "'Montserrat', Arial, sans-serif", size: 12.5 },
};

function createDoughnut(canvas, chartData, colors) {
    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: chartData.labels,
            datasets: [{
                data: chartData.values,
                backgroundColor: chartData.keys.map((key) => colors[key] ?? '#7d8a6c'),
                borderColor: '#fffbf6',
                borderWidth: 2,
                hoverOffset: 6,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            animation: chartAnimation,
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...tooltipStyle,
                    callbacks: {
                        label(context) {
                            const count = Number(context.parsed) || 0;
                            return ` ${context.label}: ${count} ${count === 1 ? 'order' : 'orders'}`;
                        },
                    },
                },
            },
        },
    });
}

export function initDashboardCharts(data) {
    if (!data) return;

    const salesTrendCanvas = document.getElementById('salesTrendChart');
    if (salesTrendCanvas && data.salesTrend) {
        const trend = data.salesTrend;
        new Chart(salesTrendCanvas, {
            type: 'bar',
            data: {
                labels: trend.labels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Booked sales (Rs.)',
                        data: trend.sales,
                        backgroundColor: '#2d442d',
                        hoverBackgroundColor: '#1e3221',
                        borderRadius: 6,
                        maxBarThickness: 38,
                        yAxisID: 'y',
                    },
                    {
                        type: 'line',
                        label: 'Orders',
                        data: trend.orders,
                        borderColor: '#b4683c',
                        backgroundColor: '#b4683c',
                        pointBackgroundColor: '#fffbf6',
                        pointBorderColor: '#b4683c',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        borderWidth: 2.5,
                        tension: 0.35,
                        yAxisID: 'y1',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                animation: chartAnimation,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 9,
                            boxHeight: 9,
                            padding: 18,
                            color: '#272b22',
                            font: { size: 12.5, weight: '600' },
                        },
                    },
                    tooltip: {
                        ...tooltipStyle,
                        callbacks: {
                            label(context) {
                                if (context.dataset.yAxisID === 'y1') {
                                    const count = Number(context.parsed.y) || 0;
                                    return ` ${context.dataset.label}: ${count} ${count === 1 ? 'order' : 'orders'}`;
                                }
                                return ` ${context.dataset.label}: ${formatRs(context.parsed.y)}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#5f5a4f',
                            autoSkip: true,
                            maxRotation: 0,
                            maxTicksLimit: 10,
                            font: { size: 11.5 },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(30, 50, 33, 0.08)' },
                        border: { display: false },
                        ticks: {
                            color: '#5f5a4f',
                            precision: 0,
                            callback: (value) => formatCompactRs(value),
                            font: { size: 11.5 },
                        },
                    },
                    y1: {
                        beginAtZero: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        border: { display: false },
                        ticks: {
                            color: '#964d26',
                            precision: 0,
                            font: { size: 11.5 },
                        },
                    },
                },
            },
        });
    }

    const orderStatusCanvas = document.getElementById('orderStatusChart');
    if (orderStatusCanvas && data.orderStatus) {
        createDoughnut(orderStatusCanvas, data.orderStatus, STATUS_COLORS);
    }

    const deliveryStatusCanvas = document.getElementById('deliveryStatusChart');
    if (deliveryStatusCanvas && data.deliveryStatus) {
        createDoughnut(deliveryStatusCanvas, data.deliveryStatus, DELIVERY_COLORS);
    }

    const topProductsCanvas = document.getElementById('topProductsChart');
    if (topProductsCanvas && data.topProducts) {
        const topProducts = data.topProducts;
        const sales = topProducts.sales ?? [];

        new Chart(topProductsCanvas, {
            type: 'bar',
            data: {
                labels: topProducts.labels,
                datasets: [{
                    label: 'Units sold',
                    data: topProducts.units,
                    backgroundColor: '#2d442d',
                    hoverBackgroundColor: '#1e3221',
                    borderRadius: 6,
                    maxBarThickness: 28,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: chartAnimation,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...tooltipStyle,
                        callbacks: {
                            label(context) {
                                const units = Number(context.parsed.x) || 0;
                                const salesTotal = sales[context.dataIndex] ?? 0;
                                return ` ${units} ${units === 1 ? 'unit' : 'units'} · ${formatRs(salesTotal)}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: 'rgba(30, 50, 33, 0.08)' },
                        border: { display: false },
                        ticks: { color: '#5f5a4f', precision: 0, font: { size: 11.5 } },
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#272b22',
                            autoSkip: false,
                            font: { size: 12, weight: '500' },
                            callback(value) {
                                const label = this.getLabelForValue(value);
                                const maxChars = window.innerWidth < 640 ? 20 : 36;
                                return label.length > maxChars ? `${label.slice(0, maxChars - 1)}…` : label;
                            },
                        },
                    },
                },
            },
        });
    }
}
