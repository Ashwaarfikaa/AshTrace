import { Chart, ArcElement, BarElement, CategoryScale, LinearScale, Tooltip, Legend, DoughnutController, BarController } from 'chart.js';

Chart.register(ArcElement, BarElement, CategoryScale, LinearScale, Tooltip, Legend, DoughnutController, BarController);

const palette = ['#64748b', '#3b82f6', '#f59e0b', '#0ea5e9', '#10b981', '#ef4444', '#8b5cf6', '#14b8a6'];

document.querySelectorAll('[data-chart]').forEach((canvas) => {
    const cfg = JSON.parse(canvas.dataset.chart);
    const type = canvas.dataset.chartType || 'bar';

    new Chart(canvas, {
        type,
        data: {
            labels: cfg.labels,
            datasets: [{
                label: cfg.label || 'Shipments',
                data: cfg.values,
                backgroundColor: palette,
                borderWidth: 0,
                borderRadius: type === 'bar' ? 6 : 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: canvas.dataset.chartAxis || 'x',
            plugins: { legend: { display: type === 'doughnut', position: 'bottom' } },
            scales: type === 'bar' ? { x: { ticks: { precision: 0 } }, y: { ticks: { precision: 0 }, beginAtZero: true } } : {},
        },
    });
});
