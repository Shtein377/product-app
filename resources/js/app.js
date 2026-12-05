
import Chart from 'chart.js/auto';

window.Chart = Chart;

document.addEventListener('alpine:init', () => {
    Alpine.data('growthChart', (initialData) => {
        // Экземпляр Chart.js хранится вне реактивного состояния Alpine.
        let chart = null;

        return {
            init() {
                chart = new Chart(this.$refs.canvas, {
                    type: 'line',

                    data: {
                        labels: initialData.labels,
                        datasets: [{
                            label: `${initialData.label} (${initialData.unit})`,
                            data: initialData.values,
                            borderWidth: 2,
                            tension: 0.3,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                        }],
                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false,

                        scales: {
                            y: {
                                title: {
                                    display: true,
                                    text: `${initialData.label} (${initialData.unit})`,
                                },
                            },
                        },
                    },
                });
            },

            updateChart(data) {
                if (!chart) return;

                chart.data.labels = data.labels;
                chart.data.datasets[0].data = data.values;
                chart.data.datasets[0].label = `${data.label} (${data.unit})`;

                chart.options.scales.y.title.text =
                    `${data.label} (${data.unit})`;

                chart.update();
            },

            destroy() {
                chart?.destroy();
                chart = null;
            },
        };
    });
});
