import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import workspace from './workspace';

window.Chart = Chart;
Chart.defaults.font.family = '"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif';
Chart.defaults.color = '#475569';

window.fmt = (v, d = 4) => {
    if (v === null || v === undefined || v === '' || Number.isNaN(Number(v))) return '–';
    return Number(v).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: d });
};
window.rupiah = (v, d = 0) => (v === null || v === undefined) ? '–' : 'Rp ' + Number(v).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });

Alpine.data('workspace', workspace);
window.Alpine = Alpine;
Alpine.start();
