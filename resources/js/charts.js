/*
 * Chart.js for the pages that draw charts (Ministry analytics, payment analytics,
 * chatbot admin). Kept out of app.js so other pages don't download it.
 * Page scripts that use `Chart` must wait for DOMContentLoaded, which fires after
 * this module has run.
 */
import Chart from 'chart.js/auto';

window.Chart = Chart;
