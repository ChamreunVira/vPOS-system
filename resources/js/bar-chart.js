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

export default function barChart(series = [], label = "Bar chart") {
    return {
        series: Array.isArray(series) ? series : [],
        label,
        chart: null,

        async init() {
            const {
                BarController,
                BarElement,
                CategoryScale,
                Chart,
                LinearScale,
                Tooltip,
            } = await import("chart.js");

            Chart.register(
                BarController,
                BarElement,
                CategoryScale,
                LinearScale,
                Tooltip,
            );

            this.chart = new Chart(this.$refs.canvas, {
                type: "bar",
                data: {
                    labels: this.series.map((point) => point.label),
                    datasets: [
                        {
                            label: this.label,
                            data: this.series.map((point) => Number(point.value) || 0),
                            backgroundColor: "#171717",
                            borderRadius: 4,
                            maxBarThickness: 24,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (context) => tooltipMoney.format(context.parsed.y ?? 0),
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
                                maxTicksLimit: 10,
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

        destroy() {
            this.chart?.destroy();
        },
    };
}
