import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

/**
 * Helper component for automatic Indonesian Rupiah formatting on inputs.
 * Usage: x-data="rupiahInput(initialValue)"
 */
window.rupiahInput = (initial = '') => ({
    raw: initial !== '' && initial !== null ? String(Math.round(Number(initial))) : '',
    display: '',
    init() {
        this.format();
    },
    onInput(e) {
        const digits = e.target.value.replace(/\D/g, '');
        this.raw = digits;
        this.format();
    },
    format() {
        if (!this.raw) {
            this.display = '';
            return;
        }
        this.display = new Intl.NumberFormat('id-ID').format(Number(this.raw));
    }
});

Alpine.start();
