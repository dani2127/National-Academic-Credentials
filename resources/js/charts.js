/*
 * Chart.js for the pages that draw charts (Ministry analytics, payment analytics,
 * chatbot admin). Kept out of app.js so other pages don't download it.
 *
 * Pages draw charts with window.nacvsChart(canvas, build) after DOMContentLoaded
 * (which fires after this module has run). `build(colors, alpha)` returns a normal
 * Chart.js config; colours come from the design tokens (--nacvs-chart-* in
 * resources/css/tokens.css), so charts match the theme and are redrawn when the user
 * switches light/dark.
 */
import Chart from 'chart.js/auto';

const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

// Palette in token order: 1 brand blue, 2 green, 3 amber, 4 red, 5 purple, 6 cyan
const palette = () => [1, 2, 3, 4, 5, 6].map((i) => css(`--nacvs-chart-${i}`));

// '#0a3d62' + .2 → 'rgba(10, 61, 98, 0.2)'
const alpha = (hex, a) => {
    const h = hex.replace('#', '');
    const n = parseInt(h.length === 3 ? [...h].map((c) => c + c).join('') : h, 16);
    return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${a})`;
};

const applyDefaults = () => {
    Chart.defaults.font.family = css('--nacvs-font') || 'Inter, sans-serif';
    Chart.defaults.color = css('--nacvs-chart-text');
    Chart.defaults.borderColor = css('--nacvs-chart-grid');
    Chart.defaults.maintainAspectRatio = false;   // charts fill their .chart-box
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
};

const charts = [];

window.Chart = Chart;
window.nacvsChart = (canvas, build) => {
    if (!canvas) return null;
    applyDefaults();
    const entry = { canvas, build, chart: new Chart(canvas, build(palette(), alpha)) };
    charts.push(entry);
    return entry.chart;
};

window.addEventListener('nacvs:theme-change', () => {
    applyDefaults();
    charts.forEach((entry) => {
        entry.chart.destroy();
        entry.chart = new Chart(entry.canvas, entry.build(palette(), alpha));
    });
});
