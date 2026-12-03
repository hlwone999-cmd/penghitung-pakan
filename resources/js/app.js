import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import workspace from './workspace';
import { fmt, rp } from './calculator';

window.Alpine = Alpine;
window.Chart = Chart;
window.fmt = fmt;
window.rp = rp;

Chart.defaults.font.family = 'Figtree, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.color = '#57534e';

Alpine.data('workspace', workspace);
Alpine.start();
