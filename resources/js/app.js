import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import workspace from './workspace';
import pasangAplikasi from './pwa';
import { fmt, rp } from './calculator';

window.Alpine = Alpine;
window.Chart = Chart;
window.fmt = fmt;
window.rp = rp;

Chart.defaults.font.family = '"Instrument Sans Variable", ui-sans-serif, system-ui, sans-serif';
Chart.defaults.color = '#4a5862';

Alpine.data('workspace', workspace);
Alpine.data('pasangAplikasi', pasangAplikasi);
Alpine.start();
