const tooltipMoney = new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
    minimumFractionDigits: 2,
});

const axisMoney = new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
    notation: "compact",
    maximumFractionDigits: 1,
});

export default function dashboardSalesChart(seriesByRange = {}) {
    return {
        seriesByRange,
        range: "week",
        chart: null,

        async init() {
            const {
                CategoryScale,
                Chart,
                Filler,
                LineController,
                LineElement,
                LinearScale,
                PointElement,
                Tooltip,
            } = await import("chart.js");

            Chart.register(
                CategoryScale,
                Filler,
                LineController,
                LineElement,
                LinearScale,
                PointElement,
                Tooltip,
            );

            const series = this.seriesByRange[this.range] ?? [];

            this.chart = new Chart(this.$refs.canvas, {
                type: "line",
                data: {
                    labels: series.map((point) => point.label),
                    datasets: [
                        {
                            label: "Current",
                            data: series.map((point) => Number(point.value) || 0),
                            borderColor: "#171717",
                            backgroundColor: "rgba(23, 23, 23, 0.08)",
                            borderWidth: 2.5,
                            pointRadius: 2.5,
                            pointHoverRadius: 5,
                            pointBackgroundColor: "#171717",
                            tension: 0.3,
                            fill: true,
                        },
                        {
                            label: "Previous",
                            data: series.map((point) => Number(point.previous) || 0),
                            borderColor: "#d4d4d4",
                            backgroundColor: "transparent",
                            borderWidth: 2,
                            pointRadius: 2,
                            pointHoverRadius: 4,
                            pointBackgroundColor: "#a3a3a3",
                            tension: 0.3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: "index",
                        intersect: false,
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            displayColors: false,
                            callbacks: {
                                label: (context) =>
                                    `${context.dataset.label}: ${tooltipMoney.format(context.parsed.y ?? 0)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: {
                                color: "#737373",
                                maxRotation: 0,
                                autoSkip: false,
                                font: { size: 11 },
                            },
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: "#e5e5e5" },
                            ticks: {
                                color: "#737373",
                                maxTicksLimit: 5,
                                callback: (value) => axisMoney.format(Number(value)),
                                font: { size: 11 },
                            },
                        },
                    },
                },
            });
        },

        setRange(range) {
            this.range = range;
            if (!this.chart) return;

            const series = this.seriesByRange[range] ?? [];

            this.chart.data.labels = series.map((point) => point.label);
            this.chart.data.datasets[0].data = series.map(
                (point) => Number(point.value) || 0,
            );
            this.chart.data.datasets[1].data = series.map(
                (point) => Number(point.previous) || 0,
            );
            this.chart.update();
        },

        destroy() {
            this.chart?.destroy();
        },
    };
}
