import './bootstrap';
import Chart from 'chart.js/auto';

document.documentElement.classList.toggle(
    'dark',
    localStorage.getItem('diklat_theme') === 'dark'
    || (!localStorage.getItem('diklat_theme')
        && window.matchMedia('(prefers-color-scheme: dark)').matches),
);

window.Chart = Chart;

window.diklatTheme = {
    toggle() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('diklat_theme', isDark ? 'dark' : 'light');
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: isDark ? 'dark' : 'light' } }));
    },
    set(theme) {
        document.documentElement.classList.toggle('dark', theme === 'dark');
        localStorage.setItem('diklat_theme', theme);
    },
};

window.diklatChart = (config) => ({
    chart: null,
    config,
    init() {
        this.render();
    },
    render() {
        if (! window.Chart || ! this.$refs.canvas) {
            return;
        }

        if (this.chart) {
            this.chart.destroy();
        }

        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#E2E8F0' : '#6B7280';
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.15)' : 'rgba(148, 163, 184, 0.25)';

        this.chart = new window.Chart(this.$refs.canvas.getContext('2d'), {
            type: this.config.type || 'bar',
            data: {
                labels: this.config.labels || [],
                datasets: this.config.datasets || [],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: ['pie', 'doughnut'].includes(this.config.type),
                        labels: { color: textColor },
                    },
                },
                scales: ['pie', 'doughnut'].includes(this.config.type)
                    ? {}
                    : {
                        x: {
                            ticks: { color: textColor, maxRotation: 45, minRotation: 0 },
                            grid: { color: gridColor },
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: textColor },
                            grid: { color: gridColor },
                        },
                    },
            },
        });
    },
});
