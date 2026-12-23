// The bars on the dashboard. The numbers are in data-sales-chart, already counted by the server.
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const taka = (poisha) => `৳${(poisha / 100).toLocaleString('en-US')}`;
const color = (name) => getComputedStyle(document.documentElement).getPropertyValue(`--color-${name}`).trim();

export default function drawSalesChart(canvas) {
    const days = JSON.parse(canvas.dataset.salesChart);
    const text = { color: color('muted'), font: { family: 'Inter Variable, sans-serif', size: 12 } };

    return new Chart(canvas, {
        type: 'bar',
        data: {
            // Two lines, "Thu" and "26 Nov", so the labels never tilt.
            labels: days.map((day) => [day.label.slice(0, 3), day.label.slice(4)]),
            datasets: [{
                data: days.map((day) => day.sales),
                backgroundColor: color('brand-600'),
                hoverBackgroundColor: color('brand-700'),
                borderRadius: 4,
                maxBarThickness: 40,
            }],
        },
        options: {
            animation: false,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, border: { color: color('line') }, ticks: text },
                // suggestedMax: a week without sales still gets a normal axis.
                y: { beginAtZero: true, suggestedMax: 10000, grid: { color: color('line') }, border: { display: false }, ticks: { ...text, maxTicksLimit: 5, callback: taka } },
            },
            plugins: {
                tooltip: {
                    displayColors: false,
                    callbacks: {
                        title: ([bar]) => days[bar.dataIndex].label,
                        label: (bar) => taka(bar.raw),
                        afterLabel: (bar) => (days[bar.dataIndex].orders === 1 ? '1 order' : `${days[bar.dataIndex].orders} orders`),
                    },
                },
            },
        },
    });
}
